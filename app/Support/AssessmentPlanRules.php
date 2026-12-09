<?php

namespace App\Support;

use App\Models\AssessmentPlan;
use Illuminate\Validation\Rule;

final class AssessmentPlanRules
{
    public static function rules(?AssessmentPlan $plan = null): array
    {
        $rules = [
            'academic_year_id' => $plan ? ['prohibited'] : ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', app(CurrentSchool::class)->id())->whereNull('deleted_at')],
            'class_id' => $plan ? ['prohibited'] : ['required', 'integer', Rule::exists('classes', 'id')->where('school_id', app(CurrentSchool::class)->id())->where('status', 'ACTIVE')],
            'grade_level' => $plan ? ['prohibited'] : ['required', 'integer', 'between:1,12'],
            'version' => $plan ? ['required', 'integer', 'min:1'] : ['prohibited'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'rounds' => ['required', 'array:'.implode(',', array_keys(config('assessment-plans.junior.rounds'))), 'size:4'],
            'subjects' => ['required', 'array', 'min:1', 'max:100'],
            'subjects.*' => ['array:class_subject_id,'.implode(',', array_keys(config('assessment-plans.subject_fields')))],
            'subjects.*.class_subject_id' => ['required', 'integer', 'min:1', 'distinct'],
        ];
        foreach (['school_id', 'id', 'preset', 'status', 'created_by', 'updated_by', 'assessment_plan_id'] as $field) {
            $rules[$field] = ['prohibited'];
        }
        foreach (config('assessment-plans.junior.rounds') as $code => $round) {
            $components = $code === 'ut2' ? ['notebook_weight', 'oral_weight', 'written_weight'] : [];
            $rules['rounds.'.$code] = ['required', 'array:'.implode(',', ['name', 'weight', 'start_date', 'end_date', ...$components])];
            $rules['rounds.'.$code.'.name'] = ['required', 'string', 'max:100'];
            $rules['rounds.'.$code.'.weight'] = ['required', 'numeric', 'decimal:0,2', 'between:0,300'];
            foreach ($components as $component) {
                $rules['rounds.'.$code.'.'.$component] = ['required', 'numeric', 'decimal:0,2', 'between:0,50'];
            }
            $rules['rounds.'.$code.'.start_date'] = ['nullable', 'required_with:rounds.'.$code.'.end_date', 'date_format:Y-m-d'];
            $rules['rounds.'.$code.'.end_date'] = ['nullable', 'required_with:rounds.'.$code.'.start_date', 'date_format:Y-m-d', 'after_or_equal:rounds.'.$code.'.start_date'];
        }
        foreach (array_keys(config('assessment-plans.subject_fields')) as $field) {
            $minimum = in_array($field, ['session_practical_max_marks', 'passing_marks'], true) ? '0' : '0.01';
            $rules['subjects.*.'.$field] = ['nullable', 'numeric', 'decimal:0,2', 'between:'.$minimum.',9999.99'];
        }

        return $rules;
    }
}
