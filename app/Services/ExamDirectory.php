<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamTerm;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ExamDirectory
{
    public const RELATIONS = ['academicYear', 'examTerm', 'schoolClass'];

    public function search(array $filters, bool $terms = false): LengthAwarePaginator
    {
        $query = $terms ? ExamTerm::with('academicYear') : Exam::with(self::RELATIONS);
        if ($terms) {
            $query->withCount('exams')->withExists([
                'exams as has_released_exams' => fn ($exams) => $exams->where('status', '!=', 'DRAFT'),
                'exams as has_open_exams' => fn ($exams) => $exams->whereNotIn('status', ['DRAFT', 'CLOSED']),
            ]);
        }
        foreach ($terms ? ['academic_year_id', 'status'] : ['academic_year_id', 'exam_term_id', 'class_id', 'status'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        $q = $terms ? data_get($filters, 'tables.page.search', $filters['q'] ?? '') : ($filters['q'] ?? '');
        if (is_string($q) && $q !== '') {
            $p = '%'.$q.'%';
            $query->where(function ($s) use ($p, $terms) {
                $s->where('name', 'like', $p)->orWhereHas('academicYear', fn ($y) => $y->where('name', 'like', $p));
                if (! $terms) {
                    $s->orWhereHas('examTerm', fn ($t) => $t->where('name', 'like', $p))->orWhereHas('schoolClass', fn ($c) => $c->where('name', 'like', $p));
                }
            });
        }

        return $query->orderByDesc('academic_year_id')->orderBy('name')->orderBy('id')->paginateTable(20, ['*'], 'page', $terms ? [] : null)->withQueryString();
    }
}
