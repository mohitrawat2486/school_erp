<?php

namespace App\Services;

use App\Enums\ExamStatus;
use App\Enums\StudentMarkStatus;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\GradingScheme;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentEnrollment;
use App\Models\StudentMark;
use App\Models\User;
use App\Support\CurrentSchool;
use App\Support\MarksConfiguration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MarksEntryService
{
    private function hundredths(mixed $value): int
    {
        $parts = explode('.', (string) $value);

        return (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
    }

    public function writable(ExamSubject $subject): bool
    {
        return in_array($subject->exam->status, [ExamStatus::Open, ExamStatus::MarksEntry], true) && $subject->exam->academicYear->status->value === 'ACTIVE' && $subject->status->value === 'ACTIVE' && $subject->exam->schoolClass->status->value === 'ACTIVE' && $subject->exam->examTerm->status->value === 'ACTIVE' && $subject->classSubject->status->value === 'ACTIVE' && $subject->subject->status->value === 'ACTIVE';
    }

    public function canSetScale(User $actor, ExamSubject $subject): bool
    {
        if (! $actor->can('marks.enter') || ! $this->writable($subject)) {
            return false;
        }
        $access = app(MarksAccess::class);

        // A subject uses one scale across all sections of this exam.
        return $access->elevated($actor) || $actor->can('exam.update')
            || Section::eligible()->where('class_id', $subject->class_id)->get()
                ->every(fn ($section) => $access->canEnterSection($actor, $subject, $section));
    }

    public function setScale(User $actor, ExamSubject $subject, Section $section, ?int $schemeId): void
    {
        DB::transaction(function () use ($actor, $subject, $section, $schemeId) {
            School::whereKey(app(CurrentSchool::class)->id())->lockForUpdate()->firstOrFail();
            $actor = $actor->fresh();
            $subject = ExamSubject::whereKey($subject->id)->lockForUpdate()->firstOrFail();
            $section = Section::eligible()->where('class_id', $subject->class_id)->findOrFail($section->id);
            $access = app(MarksAccess::class);
            $access->authorize($actor, $subject, $section->id);
            abort_unless($access->canEnterSection($actor, $subject, $section) && $this->canSetScale($actor, $subject), 403);

            $entered = $subject->studentMarks()->where(function ($query) {
                $query->where('status', '!=', 'DRAFT')->orWhere('is_absent', true)->orWhere('is_not_evaluated', true)
                    ->orWhereNotNull('direct_grade');
                foreach (MarksConfiguration::markFields() as $field) {
                    $query->orWhereNotNull($field);
                }
            })->exists();
            if ($entered) {
                throw ValidationException::withMessages(['grading_scheme_id' => 'This subject already has entries. Clear draft scores in all sections before changing its grading method.']);
            }
            $scale = null;
            if ($schemeId !== null) {
                $scheme = GradingScheme::where('status', 'ACTIVE')->findOrFail($schemeId);
                app(GradingSchemeService::class)->assertComplete($scheme);
                // Keep the chosen scale stable if the school later revises the scheme.
                $scale = $scheme->only(['id', 'name', 'lock_version']) + [
                    'rules' => $scheme->rules()->orderByDesc('min_percentage')
                        ->get(['id', 'grade', 'grade_point', 'min_percentage', 'max_percentage', 'remarks'])->toArray(),
                ];
            }
            $before = $subject->only(ExamSubject::AUDIT_FIELDS);
            $subject->grade_scale = $scale;
            $subject->save();
            app(AuditLogger::class)->record($actor, 'EXAM_SUBJECT_GRADING_CHANGED', 'exam_subject', $subject->id,
                $before, $subject->only(ExamSubject::AUDIT_FIELDS), 'examinations');
        });
    }

    public function roster(ExamSubject $subject, Section $section)
    {
        return StudentEnrollment::with('student')->where('academic_year_id', $subject->academic_year_id)->where('class_id', $subject->class_id)->where('section_id', $section->id)->where('status', 'ACTIVE')->whereHas('student', fn ($q) => $q->where('status', 'ACTIVE'));
    }

    public function save(User $actor, ExamSubject $subject, Section $section, array $data, int $maxRows = 20): void
    {
        abort_unless((int) $subject->school_id === app(CurrentSchool::class)->id() && (int) $section->school_id === app(CurrentSchool::class)->id(), 403);
        $rowFields = ['enrollment_id', 'version', 'is_absent', 'is_not_evaluated', 'remarks', 'direct_grade'];
        $rules = ['action' => 'required|in:draft,submit', 'rows' => 'required|array|min:1|max:'.$maxRows, 'rows.*.enrollment_id' => 'required|integer|distinct|min:1', 'rows.*.version' => 'required|integer|min:0', 'rows.*.is_absent' => 'required|boolean', 'rows.*.is_not_evaluated' => 'sometimes|boolean', 'rows.*.remarks' => 'nullable|string|max:500'];
        $rules['rows.*.direct_grade'] = 'nullable|string|max:20';
        foreach (MarksConfiguration::markFields() as $field) {
            $rowFields[] = $field;
            $rules['rows.*.'.$field] = 'nullable|numeric|decimal:0,2|between:0,9999.99';
        }
        $rules['rows.*'] = 'array:'.implode(',', $rowFields);
        Validator::make($data, $rules)->validate();
        DB::transaction(function () use ($actor, $subject, $section, $data) {
            School::whereKey(app(CurrentSchool::class)->id())->lockForUpdate()->firstOrFail();
            $actor = $actor->fresh();
            abort_unless($actor, 403);
            $exam = Exam::whereKey($subject->exam_id)->lockForUpdate()->firstOrFail();
            $subject = ExamSubject::whereKey($subject->id)->lockForUpdate()->firstOrFail();
            $subject->setRelation('exam', $exam);
            $section = Section::whereKey($section->id)->lockForUpdate()->firstOrFail();
            app(MarksAccess::class)->authorize($actor, $subject, $section->id);
            abort_unless(app(MarksAccess::class)->canEnterSection($actor, $subject, $section), 403);
            abort_unless($actor->can('marks.enter') && ($data['action'] !== 'submit' || $actor->can('marks.submit')), 403);
            if (! $this->writable($subject) || ! $section->isEligible() || (int) $section->class_id !== (int) $subject->class_id || $exam->examTerm->status->value !== 'ACTIVE') {
                throw ValidationException::withMessages(['context' => 'Marks entry requires an open exam, active year, term, class, section and subject.']);
            }
            app(ExamSubjectService::class)->assertReady($exam);
            foreach ($data['rows'] as $index => $row) {
                $enrollment = $this->roster($subject, $section)->whereKey($row['enrollment_id'])->lockForUpdate()->first();
                if (! $enrollment) {
                    throw ValidationException::withMessages(["rows.$index.enrollment_id" => 'This student is not in the active roster for this exam and section.']);
                }
                $mark = StudentMark::where('exam_id', $exam->id)->where('student_id', $enrollment->student_id)->where('subject_id', $subject->subject_id)->lockForUpdate()->first();
                if ($mark && ($mark->status !== StudentMarkStatus::Draft || (int) $mark->enrollment_id !== $enrollment->id)) {
                    throw ValidationException::withMessages(["rows.$index" => 'Submitted marks are read-only.']);
                }
                if ((int) $row['version'] !== ($mark?->lock_version ?? 0)) {
                    throw ValidationException::withMessages(["rows.$index" => 'Marks changed since this page was loaded. Reload before saving.']);
                }
                if ($mark) {
                    abort_unless($actor->can('marks.update'), 403);
                }
                $absent = (bool) $row['is_absent'];
                $notEvaluated = (bool) ($row['is_not_evaluated'] ?? false);
                if ($absent && $notEvaluated) {
                    throw ValidationException::withMessages(["rows.$index" => 'A student cannot be both absent and not evaluated.']);
                }
                $grade = $row['direct_grade'] ?? null;
                if ($grade !== null) {
                    if (! $subject->isGradeOnly() || $absent || $notEvaluated) {
                        throw ValidationException::withMessages(["rows.$index.direct_grade" => 'Grades are only allowed for evaluated students in grade-only subjects.']);
                    }
                    $subject->gradeRule($grade);
                }
                $values = ['direct_grade' => $grade];
                $complete = ! $subject->isGradeOnly() || $absent || $notEvaluated || $grade !== null;
                foreach (MarksConfiguration::LABELS as $component => $label) {
                    $field = $component.'_marks';
                    $max = $subject->isGradeOnly() ? null : $subject->{$component.'_max_marks'};
                    $value = $row[$field] ?? null;
                    if ($value !== null && ($absent || $notEvaluated || $max === null || $this->hundredths($value) > $this->hundredths($max))) {
                        throw ValidationException::withMessages(["rows.$index.$field" => 'Enter a value within the configured component maximum, or leave blank when absent/unused.']);
                    }
                    if (! $absent && ! $notEvaluated && $max !== null && $value === null) {
                        $complete = false;
                    }
                    $values[$field] = $value;
                }
                if ($data['action'] === 'submit' && ! $complete) {
                    throw ValidationException::withMessages(["rows.$index" => $subject->isGradeOnly() ? 'Choose a grade for each evaluated student before submitting.' : 'Complete every configured component or mark the student absent before submitting.']);
                }
                $values['total_marks'] = $complete && ! $absent && ! $notEvaluated
                    ? MarksConfiguration::total($values, '_marks') : null;
                $values['is_absent'] = $absent;
                $values['is_not_evaluated'] = $notEvaluated;
                $values['remarks'] = $row['remarks'] ?? null;
                $new = ! $mark;
                $before = $mark?->getAttributes() ?? [];
                $mark ??= new StudentMark;
                if ($new) {
                    $mark->forceFill(['academic_year_id' => $subject->academic_year_id, 'class_id' => $subject->class_id, 'exam_id' => $exam->id, 'exam_subject_id' => $subject->id, 'subject_id' => $subject->subject_id, 'student_id' => $enrollment->student_id, 'enrollment_id' => $enrollment->id, 'status' => 'DRAFT']);
                }
                $mark->forceFill($values);
                if ($data['action'] === 'submit') {
                    $mark->forceFill(['status' => 'SUBMITTED', 'submitted_by' => $actor->id, 'submitted_at' => now()]);
                }
                if (! $new && ! $mark->isDirty()) {
                    continue;
                }
                $mark->entered_by = $actor->id;
                $mark->lock_version = ($new ? 0 : $mark->lock_version) + 1;
                $mark->save();
                app(AuditLogger::class)->record($actor, $data['action'] === 'submit' ? 'MARKS_SUBMITTED' : 'MARKS_DRAFT_SAVED', 'student_mark', $mark->id, $before, $mark->getAttributes(), 'examinations');
            }
            if ($exam->status === ExamStatus::Open) {
                $before = $exam->only(Exam::AUDIT_FIELDS);
                $exam->status = ExamStatus::MarksEntry;
                $exam->save();
                app(AuditLogger::class)->record($actor, 'EXAM_MARKS_ENTRY_STARTED', 'exam', $exam->id, $before, $exam->only(Exam::AUDIT_FIELDS), 'examinations');
            }
        });
    }

    public function saveExamGrid(User $actor, Exam $exam, Section $section, iterable $subjects, array $data): void
    {
        Validator::make($data, ['action'=>'required|in:draft,submit','subjects'=>'required|array|min:1|max:100','subjects.*'=>'array','subjects.*.rows'=>'sometimes|array|min:1|max:100'])->validate();
        DB::transaction(function () use ($actor, $exam, $section, $subjects, $data) {
            foreach ($subjects as $subject) {
                $rows = $data['subjects'][$subject->id]['rows'] ?? [];
                if ($rows === []) continue;
                $this->save($actor, $subject, $section, ['action'=>$data['action'],'rows'=>$rows], 100);
            }
        });
    }
}
