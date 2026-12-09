<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class AssessmentPlanRound extends Model
{
    use BelongsToSchool;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['weight' => 'decimal:2', 'notebook_weight' => 'decimal:2', 'oral_weight' => 'decimal:2', 'written_weight' => 'decimal:2', 'start_date' => 'date', 'end_date' => 'date'];
    }
}
