<?php

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidationValidator;

final class ExamMarksConfiguration
{
    public const FIELDS = ['theory_max_marks', 'practical_max_marks', 'notebook_max_marks', 'oral_max_marks', 'written_max_marks', 'passing_marks'];

    public static function rules(): array
    {
        return array_replace(array_fill_keys(self::FIELDS, ['nullable', 'numeric', 'decimal:0,2', 'between:0,9999.99']), ['passing_marks' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999.99']]);
    }

    public static function check(ValidationValidator $validator): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }
        $data = $validator->getData();
        $parts = ['notebook_max_marks', 'oral_max_marks', 'written_max_marks'];
        $configured = array_filter(Arr::only($data, $parts), fn ($value) => $value !== null);
        if ($configured && (count($configured) !== count($parts) || isset($data['theory_max_marks']) || isset($data['practical_max_marks']))) {
            $validator->errors()->add('notebook_max_marks', 'Enter all three Unit Test II maxima and leave theory and practical blank.');
        }

        $total = MarksConfiguration::total($data);
        if ($total === null || (float) $total <= 0) {
            $validator->errors()->add('theory_max_marks', 'The combined maximum marks must be greater than zero.');
        } elseif ((float) $data['passing_marks'] > (float) $total) {
            $validator->errors()->add('passing_marks', 'Passing marks cannot exceed the configured component total.');
        }
    }

    public static function validate(array $data, array $base = []): array
    {
        $validator = Validator::make(array_replace(array_fill_keys(self::FIELDS, null), Arr::only($base, self::FIELDS), Arr::only($data, self::FIELDS)), self::rules());
        $validator->after(fn ($v) => self::check($v));

        return $validator->validate();
    }
}
