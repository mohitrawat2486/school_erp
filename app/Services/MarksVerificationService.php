<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\School;
use App\Models\StudentMark;
use App\Models\User;
use App\Models\ExamSubject;
use App\Models\Section;
use App\Models\StudentEnrollment;
use App\Support\CurrentSchool;
use App\Support\MarksConfiguration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MarksVerificationService
{
    public function verifySection(User $actor, ExamSubject $subject, Section $section): void
    {
        abort_unless((int) $subject->school_id === app(CurrentSchool::class)->id(), 403);
        DB::transaction(function () use ($actor, $subject, $section) {
            School::whereKey(app(CurrentSchool::class)->id())->lockForUpdate()->firstOrFail();
            $actor = $actor->fresh();
            $exam = Exam::with(['academicYear', 'schoolClass', 'examTerm'])->whereKey($subject->exam_id)->lockForUpdate()->firstOrFail();
            $subject = ExamSubject::whereKey($subject->id)->lockForUpdate()->firstOrFail();
            $subject->setRelation('exam', $exam);
            $section = Section::whereKey($section->id)->lockForUpdate()->firstOrFail();
            abort_unless($actor && $actor->can('marks.view') && $actor->can('marks.verify'), 403);
            abort_unless(app(MarksAccess::class)->elevated($actor) || app(MarksAccess::class)->canVerifySection($actor, $subject, $section), 403);
            if (! in_array($exam->status->value, ['OPEN', 'MARKS_ENTRY'], true) || $exam->academicYear->status->value !== 'ACTIVE'
                || ! app(MarksEntryService::class)->writable($subject) || ! $section->isEligible() || (int) $section->class_id !== (int) $subject->class_id) {
                throw ValidationException::withMessages(['context' => 'Verification requires an active class, section and subject with an open assessment.']);
            }
            app(ExamSubjectService::class)->assertReady($exam);
            $enrollments = StudentEnrollment::with(['student', 'section'])->where('academic_year_id', $subject->academic_year_id)->where('class_id', $subject->class_id)
                ->where('section_id', $section->id)->where('status', 'ACTIVE')->whereHas('student', fn ($q) => $q->where('status', 'ACTIVE'))->lockForUpdate()->get();
            if ($enrollments->isEmpty()) {
                throw ValidationException::withMessages(['roster' => 'There are no active students to verify.']);
            }
            $marks = StudentMark::with(['exam', 'examSubject.exam.academicYear', 'examSubject.exam.schoolClass', 'examSubject.exam.examTerm', 'examSubject.classSubject', 'examSubject.subject', 'enrollment.section', 'enrollment.student'])
                ->where('exam_subject_id', $subject->id)->whereIn('enrollment_id', $enrollments->pluck('id'))->lockForUpdate()->get()->keyBy('enrollment_id');
            foreach ($enrollments as $enrollment) {
                $mark = $marks->get($enrollment->id);
                if (! $mark || ! in_array($mark->status->value, ['SUBMITTED', 'VERIFIED'], true)) {
                    throw ValidationException::withMessages(['roster' => 'Every active student must have submitted marks before this section can be verified.']);
                }
                if ($mark->status->value === 'SUBMITTED') {
                    $this->assertReady($mark);
                }
            }
            foreach ($enrollments as $enrollment) {
                $mark = $marks->get($enrollment->id);
                if ($mark->status->value !== 'SUBMITTED') continue;
                $before = $mark->getAttributes();
                $mark->forceFill(['status' => 'VERIFIED', 'verified_by' => $actor->id, 'verified_at' => now(), 'lock_version' => $mark->lock_version + 1])->save();
                app(AuditLogger::class)->record($actor, 'MARKS_VERIFIED', 'student_mark', $mark->id, $before, $mark->getAttributes(), 'examinations');
            }
        });
    }

    public function transition(User $actor, StudentMark $mark, array $data): void
    {
        abort_unless((int) $mark->school_id === app(CurrentSchool::class)->id(), 403);
        Validator::make($data, ['action' => 'required|in:verify,lock,unlock', 'version' => 'required|integer|min:1', 'reason' => ['required_if:action,unlock', 'nullable', 'string', 'max:1000'], 'status' => 'prohibited', 'verified_by' => 'prohibited', 'locked_by' => 'prohibited', 'total_marks' => 'prohibited'])->validate();
        if ($data['action'] === 'unlock' && trim($data['reason'] ?? '') === '') {
            throw ValidationException::withMessages(['reason' => 'Explain why these locked marks need correction.']);
        }
        DB::transaction(function () use ($actor, $mark, $data) {
            School::whereKey(app(CurrentSchool::class)->id())->lockForUpdate()->firstOrFail();
            $actor = $actor->fresh();
            abort_unless($actor, 403);
            $mark = StudentMark::whereKey($mark->id)->lockForUpdate()->firstOrFail();
            $exam = Exam::whereKey($mark->exam_id)->lockForUpdate()->firstOrFail();
            $mark->setRelation('exam', $exam);
            if ($data['action'] === 'verify') {
                abort_unless((int) $mark->school_id === app(CurrentSchool::class)->id() && $actor->can('marks.view') && $actor->can('marks.verify'), 403);
                abort_unless(app(MarksAccess::class)->elevated($actor) || app(MarksAccess::class)->canVerifySection($actor, $mark->examSubject, $mark->enrollment->section), 403);
                abort_unless($mark->status->value === 'SUBMITTED', 403);
            } else {
                Gate::forUser($actor)->authorize('transition', [$mark, $data['action']]);
            }
            if ((int) $data['version'] !== $mark->lock_version) {
                throw ValidationException::withMessages(['version' => 'These marks changed. Reload the record before continuing.']);
            }
            $expected = ['verify' => 'SUBMITTED', 'lock' => 'VERIFIED', 'unlock' => 'LOCKED'][$data['action']];
            if ($mark->status->value !== $expected) {
                throw ValidationException::withMessages(['workflow' => 'This action requires '.$expected.' marks. Refresh the roster and select the row again.']);
            }
            if ($exam->academicYear->status->value !== 'ACTIVE') {
                throw ValidationException::withMessages(['workflow' => 'Marks can only be changed while the academic year is active.']);
            }
            if (! in_array($exam->status->value, ['MARKS_ENTRY', 'OPEN'], true)) {
                $message = match ($exam->status->value) {
                    'VERIFICATION', 'APPROVED' => 'A result batch is under review. Return it from Result Approval to restore Marks Entry, then unlock these marks.',
                    'PUBLISHED' => 'This assessment has published results. Its marks are read-only and cannot be unlocked.',
                    'CLOSED' => 'This assessment is closed; marks are read-only in its current workflow.',
                    default => 'This assessment must be Open or in Marks Entry before changing marks.',
                };
                throw ValidationException::withMessages(['workflow' => $message]);
            }
            if ($data['action'] !== 'unlock') {
                $this->assertReady($mark);
            }
            $before = $mark->getAttributes();
            if ($data['action'] === 'verify') {
                $mark->forceFill(['status' => 'VERIFIED', 'verified_by' => $actor->id, 'verified_at' => now()]);
            }
            if ($data['action'] === 'lock') {
                $mark->forceFill(['status' => 'LOCKED', 'locked_by' => $actor->id, 'locked_at' => now()]);
            }
            if ($data['action'] === 'unlock') {
                $mark->forceFill(['status' => 'DRAFT', 'submitted_by' => null, 'submitted_at' => null, 'verified_by' => null, 'verified_at' => null, 'locked_by' => null, 'locked_at' => null]);
            }
            $mark->lock_version++;
            $mark->save();
            $after = $mark->getAttributes();
            if ($data['action'] === 'unlock') {
                $after['unlock_reason'] = trim($data['reason']);
            }
            app(AuditLogger::class)->record($actor, match ($data['action']) {
                'verify' => 'MARKS_VERIFIED','lock' => 'MARKS_LOCKED','unlock' => 'MARKS_UNLOCKED'
            }, 'student_mark', $mark->id, $before, $after, 'examinations');
        });
    }

    public function transitionMany(User $actor, array $versions, string $action, ?string $reason = null): int
    {
        Validator::make([
            'action' => $action,
            'versions' => $versions,
            'reason' => $reason,
        ], [
            'action' => 'required|in:lock,unlock',
            'versions' => 'required|array|min:1|max:5000',
            'versions.*' => 'required|integer|min:1',
            'reason' => ['required_if:action,unlock', 'nullable', 'string', 'max:1000'],
        ])->validate();
        if ($action === 'unlock' && trim($reason ?? '') === '') {
            throw ValidationException::withMessages(['reason' => 'Explain why these locked marks need correction.']);
        }

        $ids = array_map('intval', array_keys($versions));
        sort($ids);
        DB::transaction(function () use ($actor, $versions, $action, $reason, $ids) {
            School::whereKey(app(CurrentSchool::class)->id())->lockForUpdate()->firstOrFail();
            $actor = $actor->fresh();
            abort_unless($actor, 403);
            $marks = StudentMark::whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            abort_unless($marks->count() === count($ids), 404);

            foreach ($ids as $id) {
                $this->transition($actor, $marks->get($id), [
                    'action' => $action,
                    'version' => $versions[$id] ?? $versions[(string) $id] ?? null,
                    'reason' => $reason,
                ]);
            }
        });

        return count($ids);
    }

    private function assertReady(StudentMark $mark): void
    {
        $subject = $mark->examSubject;
        $enrollment = $mark->enrollment;
        if (! app(MarksEntryService::class)->writable($subject) || ! $enrollment->section->isEligible() || $enrollment->status->value !== 'ACTIVE' || $enrollment->student->status->value !== 'ACTIVE') {
            throw ValidationException::withMessages(['context' => 'Resolve inactive exam, subject or student enrollment context before review.']);
        }
        $marks = $mark->only(MarksConfiguration::markFields());
        if ($mark->direct_grade !== null && (! $subject->isGradeOnly() || $mark->is_absent || $mark->is_not_evaluated)) {
            throw ValidationException::withMessages(['marks' => 'This record cannot have a direct grade.']);
        }
        if ($mark->is_not_evaluated) {
            if ($mark->is_absent || array_filter($marks, fn ($value) => $value !== null) || $mark->total_marks !== null || ! $mark->submitted_by || ! $mark->submitted_at) {
                throw ValidationException::withMessages(['marks' => 'Not evaluated rows must have no marks and complete submission metadata.']);
            }

            return;
        }
        app(ExamSubjectService::class)->assertReady($mark->exam);
        if ($subject->isGradeOnly() && ! $mark->is_absent) {
            $subject->gradeRule($mark->direct_grade ?? '');
        }
        $rules = [];
        foreach (MarksConfiguration::LABELS as $part => $label) {
            $max = $subject->{$part.'_max_marks'};
            $rules[$part.'_marks'] = ($subject->isGradeOnly() || $mark->is_absent || $max === null) ? ['prohibited'] : ['required', 'numeric', 'decimal:0,2', 'between:0,'.$max];
        }
        Validator::make($marks, $rules)->validate();
        $total = $mark->is_absent ? null : MarksConfiguration::total($marks, '_marks');
        if ($total !== $mark->total_marks || ! $mark->submitted_by || ! $mark->submitted_at || ($mark->status->value === 'VERIFIED' && (! $mark->verified_by || ! $mark->verified_at))) {
            throw ValidationException::withMessages(['marks' => 'These marks have invalid totals or workflow metadata.']);
        }
    }
}
