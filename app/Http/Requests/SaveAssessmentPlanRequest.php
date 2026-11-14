<?php

namespace App\Http\Requests;

use App\Models\AssessmentPlan;
use App\Support\AssessmentPlanRules;
use Illuminate\Foundation\Http\FormRequest;

class SaveAssessmentPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $plan = $this->route('assessment_plan');

        return $plan ? $this->user()->can('update', $plan) : $this->user()->can('create', AssessmentPlan::class);
    }

    public function rules(): array
    {
        return AssessmentPlanRules::rules($this->route('assessment_plan'));
    }
}
