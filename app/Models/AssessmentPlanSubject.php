<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class AssessmentPlanSubject extends Model
{
    use BelongsToSchool;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return array_fill_keys(array_keys(config('assessment-plans.subject_fields')), 'decimal:2');
    }
}
