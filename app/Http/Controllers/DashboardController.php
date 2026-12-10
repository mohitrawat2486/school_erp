<?php

namespace App\Http\Controllers;

use App\Enums\AcademicYearStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\ExamStatus;
use App\Enums\StudentMarkStatus;
use App\Enums\TeacherAssignmentStatus;
use App\Models\AcademicYear;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\ReportPdfRequest;
use App\Models\ResultBatch;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentMark;
use App\Models\TeacherAssignment;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Support\CurrentSchool;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CurrentSchool $currentSchool): View
    {
        /** @var User $user */
        $user = $request->user();
        $schoolId = $currentSchool->id();
        $year = $currentSchool->academicYear();
        $can = fn (string $permission): bool => $user->can($permission);
        $metrics = [];
        $attention = [];
        $actions = [];
        $teacher = null;

        if ($can('student.view')) {
            $metrics[] = ['label' => 'Enrolled students', 'value' => $year ? StudentEnrollment::where('school_id', $schoolId)->where('academic_year_id', $year->id)->where('status', EnrollmentStatus::Active->value)->count() : null, 'href' => route('students.index'), 'hint' => $year?->name ?? 'Set a current academic year'];
            $actions[] = ['label' => 'View students', 'href' => route('students.index'), 'description' => 'Open the student directory'];
        }

        if ($can('class.view')) {
            $metrics[] = ['label' => 'Active classes', 'value' => SchoolClass::where('school_id', $schoolId)->where('status', 'ACTIVE')->count(), 'href' => route('classes.index'), 'hint' => 'School-wide'];
        }

        if ($can('employee.view')) {
            $metrics[] = ['label' => 'Active employees', 'value' => Employee::where('school_id', $schoolId)->where('status', 'ACTIVE')->count(), 'href' => route('employees.index'), 'hint' => 'School-wide'];
        }

        if (! $year && $can('academic_year.view')) {
            $attention[] = ['title' => 'Set the current academic year', 'detail' => 'Year-scoped enrollment, assignments, and examination work will appear after a year is activated.', 'href' => route('academic-years.index'), 'label' => 'Manage academic years', 'tone' => 'warning'];
        }

        if ($year && $can('marks.view')) {
            $pendingMarks = StudentMark::where('school_id', $schoolId)->whereHas('exam', fn (Builder $q) => $q->where('academic_year_id', $year->id))->where('status', StudentMarkStatus::Submitted->value)->count();
            if ($pendingMarks > 0 && $can('marks.verify')) {
                $attention[] = ['title' => $pendingMarks.' marks awaiting verification', 'detail' => 'Review submitted marks in the marks entry workspace.', 'href' => route('marks.workspace', ['mode' => 'review']), 'label' => 'Open marks entry', 'tone' => 'info'];
            }

            $entryQuery = Exam::where('school_id', $schoolId)->where('academic_year_id', $year->id)->whereIn('status', [ExamStatus::Open->value, ExamStatus::MarksEntry->value]);
            if ($user->employee?->teacherProfile) {
                $teacher = $user->employee->teacherProfile;
                $assignmentIds = TeacherAssignment::effective()->where('school_id', $schoolId)->where('academic_year_id', $year->id)->where('teacher_id', $teacher->id)->pluck('class_id');
                $entryQuery->whereIn('class_id', $assignmentIds);
            }
            $openExams = (clone $entryQuery)->count();
            if ($openExams > 0) {
                $attention[] = ['title' => $openExams.' exams open for marks entry', 'detail' => $teacher ? 'Open marks entry for your assigned classes.' : 'Check marks entry progress for the current academic year.', 'href' => route('marks.workspace'), 'label' => 'Open marks entry', 'tone' => 'info'];
            }
        }

        if ($year && $can('result.view')) {
            $pendingResults = ResultBatch::where('school_id', $schoolId)->whereHas('exam', fn (Builder $q) => $q->where('academic_year_id', $year->id))->whereIn('status', ['GENERATED', 'APPROVED'])->count();
            if ($pendingResults > 0) {
                $attention[] = ['title' => $pendingResults.' result batches need a next step', 'detail' => 'Review generated batches for approval or approved batches for publication.', 'href' => route('results.index'), 'label' => 'Review results', 'tone' => 'info'];
            }
            $metrics[] = ['label' => 'Results awaiting action', 'value' => $pendingResults, 'href' => route('results.index'), 'hint' => $year->name];
        }

        if ($year && $can('teacher_assignment.view')) {
            $unassignedClasses = SchoolClass::where('school_id', $schoolId)->where('status', 'ACTIVE')->whereDoesntHave('teacherAssignments', fn (Builder $q) => $q->where('academic_year_id', $year->id)->where('status', TeacherAssignmentStatus::Active->value)->whereNull('subject_id'))->count();
            if ($unassignedClasses > 0) {
                $attention[] = ['title' => $unassignedClasses.' active classes have no class teacher assignment', 'detail' => 'Review class teacher coverage for '.$year->name.'.', 'href' => route('assignments.index', ['academic_year_id' => $year->id]), 'label' => 'Review assignments', 'tone' => 'warning'];
            }
        }

        if ($can('student.create')) {
            $actions[] = ['label' => 'Admit a student', 'href' => route('students.create'), 'description' => 'Start a student admission'];
        }
        if ($can('exam.view')) {
            $actions[] = ['label' => 'Examination setup', 'href' => route('exams.index'), 'description' => 'Review exams and assessment plans'];
        }
        if ($can('rbac.view')) {
            $actions[] = ['label' => 'Manage users', 'href' => route('admin.users.index'), 'description' => 'Manage school accounts and access'];
        }
        if ($can('result.view')) {
            $actions[] = ['label' => 'Result approval', 'href' => route('results.index'), 'description' => 'Review result batches and publication'];
        }

        $pdfSummary = null;
        if ($can('result.print')) {
            $pdfSummary = ReportPdfRequest::where('school_id', $schoolId)->where('user_id', $user->id)->whereIn('status', ['QUEUED', 'PROCESSING', 'FAILED'])->latest()->limit(3)->get(['id', 'status', 'created_at']);
        }

        return view('dashboard', compact('year', 'metrics', 'attention', 'actions', 'pdfSummary', 'teacher'));
    }
}
