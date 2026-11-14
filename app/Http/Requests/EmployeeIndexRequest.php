<?php

namespace App\Http\Requests;

use App\Enums\EmployeeStatus;
use App\Enums\EmployeeType;
use App\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Employee::class);
    }

    public function rules(): array
    {
        return [
            'tables' => ['sometimes', 'array', 'max:10'],
            'tables.*' => ['array:search,length'],
            'tables.*.search' => ['nullable', 'string', 'max:100'],
            'tables.*.length' => ['sometimes', 'integer', Rule::in([10, 20, 25, 50, 100])],
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(EmployeeStatus::class)],
            'type' => ['nullable', Rule::enum(EmployeeType::class)],
        ];
    }
}
