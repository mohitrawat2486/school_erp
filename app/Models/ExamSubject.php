<?php

namespace App\Models;

use App\Enums\ExamSubjectStatus;
use App\Models\Concerns\BelongsToSchool;
use App\Support\ExamMarksConfiguration;
use App\Support\MarksConfiguration;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSubject extends Model
{
    use BelongsToSchool;

    public const AUDIT_FIELDS = ['exam_id', 'class_subject_id', 'academic_year_id', 'class_id', 'subject_id', 'theory_max_marks', 'practical_max_marks', 'notebook_max_marks', 'oral_max_marks', 'written_max_marks', 'passing_marks', 'status', 'grade_scale'];

    protected $fillable = ExamMarksConfiguration::FIELDS;

    protected $attributes = ['status' => 'ACTIVE'];

    protected function casts(): array
    {
        return ['status' => ExamSubjectStatus::class, 'grade_scale' => 'array'] + array_fill_keys(ExamMarksConfiguration::FIELDS, 'decimal:2');
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function isGradeOnly(): bool
    {
        return $this->grade_scale !== null;
    }

    public function gradeRule(string $grade): array
    {
        foreach ($this->grade_scale['rules'] ?? [] as $rule) {
            if ($rule['grade'] === $grade) {
                return $rule;
            }
        }

        throw \Illuminate\Validation\ValidationException::withMessages(['grade' => 'Choose a grade from the configured subject scale.']);
    }

    public function maximumMarks(): ?string
    {
        return MarksConfiguration::total($this->only(ExamMarksConfiguration::FIELDS));
    }

    public function studentMarks(): HasMany
    {
        return $this->hasMany(StudentMark::class);
    }
}
