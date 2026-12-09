<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveAssessmentPlanRequest;
use App\Models\AcademicYear;
use App\Models\AssessmentPlan;
use App\Models\SchoolClass;
use App\Services\AssessmentPlanService;
use App\Support\CurrentSchool;
use App\Support\ExamSetup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssessmentPlanController extends Controller
{
    private function contextRules(bool $required = false): array
    {
        return [
            'academic_year_id' => [$required ? 'required' : 'nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', app(CurrentSchool::class)->id())->whereNull('deleted_at')],
            'class_id' => [$required ? 'required' : 'nullable', 'integer', Rule::exists('classes', 'id')->where('school_id', app(CurrentSchool::class)->id())->where('status', 'ACTIVE')],
        ];
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AssessmentPlan::class);
        $filters = $request->validate(['academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', app(CurrentSchool::class)->id())], 'q' => ['nullable', 'string', 'max:100'], 'tables' => ['sometimes', 'array:page'], 'tables.page' => ['sometimes', 'array:search,length'], 'tables.page.search' => ['nullable', 'string', 'max:100'], 'tables.page.length' => ['sometimes', 'integer', Rule::in([10, 20, 25, 50, 100])]]);
        $query = AssessmentPlan::with(['academicYear', 'schoolClass'])->withCount('subjects');
        if ($yearId = $filters['academic_year_id'] ?? null) {
            $query->where('academic_year_id', $yearId);
        }
        $term = data_get($filters, 'tables.page.search', $filters['q'] ?? '');
        if (is_string($term) && $term !== '') {
            $query->where(fn ($q) => $q->whereHas('schoolClass', fn ($classes) => $classes->where('name', 'like', '%'.$term.'%'))->orWhereHas('academicYear', fn ($years) => $years->where('name', 'like', '%'.$term.'%')));
        }

        return view('assessment-plans.index', [
            'plans' => $query->orderByDesc('academic_year_id')->orderBy('grade_level')->orderBy('id')->paginateTable(20, ['*'], 'page', [])->withQueryString(),
            'years' => AcademicYear::withTrashed()->orderByDesc('start_date')->get(), 'filters' => $filters,
        ]);
    }

    public function create(Request $request, AssessmentPlanService $service): View
    {
        Gate::authorize('create', AssessmentPlan::class);
        $selection = $request->validate($this->contextRules());
        $years = AcademicYear::whereIn('status', ['DRAFT', 'ACTIVE'])->orderByDesc('start_date')->orderByDesc('id')->get();
        $classes = SchoolClass::active()->orderBy('sort_order')->orderBy('name')->orderBy('id')->get();
        $yearId = $request->old('academic_year_id', $selection['academic_year_id'] ?? app(CurrentSchool::class)->academicYear()?->id ?? $years->first()?->id);
        $classId = $request->old('class_id', $selection['class_id'] ?? ($classes->count() === 1 ? $classes->first()->id : null));
        $year = is_scalar($yearId) ? $years->firstWhere('id', $yearId) : null;
        $class = is_scalar($classId) ? $classes->firstWhere('id', $classId) : null;
        $existing = $year && $class ? AssessmentPlan::where('academic_year_id', $year->id)->where('class_id', $class->id)->first() : null;
        $rows = $year && $class ? $service->subjectRows($service->curriculum($year->id, $class->id)) : [];

        return view('assessment-plans.form', $this->formData($request, new AssessmentPlan, $rows) + compact('years', 'classes', 'year', 'class', 'existing'));
    }

    public function options(Request $request, AssessmentPlanService $service): JsonResponse
    {
        abort_unless($request->user()->can('create', AssessmentPlan::class), 403);
        $data = $request->validate($this->contextRules(true));
        $year = AcademicYear::findOrFail($data['academic_year_id']);
        abort_unless(ExamSetup::writable($year), 422, 'Choose a draft or active academic year.');
        $class = SchoolClass::active()->findOrFail($data['class_id']);
        $existing = AssessmentPlan::where('academic_year_id', $year->id)->where('class_id', $class->id)->first();

        return response()->json(['subjects' => $service->subjectRows($service->curriculum($year->id, $class->id)),
            'year_id' => $year->id, 'class_id' => $class->id, 'year_name' => $year->name, 'class_name' => $class->name,
            'start_date' => $year->start_date->format('Y-m-d'), 'end_date' => $year->end_date->format('Y-m-d'),
            'existing_url' => $existing ? route('assessment-plans.show', $existing) : null])->header('Cache-Control', 'private, no-store');
    }

    public function store(SaveAssessmentPlanRequest $request, AssessmentPlanService $service): RedirectResponse
    {
        $plan = $service->save($request->user(), null, $request->validated());

        return redirect()->route('assessment-plans.show', $plan)->with('status', 'Assessment plan saved as a draft.');
    }

    public function show(AssessmentPlan $assessment_plan, AssessmentPlanService $service): View
    {
        Gate::authorize('view', $assessment_plan);
        $assessment_plan->load(['academicYear', 'schoolClass', 'rounds', 'subjects', 'setupExams.exam.examTerm']);

        return view('assessment-plans.show', ['plan' => $assessment_plan, 'review' => $service->review($assessment_plan)]);
    }

    public function edit(Request $request, AssessmentPlan $assessment_plan, AssessmentPlanService $service): View
    {
        Gate::authorize('update', $assessment_plan);
        $assessment_plan->load(['academicYear', 'schoolClass', 'rounds', 'subjects']);
        $rows = $service->subjectRows($service->curriculum($assessment_plan->academic_year_id, $assessment_plan->class_id), $assessment_plan);

        return view('assessment-plans.form', $this->formData($request, $assessment_plan, $rows) + ['year' => $assessment_plan->academicYear, 'class' => $assessment_plan->schoolClass, 'existing' => null]);
    }

    public function update(SaveAssessmentPlanRequest $request, AssessmentPlan $assessment_plan, AssessmentPlanService $service): RedirectResponse
    {
        $service->save($request->user(), $assessment_plan, $request->validated());

        return redirect()->route('assessment-plans.show', $assessment_plan)->with('status', 'Assessment draft updated.');
    }

    private function formData(Request $request, AssessmentPlan $plan, array $rows): array
    {
        $rounds = [];
        foreach (config('assessment-plans.junior.rounds') as $code => $default) {
            $saved = $plan->exists ? $plan->rounds->firstWhere('code', $code) : null;
            $round = $saved ? ['name' => $saved->name, 'weight' => $saved->weight, 'start_date' => $saved->start_date?->format('Y-m-d'), 'end_date' => $saved->end_date?->format('Y-m-d')]
                + collect(['notebook_weight', 'oral_weight', 'written_weight'])->mapWithKeys(fn ($field) => [$field => $saved->$field ?? ($default[$field] ?? null)])->all()
                : $default + ['start_date' => null, 'end_date' => null];
            foreach ($round as $field => $value) {
                $old = $request->old('rounds.'.$code.'.'.$field, $value);
                $round[$field] = is_scalar($old) || $old === null ? $old : '';
            }
            $rounds[$code] = $round;
        }
        $oldRows = collect($request->old('subjects', []))->filter(fn ($row) => is_array($row) && is_scalar($row['class_subject_id'] ?? null))->keyBy('class_subject_id');
        foreach ($rows as &$row) {
            $old = $oldRows->get($row['class_subject_id']);
            if (! $old) {
                continue;
            }
            foreach (array_keys(config('assessment-plans.subject_fields')) as $field) {
                if (array_key_exists($field, $old)) {
                    $row[$field] = is_scalar($old[$field]) || $old[$field] === null ? $old[$field] : '';
                }
            }
        }
        unset($row);
        $notes = $request->old('notes', $plan->notes);
        $grade = $request->old('grade_level');
        $version = $request->old('version', $plan->version);

        return ['plan' => $plan, 'rounds' => $rounds, 'subjectRows' => $rows, 'fields' => config('assessment-plans.subject_fields'),
            'notes' => is_string($notes) ? $notes : '', 'grade' => is_scalar($grade) ? $grade : '', 'version' => is_scalar($version) ? $version : $plan->version];
    }
}
