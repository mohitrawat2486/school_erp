<?php

namespace App\Http\Controllers;

use App\Enums\ExamTermStatus;
use App\Http\Requests\ExamIndexRequest;
use App\Http\Requests\SaveExamTermRequest;
use App\Http\Requests\SelectExamSetupRequest;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\ExamTerm;
use App\Services\ExamDirectory;
use App\Services\ExamTermService;
use App\Support\CurrentSchool;
use App\Support\ExamSetup;
use App\Support\ExamTermWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ExamTermController extends Controller
{
    public function index(ExamIndexRequest $request, ExamDirectory $directory): View
    {
        $filters = $request->validated();
        $currentYear = app(CurrentSchool::class)->academicYear();
        if ($request->query() === [] && $currentYear) {
            $filters['academic_year_id'] = $currentYear->id;
        }
        $yearId = $filters['academic_year_id'] ?? null;
        $base = ExamTerm::when($yearId, fn ($terms) => $terms->where('academic_year_id', $yearId));
        $years = AcademicYear::withTrashed()->orderByDesc('start_date')->orderByDesc('id')->get();
        $writableYears = $years->filter(fn ($year) => ExamSetup::writable($year));
        $defaultYear = $writableYears->firstWhere('id', $yearId) ?? $writableYears->firstWhere('id', $currentYear?->id) ?? $writableYears->first();
        $failedMode = $request->session()->has('errors') ? $request->old('_term_mode') : null;
        $failedTerm = in_array($failedMode, ['edit', 'status'], true) && is_scalar($request->old('_term_id')) ? ExamTerm::with('academicYear')->find($request->old('_term_id')) : null;

        return view('exam-terms.index', [
            'terms' => $directory->search($filters, true), 'filters' => $filters,
            'years' => $years, 'writableYears' => $writableYears, 'defaultYear' => $defaultYear,
            'selectedYear' => $years->firstWhere('id', $yearId),
            'totals' => ['terms' => (clone $base)->count(), 'active' => (clone $base)->where('status', 'ACTIVE')->count(), 'inactive' => (clone $base)->where('status', 'INACTIVE')->count(), 'exams' => Exam::when($yearId, fn ($exams) => $exams->where('academic_year_id', $yearId))->count()],
            'failedMode' => $failedMode, 'failedTerm' => $failedTerm,
        ]);
    }

    public function create(SelectExamSetupRequest $request): View
    {
        $years = AcademicYear::whereIn('status', ['DRAFT', 'ACTIVE'])->orderByDesc('start_date')->orderByDesc('id')->get();
        $yearId = $request->validated('academic_year_id');
        $year = $yearId ? $years->firstWhere('id', $yearId) : ($years->firstWhere('id', app(CurrentSchool::class)->academicYear()?->id) ?? $years->first());
        abort_if($yearId && ! $year, 404);

        return view('exam-terms.form', ['record' => new ExamTerm, 'years' => $years, 'defaultYear' => $year, 'context' => [], 'selection' => []]);
    }

    public function store(SaveExamTermRequest $request, ExamTermService $service): RedirectResponse
    {
        $term = $service->save($request->user(), null, $request->validated());

        return isset($request->validated()['directory'])
            ? redirect()->route('exam-terms.index', $request->validated('directory'))->with('status', 'Exam term created.')
            : redirect()->route('exam-terms.show', $term)->with('status', 'Exam term created.');
    }

    public function show(ExamTerm $exam_term): View
    {
        Gate::authorize('view', $exam_term);

        return view('exam-terms.show', ['term' => $exam_term, 'exams' => $exam_term->exams()->with(ExamDirectory::RELATIONS)->orderBy('start_date')->orderBy('id')->paginateTable(20)]);
    }

    public function edit(ExamTerm $exam_term): View
    {
        Gate::authorize('update', $exam_term);

        return view('exam-terms.form', ['record' => $exam_term, 'context' => ['year' => $exam_term->academicYear], 'selection' => []]);
    }

    public function update(SaveExamTermRequest $request, ExamTerm $exam_term, ExamTermService $service): RedirectResponse
    {
        $service->save($request->user(), $exam_term, $request->validated());

        return isset($request->validated()['directory'])
            ? redirect()->route('exam-terms.index', $request->validated('directory'))->with('status', 'Exam term saved.')
            : redirect()->route('exam-terms.show', $exam_term)->with('status', 'Exam term saved.');
    }

    public function activate(Request $request, ExamTerm $exam_term, ExamTermService $service): RedirectResponse
    {
        $data = $request->validate(ExamTermWorkspace::rules());
        $service->setStatus($request->user(), $exam_term, ExamTermStatus::Active);

        return isset($data['directory']) ? redirect()->route('exam-terms.index', $data['directory'])->with('status', 'Exam term activated.') : back()->with('status', 'Exam term activated.');
    }

    public function deactivate(Request $request, ExamTerm $exam_term, ExamTermService $service): RedirectResponse
    {
        $data = $request->validate(ExamTermWorkspace::rules());
        $service->setStatus($request->user(), $exam_term, ExamTermStatus::Inactive);

        return isset($data['directory']) ? redirect()->route('exam-terms.index', $data['directory'])->with('status', 'Exam term deactivated.') : back()->with('status', 'Exam term deactivated.');
    }
}
