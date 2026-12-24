<?php

namespace App\Services;

use App\Models\AssessmentPlan;
use App\Models\AssessmentPlanExam;
use App\Models\AssessmentPlanRound;
use App\Models\AssessmentPlanSubject;
use App\Models\Exam;
use App\Models\ExamTerm;
use App\Models\School;
use App\Models\User;
use App\Support\CurrentSchool;
use App\Support\ExamMarksConfiguration;
use App\Support\MarksConfiguration;
use App\Support\ResultMath;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AssessmentPlanGenerationService
{
    private function authorize(User $actor, AssessmentPlan $plan): void
    {
        $actor = $actor->fresh();
        abort_unless($actor && (int) $actor->school_id === app(CurrentSchool::class)->id(), 403);
        Gate::forUser($actor)->authorize('generate', $plan);
    }

    public function issues(AssessmentPlan $plan): array
    {
        $plan->loadMissing(['rounds', 'subjects', 'academicYear', 'schoolClass']);
        $issues = [];
        if (app(AssessmentPlanService::class)->review($plan)['curriculum_changed']) {
            $issues[] = 'The class subjects have changed. Edit and save the plan before creating exams.';
        }
        $maximum = $plan->preset === 'SENIOR_9_12' ? config('assessment-plans.senior.maximum_total_marks', config('assessment-plans.junior.maximum_total_marks')) : config('assessment-plans.junior.maximum_total_marks');
        if ($plan->rounds->count() !== 4 || $plan->rounds->sum(fn ($r) => ResultMath::units($r->weight)) !== ResultMath::units($maximum)) {
            $issues[] = 'The plan needs four rounds with maximum marks totalling 300.';
        }
        $unitTestTwo = $plan->rounds->firstWhere('code', 'ut2');
        if (! $unitTestTwo || $unitTestTwo->notebook_weight === null || $unitTestTwo->oral_weight === null || $unitTestTwo->written_weight === null
            || ResultMath::units($unitTestTwo->notebook_weight ?? '0') + ResultMath::units($unitTestTwo->oral_weight ?? '0') + ResultMath::units($unitTestTwo->written_weight ?? '0') !== ResultMath::units($unitTestTwo->weight)) {
            $issues[] = 'Unit Test II notebook, oral and written marks must add up to its maximum. Edit and save the plan.';
        }
        foreach ($plan->rounds as $round) {
            if (! $round->start_date || ! $round->end_date || $round->start_date->lt($plan->academicYear->start_date) || $round->end_date->gt($plan->academicYear->end_date) || $round->end_date->lt($round->start_date)) {
                $issues[] = $round->name.': set start and end dates within the academic year.';
            }
        }
        if ($plan->subjects->isEmpty()) {
            $issues[] = 'Assign subjects to the class and save them in this plan.';
        }
        foreach ($plan->subjects as $subject) {
            $requiredFields = $plan->preset === 'SENIOR_9_12'
                ? ['ut1_max_marks', 'half_yearly_max_marks', 'ut2_max_marks', 'session_theory_max_marks', 'session_practical_max_marks', 'final_theory_max_marks']
                : ['ut1_max_marks', 'half_yearly_max_marks', 'ut2_max_marks', 'session_theory_max_marks'];
            foreach ($requiredFields as $field) {
                if ($subject->$field === null) {
                    $issues[] = $subject->subject_name.': complete its maximum marks in the plan.';
                    break;
                }
            }
        }

        return $issues;
    }

    private function settings(AssessmentPlanSubject $subject, AssessmentPlanRound $round, string $passing): array
    {
        $settings = array_fill_keys(ExamMarksConfiguration::FIELDS, null);
        $settings['passing_marks'] = $passing;
        if ($round->code === 'ut2') {
            $settings['notebook_max_marks'] = $round->notebook_weight;
            $settings['oral_max_marks'] = $round->oral_weight;
            $settings['written_max_marks'] = $round->written_weight;

            return $settings;
        }

        $settings['theory_max_marks'] = match ($round->code) {
            'ut1' => $subject->ut1_max_marks,
            'half_yearly' => $subject->half_yearly_max_marks,
            'session_ending' => $subject->session_theory_max_marks,
        };
        if ($round->code === 'session_ending' && ResultMath::units($subject->session_practical_max_marks ?? '0') > 0) {
            $settings['practical_max_marks'] = $subject->session_practical_max_marks;
        }

        return $settings;
    }

    public function preview(User $actor, AssessmentPlan $plan, array $input): array
    {
        $this->authorize($actor, $plan);
        $plan->load(['rounds', 'subjects', 'academicYear', 'schoolClass']);
        if ($plan->status !== 'DRAFT') {
            throw ValidationException::withMessages(['plan' => 'Exams have already been created. Open the saved plan to view them.']);
        }
        if ($issues = $this->issues($plan)) {
            throw ValidationException::withMessages(['plan' => $issues]);
        }
        $codes = $plan->rounds->pluck('code')->all();
        $ids = $plan->subjects->pluck('class_subject_id')->all();
        $rules = ['version' => ['required', 'integer', 'in:'.$plan->version],
            'mappings' => ['required', 'array:'.implode(',', $codes), 'size:4'],
            'passing_marks' => ['required', 'array:'.implode(',', $ids), 'size:'.count($ids)]];
        $attributes = [];
        foreach ($codes as $code) {
            $rules['mappings.'.$code] = ['required', 'array:term_id,exam_id'];
            foreach (['term_id', 'exam_id'] as $field) {
                $rules['mappings.'.$code.'.'.$field] = ['nullable', 'integer', 'min:1'];
            }
        }
        foreach ($ids as $id) {
            $rules['passing_marks.'.$id] = ['required', 'array:'.implode(',', $codes), 'size:4'];
            foreach ($codes as $code) {
                $rules['passing_marks.'.$id.'.'.$code] = ['required', 'numeric', 'decimal:0,2', 'between:0,9999.99'];
                $attributes['passing_marks.'.$id.'.'.$code] = $plan->subjects->firstWhere('class_subject_id', $id)->subject_name.' · '.$plan->rounds->firstWhere('code', $code)->name.' pass mark';
            }
        }
        $data = Validator::make($input, $rules, ['version.in' => 'This draft changed. Reload the setup and review it again.'], $attributes)->validate();
        $rows = [];
        $warnings = [];
        $termsUsed = [];
        $examsUsed = [];
        $plannedExamNames = [];
        foreach ($plan->rounds as $round) {
            $mapping = $data['mappings'][$round->code];
            $term = empty($mapping['term_id']) ? null : ExamTerm::where('academic_year_id', $plan->academic_year_id)->where('status', 'ACTIVE')->find($mapping['term_id']);
            if (! empty($mapping['term_id']) && ! $term) {
                throw ValidationException::withMessages(['mappings.'.$round->code.'.term_id' => $round->name.': choose an active term from this academic year.']);
            }
            if (! $term && ExamTerm::where('academic_year_id', $plan->academic_year_id)->where('name', $round->name)->exists()) {
                throw ValidationException::withMessages(['mappings.'.$round->code.'.term_id' => $round->name.': a term with this name already exists. Select it explicitly, or rename this round in the draft.']);
            }
            if ($term && in_array($term->id, $termsUsed, true)) {
                throw ValidationException::withMessages(['mappings' => 'Select a different term for each assessment round.']);
            }
            if ($term) {
                $termsUsed[] = $term->id;
            }
            $settings = [];
            foreach ($plan->subjects as $subject) {
                $passing = ResultMath::decimal(ResultMath::units($data['passing_marks'][$subject->class_subject_id][$round->code]));
                $marks = $this->settings($subject, $round, $passing);
                $maximum = ResultMath::units(MarksConfiguration::total($marks));
                if (ResultMath::units($passing) > $maximum) {
                    throw ValidationException::withMessages(['passing_marks.'.$subject->class_subject_id.'.'.$round->code => $subject->subject_name.' · '.$round->name.': the pass mark cannot exceed the exam maximum.']);
                }
                $settings[$subject->class_subject_id] = ['subject_name' => $subject->subject_name] + $marks;
            }
            $exam = null;
            if (! empty($mapping['exam_id'])) {
                $exam = Exam::with(['examSubjects'])->where('academic_year_id', $plan->academic_year_id)->where('class_id', $plan->class_id)->where('status', 'DRAFT')->find($mapping['exam_id']);
                $matches = $exam && $term && (int) $exam->exam_term_id === $term->id && $exam->start_date->equalTo($round->start_date) && $exam->end_date->equalTo($round->end_date)
                    && ! $exam->studentMarks()->exists() && ! $exam->resultBatches()->exists() && ! AssessmentPlanExam::where('exam_id', $exam->id)->exists();
                if ($matches) {
                    $actual = $exam->examSubjects->keyBy('class_subject_id');
                    $matches = $actual->count() === count($settings);
                    foreach ($settings as $id => $expected) {
                        $existing = $actual->get($id);
                        $matches = $matches && $existing && $existing->status->value === 'ACTIVE'
                            && $existing->only(ExamMarksConfiguration::FIELDS) === Arr::except($expected, 'subject_name');
                    }
                }
                if (! $matches || in_array($exam?->id, $examsUsed, true)) {
                    throw ValidationException::withMessages(['mappings.'.$round->code.'.exam_id' => $round->name.': link an unused draft exam with matching dates, subjects, maximum marks and pass marks, and no student marks or results. Existing exams are never overwritten.']);
                }
                $examsUsed[] = $exam->id;
            } else {
                $nameKey = mb_strtolower(trim($round->name));
                $sameName = Exam::where('academic_year_id', $plan->academic_year_id)
                    ->where('class_id', $plan->class_id)->where('name', $round->name)->count()
                    + ($plannedExamNames[$nameKey] ?? 0);
                if ($sameName >= 5) {
                    throw ValidationException::withMessages(['mappings.'.$round->code.'.exam_id' => $round->name.': this name is already used five times in the academic year. Link a matching draft exam or choose another name.']);
                }
                $plannedExamNames[$nameKey] = ($plannedExamNames[$nameKey] ?? 0) + 1;
            }
            $rows[] = ['code' => $round->code, 'name' => $round->name, 'weight' => $round->weight,
                'components' => $round->code === 'ut2' ? ['notebook' => $round->notebook_weight, 'oral' => $round->oral_weight, 'written' => $round->written_weight] : null,
                'start_date' => $round->start_date->format('Y-m-d'), 'end_date' => $round->end_date->format('Y-m-d'),
                'term_id' => $term?->id, 'term_name' => $term?->name ?? $round->name,
                'exam_id' => $exam?->id, 'exam_name' => $exam?->name ?? $round->name, 'subjects' => $settings];
        }
        foreach ($rows as $index => $row) {
            foreach (array_slice($rows, $index + 1) as $other) {
                if ($row['start_date'] <= $other['end_date'] && $other['start_date'] <= $row['end_date']) {
                    $warnings[] = $row['name'].' and '.$other['name'].' have overlapping dates.';
                }
            }
            $conflicts = Exam::where('academic_year_id', $plan->academic_year_id)->where('class_id', $plan->class_id)
                ->whereNotIn('id', $examsUsed)->where('start_date', '<=', $row['end_date'])->where('end_date', '>=', $row['start_date'])->pluck('name');
            foreach ($conflicts as $name) {
                $warnings[] = $row['name'].' overlaps the existing exam '.$name.'.';
            }
        }
        $summary = ['new_terms' => collect($rows)->whereNull('term_id')->count(), 'linked_terms' => collect($rows)->whereNotNull('term_id')->count(),
            'new_exams' => collect($rows)->whereNull('exam_id')->count(), 'linked_exams' => collect($rows)->whereNotNull('exam_id')->count(),
            'new_subjects' => collect($rows)->whereNull('exam_id')->sum(fn ($row) => count($row['subjects']))];
        $digest = hash('sha256', json_encode([$plan->id, $plan->version, $rows, $warnings], JSON_THROW_ON_ERROR));
        $token = Crypt::encryptString(json_encode(['plan_id' => $plan->id, 'actor_id' => $actor->id, 'version' => $plan->version,
            'input' => $data, 'digest' => $digest, 'expires' => now()->addMinutes(30)->timestamp], JSON_THROW_ON_ERROR));

        return compact('rows', 'summary', 'warnings', 'token', 'digest');
    }

    public function generate(User $actor, AssessmentPlan $plan, string $token): AssessmentPlan
    {
        $this->authorize($actor, $plan);
        try {
            $review = json_decode(Crypt::decryptString($token), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException $exception) {
            throw ValidationException::withMessages(['setup' => 'The setup preview is invalid. Review the setup again.']);
        }
        if (($review['plan_id'] ?? null) !== $plan->id || ($review['actor_id'] ?? null) !== $actor->id || ($review['expires'] ?? 0) < now()->timestamp) {
            throw ValidationException::withMessages(['setup' => 'The setup preview expired or belongs to another user. Review the setup again.']);
        }

        return DB::transaction(function () use ($actor, $plan, $review) {
            School::whereKey(app(CurrentSchool::class)->id())->lockForUpdate()->firstOrFail();
            $record = AssessmentPlan::whereKey($plan->id)->lockForUpdate()->firstOrFail();
            $this->authorize($actor, $record);
            if ($record->status === 'GENERATED' && hash_equals($record->generation_hash, $review['digest'])) {
                return $record;
            }
            $preview = $this->preview($actor, $record, $review['input']);
            if (! hash_equals($preview['digest'], $review['digest'])) {
                throw ValidationException::withMessages(['setup' => 'The setup changed after preview. Review it again before creating exams.']);
            }
            foreach ($preview['rows'] as $row) {
                $term = $row['term_id'] ? ExamTerm::findOrFail($row['term_id']) : app(ExamTermService::class)->save($actor, null, ['academic_year_id' => $record->academic_year_id, 'name' => $row['term_name']]);
                $exam = $row['exam_id'] ? Exam::findOrFail($row['exam_id']) : app(ExamService::class)->save($actor, null, [
                    'academic_year_id' => $record->academic_year_id, 'class_id' => $record->class_id, 'exam_term_id' => $term->id,
                    'name' => $row['exam_name'], 'start_date' => $row['start_date'], 'end_date' => $row['end_date']]);
                if (! $row['exam_id']) {
                    foreach ($row['subjects'] as $id => $settings) {
                        unset($settings['subject_name']);
                        app(ExamSubjectService::class)->save($actor, $exam, null, ['class_subject_id' => $id] + $settings);
                    }
                }
                $record->setupExams()->make()->forceFill(['academic_year_id' => $record->academic_year_id, 'class_id' => $record->class_id, 'round_code' => $row['code'], 'exam_id' => $exam->id])->save();
            }
            $record->forceFill(['status' => 'GENERATED', 'generated_at' => now(), 'generation_hash' => $preview['digest'], 'updated_by' => $actor->id])->save();
            app(AuditLogger::class)->record($actor, 'ASSESSMENT_PLAN_GENERATED', 'assessment_plan', $record->id,
                ['status' => 'DRAFT'], ['status' => 'GENERATED', 'version' => $record->version, 'summary' => $preview['summary'],
                    'sources' => $record->setupExams()->get()->map->only(['round_code', 'exam_id'])->all(), 'rounds' => $preview['rows']], 'examinations');

            return $record;
        });
    }
}
