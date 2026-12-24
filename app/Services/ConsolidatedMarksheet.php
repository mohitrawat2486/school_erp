<?php

namespace App\Services;

use App\Models\AssessmentPlan;
use App\Models\AssessmentPlanSubject;
use App\Models\GradingScheme;
use App\Models\ResultBatch;
use App\Support\ResultMath;
use Brick\Math\BigRational;
use Brick\Math\RoundingMode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ConsolidatedMarksheet
{
    public function __construct(private ClassResultDirectory $directory) {}

    public function generate(array $input): array
    {
        $filters = Validator::make($input, [
            'academic_year_id' => 'required|integer|min:1',
            'class_id' => 'required|integer|min:1',
            'section_id' => 'nullable|integer|min:1',
            'exam_ids' => 'required|array|list|min:2',
            'exam_ids.*' => 'required|integer|min:1|distinct',
            'result_status' => 'nullable|in:PASS,FAIL',
            'student_id' => 'nullable|integer|min:1',
        ], ['exam_ids.min' => 'Select at least two published examinations.'])->validate();
        $filters['report_type'] = 'consolidated';
        $ids = array_map('intval', $filters['exam_ids']);
        $scope = ['academic_year_id' => $filters['academic_year_id'], 'class_id' => $filters['class_id']];
        $query = $this->directory->base()->where($scope)->whereIn('exam_id', $ids);
        if ($filters['section_id'] ?? null) {
            $query->where('section_id', $filters['section_id']);
        }

        // A class exam has a single sealed publication. Resolve every ID within this school and scope.
        $exams = (clone $query)->select('exam_id', 'result_batch_id', 'exam_name', 'class_name', 'academic_year_name',
            'grading_scheme_id', 'grading_scheme_version', 'grading_scheme_name', 'published_at')
            ->distinct()->orderBy('published_at')->orderBy('exam_id')->get()->toBase();
        if ($exams->count() !== count($ids) || $exams->pluck('exam_id')->unique()->count() !== count($ids)) {
            throw ValidationException::withMessages(['exam_ids' => 'Choose published exams for the same academic year, class and section.']);
        }

        $plan = AssessmentPlan::where($scope)->where('status', 'GENERATED')
            ->with(['setupExams', 'rounds', 'subjects'])->first();
        $rounds = collect();
        $policies = collect();
        if ($plan && ! array_diff($ids, $plan->setupExams->pluck('exam_id')->all())) {
            $links = $plan->setupExams->pluck('exam_id', 'round_code');
            $rounds = $plan->rounds->toBase()->filter(fn ($round) => $links->has($round->code))
                ->keyBy(fn ($round) => $links[$round->code])->only($ids);
            $policies = $plan->subjects->keyBy('subject_id');
            $exams = $exams->sortBy(fn ($exam) => $rounds[$exam->exam_id]->position);
        }
        $exams = $exams->keyBy('exam_id');
        $filters['exam_ids'] = $exams->keys()->all();
        $last = $exams->last();
        $batch = ResultBatch::findOrFail($last->result_batch_id);
        $school = $batch->calculation_context['report_school']['name'] ?? null;
        $rules = $batch->calculation_context['grade_ranges'] ?? null;
        if ($rules === null) {
            // Older publications captured only the awarded grades. Never apply a later revision.
            $scheme = GradingScheme::with('rules')->whereKey($last->grading_scheme_id)
                ->where('lock_version', $last->grading_scheme_version)->first();
            $rules = $scheme?->rules->toArray() ?? [];
        }

        if ($filters['student_id'] ?? null) {
            $query->where('student_id', $filters['student_id']);
        }
        $students = (clone $query)->distinct()->limit(5001)->pluck('student_id');
        if ($students->count() > 5000) {
            throw ValidationException::withMessages(['section_id' => 'Choose a smaller section for this marksheet.']);
        }

        $cards = collect();
        foreach ($students->chunk(25) as $chunk) {
            $results = (clone $query)->whereIn('student_id', $chunk)->with('subjects')->get();
            foreach ($results->groupBy('student_id') as $records) {
                $sources = $records->keyBy('exam_id');
                $identity = $sources->get($exams->keys()->last(fn ($id) => $sources->has($id)));
                $examByResult = $records->pluck('exam_id', 'id');
                $rows = $records->flatMap->subjects->groupBy('subject_id')->sortKeys();
                $subjects = [];
                foreach ($rows as $id => $marks) {
                    $byExam = $marks->keyBy(fn ($mark) => $examByResult[$mark->student_result_id]);
                    $scores = $exams->map(fn ($exam) => $byExam->get($exam->exam_id));
                    $numeric = $scores->filter(fn ($score) => $score?->max_marks !== null);
                    $gradeOnly = $numeric->isEmpty() && ! $scores->containsStrict(null);
                    $summary = $gradeOnly || $scores->containsStrict(null) ? null
                        : $this->summarize($numeric, $rounds->only($numeric->keys()), $policies->get($id), $rules);
                    $subjects[] = [
                        'name' => $scores->filter()->last()->subject_name,
                        'scores' => $scores->map(fn ($score) => $score?->only(['obtained_marks', 'max_marks', 'grade', 'is_absent', 'result_status'])),
                        'summary' => $summary, 'grade_only' => $gradeOnly,
                    ];
                }

                $summaries = collect($subjects)->reject(fn ($row) => $row['grade_only'])->pluck('summary');
                $overall = null;
                if ($summaries->isNotEmpty() && ! $summaries->containsStrict(null) && $sources->count() === $exams->count()) {
                    $overall = $this->score(
                        $summaries->sum('obtained'), $summaries->sum('maximum'),
                        $summaries->every(fn ($row) => $row['status'] === 'PASS'), $rules
                    );
                }
                if (($filters['result_status'] ?? null) && ($overall['status'] ?? null) !== $filters['result_status']) {
                    continue;
                }
                $cards->push([
                    'student' => $identity->only(['student_id', 'student_name', 'section_name', 'roll_number']),
                    'subjects' => $subjects,
                    'totals' => $exams->map(fn ($exam) => $sources->get($exam->exam_id)?->summary()),
                    'overall' => $overall,
                ]);
            }
        }
        $cards = $cards->sortBy([['student.section_name', 'asc'], ['student.roll_number', 'asc'], ['student.student_id', 'asc']])->values();

        return compact('filters', 'exams', 'school', 'rounds', 'cards') + [
            'context' => $last, 'gradesAvailable' => ! empty($rules),
        ];
    }

    private function summarize(Collection $scores, Collection $rounds, ?AssessmentPlanSubject $policy, array $rules): array
    {
        $passed = $scores->every(fn ($score) => $score->result_status === 'PASS');
        if ($rounds->isEmpty()) {
            return $this->score(
                $scores->sum(fn ($score) => ResultMath::units($score->obtained_marks)),
                $scores->sum(fn ($score) => ResultMath::units($score->max_marks)),
                $passed, $rules
            );
        }

        $weighted = BigRational::zero();
        $weightTotal = $practical = $practicalMax = 0;
        foreach ($scores as $examId => $score) {
            $round = $rounds[$examId];
            $weight = ResultMath::units($round->weight);
            $weightTotal += $weight;
            $marks = ResultMath::units($score->obtained_marks);
            $max = ResultMath::units($score->max_marks);
            if ($round->code === 'session_ending') {
                $practical = ResultMath::units($score->practical_marks ?? '0');
                $practicalMax = ResultMath::units($score->practical_max_marks ?? '0');
                $marks -= $practical;
                $max -= $practicalMax;
            }
            if ($max <= 0 || $marks < 0 || $marks > $max) {
                throw ValidationException::withMessages(['exam_ids' => 'The published subject split does not match the assessment plan.']);
            }
            $weighted = $weighted->plus(BigRational::ofFraction($marks, $max)->multipliedBy($weight));
        }
        if (! $weightTotal) {
            throw ValidationException::withMessages(['exam_ids' => 'Select rounds with a positive combined weight.']);
        }

        // Round only after scaling the combined fraction, in hundredths of a mark.
        $theoryMax = ResultMath::units($policy?->final_theory_max_marks ?? $policy?->session_theory_max_marks ?? ResultMath::decimal($weightTotal));
        $theory = $weighted->multipliedBy($theoryMax)->dividedBy($weightTotal)->toScale(0, RoundingMode::HalfUp)->toInt();
        $obtained = $theory + $practical;
        $maximum = $theoryMax + $practicalMax;
        if ($rounds->count() === 4 && $policy?->passing_marks !== null) {
            $passed = $obtained >= ResultMath::units($policy->passing_marks) && ! $scores->contains('is_absent', true);
        }

        return $this->score($obtained, $maximum, $passed, $rules);
    }

    private function score(int $obtained, int $maximum, bool $passed, array $rules): array
    {
        $marks = ResultMath::decimal($obtained);
        $max = ResultMath::decimal($maximum);
        $percentage = ResultMath::percentage($marks, $max);
        $value = ResultMath::units($percentage);
        $grade = null;
        foreach ($rules as $rule) {
            if ($value >= ResultMath::units($rule['min_percentage']) && $value <= ResultMath::units($rule['max_percentage'])) {
                $grade = $rule['grade'];
                break;
            }
        }

        return compact('obtained', 'maximum', 'marks', 'max', 'percentage', 'grade') + ['status' => $passed ? 'PASS' : 'FAIL'];
    }
}
