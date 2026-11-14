<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class AssessmentPlan extends Model
{
    use BelongsToSchool;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['grade_level' => 'integer', 'version' => 'integer', 'generated_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw ValidationException::withMessages(['plan' => 'Assessment plans are retained as history.']));
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class)->withTrashed();
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(AssessmentPlanRound::class)->orderBy('position');
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(AssessmentPlanSubject::class)->orderBy('subject_name')->orderBy('class_subject_id');
    }

    public function setupExams(): HasMany
    {
        return $this->hasMany(AssessmentPlanExam::class);
    }

    public function presetName(): string
    {
        return $this->preset === 'SENIOR_9_12' ? 'Classes 9–12 assessment' : 'Classes 1–8 assessment';
    }
}
