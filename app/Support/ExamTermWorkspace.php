<?php

namespace App\Support;

use App\Enums\ExamTermStatus;
use App\Models\ExamTerm;
use Illuminate\Validation\Rule;

final class ExamTermWorkspace
{
    public static function formData(ExamTerm $term): array
    {
        return ['id' => $term->id, 'name' => $term->name, 'year_id' => $term->academic_year_id, 'year' => $term->academicYear->name, 'status' => $term->status->value,
            'update_url' => route('exam-terms.update', $term), 'status_url' => route($term->status === ExamTermStatus::Active ? 'exam-terms.deactivate' : 'exam-terms.activate', $term)];
    }

    public static function rules(): array
    {
        return [
            'directory' => ['sometimes', 'array:q,status,academic_year_id,page,tables'],
            'directory.q' => ['nullable', 'string', 'max:100'],
            'directory.status' => ['nullable', Rule::enum(ExamTermStatus::class)],
            'directory.academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', app(CurrentSchool::class)->id())],
            'directory.page' => ['nullable', 'integer', 'between:1,100000'],
            'directory.tables' => ['sometimes', 'array:page'],
            'directory.tables.page' => ['sometimes', 'array:search,length'],
            'directory.tables.page.search' => ['nullable', 'string', 'max:100'],
            'directory.tables.page.length' => ['sometimes', 'integer', Rule::in([10, 20, 25, 50, 100])],
        ];
    }
}
