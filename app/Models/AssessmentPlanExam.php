<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentPlanExam extends Model
{
    use BelongsToSchool;

    protected $guarded = ['*'];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }
}
