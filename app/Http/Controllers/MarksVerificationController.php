<?php

namespace App\Http\Controllers;

use App\Enums\StudentMarkStatus;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\SchoolClass;
use App\Models\StudentMark;
use App\Services\MarksVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MarksVerificationController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', StudentMark::class);
        $filters = $request->validate(['q' => 'nullable|string|max:100', 'status' => ['nullable', Rule::enum(StudentMarkStatus::class)], 'exam_id' => 'nullable|integer|min:1', 'class_id' => 'nullable|integer|min:1', 'exam_subject_id' => 'nullable|integer|min:1', 'section_id' => 'nullable|integer|min:1']);
        $exams = Exam::with(['academicYear', 'schoolClass'])->orderByDesc('start_date')->orderByDesc('id')->get();
        $selectedExamId = (int) ($filters['exam_id'] ?? $exams->first()?->id ?? 0);
        $selectedExam = $exams->firstWhere('id', $selectedExamId);
        $classes = $selectedExam ? SchoolClass::whereKey($selectedExam->class_id)->get() : collect();
        $selectedClassId = (int) ($filters['class_id'] ?? $selectedExam?->class_id ?? 0);
        if ($selectedExam && $selectedClassId !== (int) $selectedExam->class_id) {
            $selectedClassId = (int) $selectedExam->class_id;
        }
        $subjects = $selectedExam ? ExamSubject::with('subject')->where('exam_id', $selectedExam->id)->orderBy('subject_id')->get() : collect();
        $selectedSubjectId = (int) ($filters['exam_subject_id'] ?? $subjects->first()?->id ?? 0);
        if (! $subjects->contains('id', $selectedSubjectId)) {
            $selectedSubjectId = (int) ($subjects->first()?->id ?? 0);
        }
        $query = StudentMark::with(['student', 'exam.academicYear', 'exam.schoolClass', 'examSubject.subject', 'enrollment.section']);
        foreach (['status'] as $field) {
            if ($filters[$field] ?? null) {
                $query->where($field, $filters[$field]);
            }
        }
        if ($selectedExamId) $query->where('exam_id', $selectedExamId);
        if ($selectedSubjectId) $query->where('exam_subject_id', $selectedSubjectId);
        if ($section = $filters['section_id'] ?? null) {
            $query->whereHas('enrollment', fn ($q) => $q->where('section_id', $section));
        }
        if ($q = $filters['q'] ?? null) {
            $query->where(fn ($s) => $s->whereHas('student', fn ($t) => $t->where('first_name', 'like', '%'.$q.'%')->orWhere('last_name', 'like', '%'.$q.'%')->orWhere('admission_number', 'like', '%'.$q.'%'))->orWhereHas('exam', fn ($t) => $t->where('name', 'like', '%'.$q.'%'))->orWhereHas('examSubject.subject', fn ($t) => $t->where('name', 'like', '%'.$q.'%')->orWhere('code', 'like', '%'.$q.'%')));
        }

        return view('marks-review.index', ['marks' => $query->orderByDesc('id')->paginateTable(20)->withQueryString(), 'filters' => $filters, 'exams' => $exams, 'classes' => $classes, 'subjects' => $subjects, 'selectedExamId' => $selectedExamId, 'selectedClassId' => $selectedClassId, 'selectedSubjectId' => $selectedSubjectId]);
    }

    public function show(Request $request, StudentMark $student_mark)
    {
        Gate::authorize('view', $student_mark);
        $student_mark->load(['student', 'exam.academicYear', 'exam.schoolClass', 'examSubject.subject', 'enrollment.section', 'enteredBy', 'submittedBy', 'verifiedBy', 'lockedBy']);
        $returnTo = session('return_to') ?: $request->query('return_to', route('marks-review.index', $request->except('return_to')));
        $parsedReturnTo = parse_url($returnTo);
        if (($parsedReturnTo['path'] ?? null) !== route('marks-review.index', [], false)) {
            $returnTo = route('marks-review.index');
        }

        return view('marks-review.show', ['mark' => $student_mark, 'returnTo' => $returnTo]);
    }

    public function transition(Request $request, StudentMark $student_mark, MarksVerificationService $service)
    {
        $service->transition($request->user(), $student_mark, $request->only(['action', 'version', 'reason', 'status', 'verified_by', 'locked_by', 'total_marks']));

        $returnTo = $request->input('return_to', route('marks-review.index'));
        $parsedReturnTo = parse_url($returnTo);
        if (($parsedReturnTo['path'] ?? null) !== route('marks-review.index', [], false)) {
            $returnTo = route('marks-review.index');
        }

        return redirect()->route('marks-review.show', ['student_mark' => $student_mark->id, 'return_to' => $returnTo])
            ->with('status', 'Marks workflow updated.');
    }
}
