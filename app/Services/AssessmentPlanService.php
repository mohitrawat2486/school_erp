<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\AssessmentPlan;
use App\Models\ClassSubject;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\AssessmentPlanRules;
use App\Support\CurrentSchool;
use App\Support\ExamSetup;
use App\Support\ResultMath;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AssessmentPlanService
{
    public function curriculum(int $yearId, int $classId): Collection
    {
        return ClassSubject::with('subject')->where('academic_year_id', $yearId)->where('class_id', $classId)
            ->where('status', 'ACTIVE')->whereHas('subject', fn ($subjects) => $subjects->where('status', 'ACTIVE'))
            ->orderBy('subject_id')->orderBy('id')->get();
    }

    public function subjectRows(Collection $curriculum, ?AssessmentPlan $plan = null): array
    {
        $saved = $plan?->subjects->keyBy('class_subject_id') ?? collect();

        return $curriculum->map(function ($allocation) use ($saved) {
            $row = $saved->get($allocation->id);
            $theory = (float) $allocation->theory_max_marks > 0 ? $allocation->theory_max_marks : null;

            return ['class_subject_id' => $allocation->id, 'subject_name' => $allocation->subject->name] + ($row ? $row->only(array_keys(config('assessment-plans.subject_fields'))) : [
                'ut1_max_marks' => config('assessment-plans.junior.unit_test_maximum'),
                'half_yearly_max_marks' => $theory,
                'ut2_max_marks' => config('assessment-plans.junior.unit_test_maximum'),
                'session_theory_max_marks' => $theory,
                'session_practical_max_marks' => $allocation->practical_max_marks,
                'final_theory_max_marks' => $theory,
                'passing_marks' => $theory !== null ? $allocation->passing_marks : null,
            ]);
        })->sortBy('subject_name', SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
    }

    public function save(User $actor, ?AssessmentPlan $plan, array $input): AssessmentPlan
    {
        $actor = $actor->fresh();
        abort_unless($actor && (int) $actor->school_id === app(CurrentSchool::class)->id(), 403);
        Gate::forUser($actor)->authorize($plan ? 'update' : 'create', $plan ?? AssessmentPlan::class);
        $data = Validator::make($input, AssessmentPlanRules::rules($plan))->validate();

        return DB::transaction(function () use ($actor, $plan, $data) {
            School::whereKey(app(CurrentSchool::class)->id())->lockForUpdate()->firstOrFail();
            $actor = $actor->fresh();
            abort_unless($actor && (int) $actor->school_id === app(CurrentSchool::class)->id(), 403);
            $record = $plan ? AssessmentPlan::whereKey($plan->id)->lockForUpdate()->firstOrFail() : new AssessmentPlan;
            Gate::forUser($actor)->authorize($plan ? 'update' : 'create', $plan ? $record : AssessmentPlan::class);
            $year = AcademicYear::whereKey($plan ? $record->academic_year_id : $data['academic_year_id'])->lockForUpdate()->firstOrFail();
            $class = SchoolClass::whereKey($plan ? $record->class_id : $data['class_id'])->lockForUpdate()->firstOrFail();
            if (! ExamSetup::writable($year) || $class->status->value !== 'ACTIVE') {
                throw ValidationException::withMessages(['academic_year_id' => 'Choose a draft or active academic year and an active class.']);
            }
            if ($plan && $record->version !== (int) $data['version']) {
                throw ValidationException::withMessages(['version' => 'This draft changed. Reload it before saving your changes.']);
            }
            if (! $plan && AssessmentPlan::where('academic_year_id', $year->id)->where('class_id', $class->id)->exists()) {
                throw ValidationException::withMessages(['class_id' => 'A plan already exists for this class and academic year. Open it to review or edit.']);
            }
            $curriculum = $this->curriculum($year->id, $class->id);
            $submitted = collect($data['subjects'])->pluck('class_subject_id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            if ($submitted !== $curriculum->pluck('id')->sort()->values()->all() || $curriculum->isEmpty()) {
                throw ValidationException::withMessages(['subjects' => 'The assigned subjects have changed or do not belong to this class and year. Reload the subjects and review the draft.']);
            }
            $weight = 0;
            $names = [];
            foreach ($data['rounds'] as $code => $round) {
                $weight += ResultMath::units($round['weight'], 'rounds.'.$code.'.weight', 30000);
                $name = mb_strtolower(trim($round['name']));
                if ($name === '' || in_array($name, $names, true)) {
                    throw ValidationException::withMessages(['rounds.'.$code.'.name' => 'Use a distinct name for each assessment round.']);
                }
                $names[] = $name;
                if (($round['start_date'] ?? null) && ($round['start_date'] < $year->start_date->format('Y-m-d') || $round['end_date'] > $year->end_date->format('Y-m-d'))) {
                    throw ValidationException::withMessages(['rounds.'.$code.'.start_date' => 'Assessment dates must fall within the selected academic year.']);
                }
                if ($code === 'ut2') {
                    $componentTotal = array_sum(array_map(fn (string $field) => ResultMath::units($round[$field], 'rounds.ut2.'.$field, 5000), ['notebook_weight', 'oral_weight', 'written_weight']));
                    if ($componentTotal !== ResultMath::units($round['weight'], 'rounds.ut2.weight', 30000)) {
                        throw ValidationException::withMessages(['rounds.ut2.written_weight' => 'Unit Test II notebook, oral and written marks must add up to its 50-mark maximum.']);
                    }
                }
            }
            if ($weight !== ResultMath::units(config('assessment-plans.junior.maximum_total_marks'))) {
                throw ValidationException::withMessages(['rounds' => 'The four assessment maximum marks must add up to 300.']);
            }
            $old = $plan ? $this->snapshot($record->load(['rounds', 'subjects'])) : [];
            $record->forceFill(['academic_year_id' => $year->id, 'class_id' => $class->id,
                'grade_level' => $plan ? $record->grade_level : $data['grade_level'], 'preset' => $plan ? $record->preset : ((int) $data['grade_level'] <= 8 ? 'JUNIOR_1_8' : 'SENIOR_9_12'), 'status' => 'DRAFT',
                'version' => $plan ? $record->version + 1 : 1, 'notes' => $data['notes'] ?? null,
                'created_by' => $plan ? $record->created_by : $actor->id, 'updated_by' => $actor->id])->save();
            $record->rounds()->delete();
            $record->subjects()->delete();
            foreach (array_keys(config('assessment-plans.junior.rounds')) as $position => $code) {
                $round = $data['rounds'][$code];
                $record->rounds()->make()->forceFill(['code' => $code, 'name' => trim($round['name']), 'position' => $position + 1,
                    'weight' => ResultMath::decimal(ResultMath::units($round['weight'])),
                    'notebook_weight' => $round['notebook_weight'] ?? null, 'oral_weight' => $round['oral_weight'] ?? null, 'written_weight' => $round['written_weight'] ?? null,
                    'start_date' => $round['start_date'] ?? null, 'end_date' => $round['end_date'] ?? null])->save();
            }
            $allocations = $curriculum->keyBy('id');
            foreach ($data['subjects'] as $index => $subject) {
                $allocation = $allocations[$subject['class_subject_id']];
                $marks = [];
                foreach (array_keys(config('assessment-plans.subject_fields')) as $field) {
                    $marks[$field] = isset($subject[$field]) ? ResultMath::decimal(ResultMath::units($subject[$field], 'subjects.'.$index.'.'.$field, 999999)) : null;
                }
                $theoryTotal = array_sum(array_map(
                    fn (string $field) => ResultMath::units($marks[$field] ?? '0'),
                    ['ut1_max_marks', 'half_yearly_max_marks', 'ut2_max_marks', 'session_theory_max_marks'],
                ));
                if ($theoryTotal > ResultMath::units(config('assessment-plans.maximum_total_theory_marks'))) {
                    throw ValidationException::withMessages(['subjects.'.$index.'.session_theory_max_marks' => $allocation->subject->name.': theory maximum marks across all four rounds cannot exceed '.config('assessment-plans.maximum_total_theory_marks').'.']);
                }
                if ($marks['passing_marks'] !== null && ($marks['final_theory_max_marks'] === null || ResultMath::units($marks['passing_marks']) > ResultMath::units($marks['final_theory_max_marks']) + ResultMath::units($marks['session_practical_max_marks'] ?? '0'))) {
                    throw ValidationException::withMessages(['subjects.'.$index.'.passing_marks' => 'Set final maximum marks first and keep the pass mark within that total.']);
                }
                $record->subjects()->make()->forceFill($marks + ['academic_year_id' => $year->id, 'class_id' => $class->id,
                    'class_subject_id' => $allocation->id, 'subject_id' => $allocation->subject_id, 'subject_name' => $allocation->subject->name])->save();
            }
            $record->load(['academicYear', 'schoolClass', 'rounds', 'subjects']);
            app(AuditLogger::class)->record($actor, $plan ? 'ASSESSMENT_PLAN_UPDATED' : 'ASSESSMENT_PLAN_CREATED', 'assessment_plan', $record->id, $old, $this->snapshot($record), 'examinations');

            return $record;
        });
    }

    public function snapshot(AssessmentPlan $plan): array
    {
        return $plan->only(['academic_year_id', 'class_id', 'grade_level', 'preset', 'status', 'version', 'notes']) + [
            'rounds' => $plan->rounds->map->only(['code', 'name', 'weight', 'notebook_weight', 'oral_weight', 'written_weight', 'start_date', 'end_date'])->all(),
            'subjects' => $plan->subjects->map->only(['class_subject_id', 'subject_name', ...array_keys(config('assessment-plans.subject_fields'))])->all(),
        ];
    }

    public function review(AssessmentPlan $plan): array
    {
        $plan->loadMissing(['rounds', 'subjects']);
        $incomplete = $plan->subjects->filter(fn ($subject) => collect(array_keys(config('assessment-plans.subject_fields')))->contains(fn ($field) => $subject->$field === null))->count();
        $changed = $plan->subjects->pluck('class_subject_id')->sort()->values()->all() !== $this->curriculum($plan->academic_year_id, $plan->class_id)->pluck('id')->sort()->values()->all();

        return ['subjects' => $plan->subjects->count(), 'incomplete_subjects' => $incomplete, 'dated_rounds' => $plan->rounds->whereNotNull('start_date')->count(), 'curriculum_changed' => $changed];
    }
}
