<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\StudentEnrollment;
use App\Models\Section;
use App\Models\Subject;
use App\Enums\ExamStatus;
use App\Models\StudentMark;
use App\Services\MarksAccess;
use App\Services\MarksEntryService;
use App\Services\MarksVerificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MarksEntryController extends Controller
{
    public function select(Request $request, MarksAccess $access)
    {
        $filters = $request->validate(['academic_year_id' => 'nullable|integer|min:1', 'q' => 'nullable|string|max:100']);
        $subjects = $access->subjects($request->user());
        $year = null;
        if ($id = $filters['academic_year_id'] ?? null) {
            $year = AcademicYear::whereIn('id', (clone $subjects)->select('academic_year_id'))->findOrFail($id);
            $query = Exam::with('schoolClass')->where('academic_year_id', $id)->whereIn('id', $subjects->select('exam_id'));
        } else {
            $query = AcademicYear::whereIn('id', $subjects->select('academic_year_id'));
        }
        if ($q = $filters['q'] ?? null) {
            $query->where('name', 'like', '%'.$q.'%');
        }

        return view('marks.select', ['year' => $year, 'records' => $query->orderByDesc('id')->paginateTable(20)->withQueryString(), 'q' => $filters['q'] ?? '']);
    }

    public function index(Request $request, MarksAccess $access)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:100', 'academic_year_id' => 'nullable|integer|min:1', 'exam_id' => 'nullable|integer|min:1', 'subject_id' => 'nullable|integer|min:1', 'status' => 'nullable|in:'.implode(',', array_map(fn ($status) => $status->value, ExamStatus::cases()))]);
        $available = $access->subjects($request->user());
        $query = clone $available;
        foreach (['academic_year_id', 'exam_id', 'class_id'] as $field) {
            if ($filters[$field] ?? null) {
                $query->where($field, $filters[$field]);
            }
        }
        if ($filters['subject_id'] ?? null) {
            $query->where('subject_id', $filters['subject_id']);
        }
        if ($filters['status'] ?? null) {
            $query->whereHas('exam', fn ($exam) => $exam->where('status', $filters['status']));
        }
        if ($q = $filters['q'] ?? null) {
            $query->where(fn ($s) => $s->whereHas('subject', fn ($t) => $t->where('name', 'like', '%'.$q.'%')->orWhere('code', 'like', '%'.$q.'%'))->orWhereHas('exam', fn ($e) => $e->where('name', 'like', '%'.$q.'%')));
        }

        return view('marks.index', [
            'subjects' => $query->orderByDesc('exam_id')->orderBy('subject_id')->paginateTable(20)->withQueryString(),
            'filters' => $filters,
            'years' => AcademicYear::whereIn('id', (clone $available)->select('academic_year_id'))->orderByDesc('id')->get(),
            'exams' => Exam::whereIn('id', (clone $available)->select('exam_id'))->when($filters['academic_year_id'] ?? null, fn ($exams, $yearId) => $exams->where('academic_year_id', $yearId))->orderBy('name')->get(),
            'subjectsList' => Subject::whereIn('id', (clone $available)->select('subject_id'))->orderBy('name')->get(),
            'statuses' => ExamStatus::cases(),
        ]);
    }

    public function workspace(Request $request, MarksAccess $access, MarksEntryService $service)
    {
        $filters = $request->validate(['academic_year_id' => 'nullable|integer|min:1', 'class_id' => 'nullable|integer|min:1', 'section_id' => 'nullable|integer|min:1', 'exam_id' => 'nullable|integer|min:1', 'exam_subject_id' => 'nullable|integer|min:1', 'mode' => 'nullable|in:edit,review']);
        $available = $access->subjects($request->user());
        $years = AcademicYear::whereIn('id', (clone $available)->select('academic_year_id'))->orderByDesc('start_date')->get();
        $year = $years->firstWhere('id', (int) ($filters['academic_year_id'] ?? 0)) ?? $years->firstWhere('is_current', true);
        $classes = $year ? SchoolClass::whereIn('id', (clone $available)->where('academic_year_id', $year->id)->select('class_id'))->orderBy('sort_order')->get() : collect();
        $class = $classes->firstWhere('id', (int) ($filters['class_id'] ?? 0));
        $classSubjects = $class ? (clone $available)->where('academic_year_id', $year->id)->where('class_id', $class->id) : null;
        $assessments = $classSubjects ? Exam::with('examTerm')->whereIn('id', (clone $classSubjects)->select('exam_id'))->orderBy('start_date')->get() : collect();
        $exam = $assessments->firstWhere('id', (int) ($filters['exam_id'] ?? 0));
        $subjectOptions = $exam ? (clone $available)->with('subject')->where('exam_id', $exam->id)->orderBy('subject_id')->get() : collect();
        $sectionIds = collect();
        if ($classSubjects) {
            foreach ((clone $classSubjects)->with('exam.academicYear', 'exam.schoolClass', 'subject')->get() as $option) $sectionIds = $sectionIds->merge($access->sections($request->user(), $option)->pluck('id'));
        }
        $sections = $class ? Section::where('class_id', $class->id)->whereIn('id', $sectionIds->unique())->orderBy('name')->get() : collect();
        $section = $sections->firstWhere('id', (int) ($filters['section_id'] ?? 0));
        $subjects = $section ? $subjectOptions->filter(function ($option) use ($access, $request, $section) {
            try { $access->authorize($request->user(), $option, $section->id); return true; }
            catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) { if ($exception->getStatusCode() !== 403) throw $exception; return false; }
        })->values() : collect();
        $subject = $subjects->firstWhere('id', (int) ($filters['exam_subject_id'] ?? 0)) ?? $subjects->first();
        $requestedSubjectId = $section ? $subject?->id : $subjectOptions->firstWhere('id', (int) ($filters['exam_subject_id'] ?? 0))?->id;
        $roster = collect();
        $marks = collect();
        $subjectProgress = [];
        if ($subject && $section) {
            $access->authorize($request->user(), $subject, $section->id);
            $roster = $service->roster($subject, $section)->orderBy('roll_number')->get();
            $marks = StudentMark::where('exam_subject_id', $subject->id)->whereIn('enrollment_id', $roster->pluck('id'))->get()->keyBy('enrollment_id');
        }
        if ($subjects->isNotEmpty() && $section) {
            $allSubjectMarks = StudentMark::whereIn('exam_subject_id', $subjects->pluck('id'))->whereIn('enrollment_id', $roster->pluck('id'))->get()->groupBy('exam_subject_id');
            foreach ($subjects as $option) {
                $rows = $allSubjectMarks->get($option->id, collect())->keyBy('enrollment_id');
                $subjectProgress[$option->id] = $roster->isNotEmpty() && $roster->every(fn ($enrollment) => in_array($rows->get($enrollment->id)?->status?->value, ['SUBMITTED', 'VERIFIED', 'LOCKED'], true));
            }
        }
        $selectedState = $exam?->status->value;
        $canEdit = $subject && $section && $service->writable($subject) && $request->user()->can('marks.enter') && $access->canEnterSection($request->user(), $subject, $section);
        $canVerify = $subject && $section && $service->writable($subject) && $request->user()->can('marks.verify') && ($access->elevated($request->user()) || $access->canVerifySection($request->user(), $subject, $section));
        $writable = $canEdit;
        $mode = $filters['mode'] ?? 'edit';
        $summary = ['students' => $roster->count(), 'complete' => 0, 'incomplete' => 0, 'absent' => 0, 'not_evaluated' => 0, 'needs_review' => 0, 'errors' => 0];
        foreach ($roster as $enrollment) {
            $mark = $marks->get($enrollment->id);
            if (! $mark) { $summary['incomplete']++; continue; }
            if ($mark->is_absent) { $summary['absent']++; continue; }
            if ($mark->is_not_evaluated) { $summary['not_evaluated']++; continue; }
            if ($mark->total_marks === null) { $summary['incomplete']++; continue; }
            $summary['complete']++;
        }
        $summary['needs_review'] = $summary['incomplete'] + $summary['not_evaluated'];
        $readyToVerify = $roster->isNotEmpty() && $canVerify && $summary['incomplete'] === 0
            && $roster->every(fn ($enrollment) => in_array($marks->get($enrollment->id)?->status?->value, ['SUBMITTED', 'VERIFIED'], true));
        $allVerified = $roster->isNotEmpty() && $roster->every(fn ($enrollment) => in_array($marks->get($enrollment->id)?->status?->value, ['VERIFIED', 'LOCKED'], true));

        return view('marks.workspace', compact('years', 'year', 'classes', 'class', 'sections', 'section', 'assessments', 'exam', 'subjects', 'subject', 'requestedSubjectId', 'roster', 'marks', 'writable', 'selectedState', 'mode', 'canEdit', 'canVerify', 'summary', 'readyToVerify', 'allVerified', 'subjectProgress'));
    }

    public function show(Request $request, ExamSubject $exam_subject, MarksAccess $access, MarksEntryService $service)
    {
        $access->authorize($request->user(), $exam_subject);
        $filters = $request->validate(['section_id' => ['nullable', 'integer', 'min:1']]);
        $sections = $access->sections($request->user(), $exam_subject)->orderBy('name')->paginateTable(20, ['*'], 'sections_page')->withQueryString();
        $section = null;
        $roster = null;
        $marks = collect();
        if ($id = $filters['section_id'] ?? null) {
            $section = Section::where('class_id', $exam_subject->class_id)->findOrFail($id);
            $access->authorize($request->user(), $exam_subject, $section->id);
            $roster = $service->roster($exam_subject, $section)->orderBy('roll_number')->paginate(20)->withQueryString();
            $marks = StudentMark::where('exam_subject_id', $exam_subject->id)->whereIn('enrollment_id', $roster->pluck('id'))->get()->keyBy('enrollment_id');
        }

        return view('marks.show', ['subject' => $exam_subject->load(['subject', 'exam.academicYear', 'exam.schoolClass']), 'sections' => $sections, 'section' => $section, 'roster' => $roster, 'marks' => $marks, 'writable' => $service->writable($exam_subject) && (! $section || $section->isEligible()) && $request->user()->can('marks.enter')]);
    }

    public function store(Request $request, ExamSubject $exam_subject, MarksEntryService $service)
    {
        $data = $request->validate(['section_id' => 'required|integer|min:1', 'action' => 'required|in:draft,submit', 'rows' => 'required|array|min:1|max:20']);
        $section = Section::findOrFail($data['section_id']);
        $service->save($request->user(), $exam_subject, $section, $data);

        return back()->with('status', $data['action'] === 'submit' ? 'Selected rows submitted. Submitted marks are read-only.' : 'Draft marks saved.');
    }

    public function saveWorkspace(Request $request, ExamSubject $exam_subject, MarksEntryService $service)
    {
        $data = $request->validate(['section_id' => 'required|integer|min:1', 'action' => 'required|in:draft,submit', 'rows' => 'required|array|min:1|max:100']);
        $section = Section::findOrFail($data['section_id']);
        $service->save($request->user(), $exam_subject, $section, $data, 100);

        return back()->with('status', $data['action'] === 'submit' ? 'Marks submitted for this subject and section.' : 'Marks draft saved for this subject and section.');
    }

    public function verifyWorkspace(Request $request, ExamSubject $exam_subject, MarksVerificationService $service)
    {
        $data = $request->validate(['section_id' => 'required|integer|min:1', 'academic_year_id' => 'required|integer|min:1', 'class_id' => 'required|integer|min:1', 'exam_id' => 'required|integer|min:1']);
        abort_unless((int) $exam_subject->academic_year_id === (int) $data['academic_year_id'] && (int) $exam_subject->class_id === (int) $data['class_id'] && (int) $exam_subject->exam_id === (int) $data['exam_id'], 404);
        $section = Section::where('class_id', $exam_subject->class_id)->findOrFail($data['section_id']);
        $service->verifySection($request->user(), $exam_subject, $section);

        return redirect()->route('marks.workspace', [...$data, 'exam_subject_id' => $exam_subject->id, 'mode' => 'review'])->with('status', 'Marks reviewed and verified for this subject and section.');
    }

    public function bulkTransitionWorkspace(Request $request, ExamSubject $exam_subject, MarksAccess $access, MarksVerificationService $service)
    {
        $data = $request->validate([
            'academic_year_id' => 'required|integer|min:1',
            'class_id' => 'required|integer|min:1',
            'section_id' => 'required|integer|min:1',
            'exam_id' => 'required|integer|min:1',
            'action' => 'required|in:lock,unlock',
            'mark_ids' => 'required|array|min:1|max:500',
            'mark_ids.*' => 'required|integer|min:1|distinct',
            'versions' => 'required|array',
            'versions.*' => 'required|integer|min:1',
            'reason' => 'required_if:action,unlock|nullable|string|max:1000',
        ]);
        abort_unless(
            (int) $exam_subject->academic_year_id === (int) $data['academic_year_id']
            && (int) $exam_subject->class_id === (int) $data['class_id']
            && (int) $exam_subject->exam_id === (int) $data['exam_id'],
            404
        );
        $section = Section::where('class_id', $exam_subject->class_id)->findOrFail($data['section_id']);
        $access->authorize($request->user(), $exam_subject, $section->id);

        $ids = array_map('intval', $data['mark_ids']);
        $marks = StudentMark::with('enrollment')->where('exam_subject_id', $exam_subject->id)->whereIn('id', $ids)->get()->keyBy('id');
        abort_unless($marks->count() === count($ids), 404);

        $versions = [];
        foreach ($ids as $id) {
            abort_unless((int) $marks->get($id)->enrollment->section_id === (int) $section->id, 404);
            if (! isset($data['versions'][$id])) {
                throw ValidationException::withMessages(['mark_ids' => 'A selected mark changed. Reload the roster and select it again.']);
            }
            $versions[$id] = $data['versions'][$id];
        }

        $count = $service->transitionMany($request->user(), $versions, $data['action'], $data['reason'] ?? null);
        $message = $data['action'] === 'lock'
            ? $count.' student marks locked.'
            : $count.' student marks unlocked and returned to draft.';

        return redirect()->route('marks.workspace', [
            'academic_year_id' => $data['academic_year_id'],
            'class_id' => $data['class_id'],
            'section_id' => $data['section_id'],
            'exam_id' => $data['exam_id'],
            'exam_subject_id' => $exam_subject->id,
            'mode' => 'review',
        ])->with('status', $message);
    }
}
