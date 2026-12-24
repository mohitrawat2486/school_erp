<?php

namespace App\Http\Controllers;

use App\Services\ClassResultDirectory;
use App\Services\ClassResultWorkbook;
use App\Services\ConsolidatedMarksheet;
use App\Services\ReportCardPdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class ClassResultController extends Controller
{
    public function select(Request $request, ClassResultDirectory $directory)
    {
        $input = $this->criteriaInput($request, $directory);
        $filters = $directory->validate($input, false);
        $steps = ['academic_year_id' => 'Academic year', 'exam_id' => 'Exam', 'class_id' => 'Class', 'section_id' => 'Section'];
        $field = collect(array_keys($steps))->first(fn ($f) => ! ($filters[$f] ?? null));
        if (! $field) {
            return redirect()->route('class-results.index', $filters);
        }
        $names = ['academic_year_id' => 'academic_year_name', 'exam_id' => 'exam_name', 'class_id' => 'class_name', 'section_id' => 'section_name'];

        return view('class-results.select', $this->criteriaViewData($directory, $filters) + ['filters' => $filters, 'field' => $field, 'label' => $steps[$field], 'records' => $directory->choices($filters, $field, $names[$field])]);
    }

    public function index(Request $request, ClassResultDirectory $directory)
    {
        if ($request->input('report_type') === 'consolidated') {
            $report = app(ConsolidatedMarksheet::class)->generate($request->all());
            $cards = $report['cards'];
            $page = LengthAwarePaginator::resolveCurrentPage();
            $report['cards'] = (new LengthAwarePaginator($cards->forPage($page, 10), $cards->count(), 10, $page,
                ['path' => $request->url()]))->appends($report['filters']);

            return response()->view('class-results.consolidated', $report + $this->criteriaViewData($directory, $report['filters']))
                ->header('Cache-Control', 'private, no-store');
        }
        $input = $this->criteriaInput($request, $directory);
        if (! collect(['academic_year_id', 'exam_id', 'class_id'])->every(fn ($field) => filled($input[$field] ?? null))) {
            return redirect()->route('class-results.select', array_filter($input, fn ($value) => $value !== null && $value !== ''));
        }
        $filters = $directory->validate($input);
        $query = $directory->query($filters);
        $context = $directory->query($filters, true)->firstOrFail();

        return view('class-results.index', $this->criteriaViewData($directory, $filters) + ['results' => $query->paginateTable(20, ['*'], 'page', ['student_name'])->withQueryString(), 'filters' => $filters, 'context' => $context, 'sectionName' => ($filters['section_id'] ?? null) ? $directory->query(array_diff_key($filters, ['q' => 1, 'result_status' => 1, 'report_type' => 1]))->value('section_name') : null]);
    }

    private function criteriaInput(Request $request, ClassResultDirectory $directory): array
    {
        $input = $request->all();
        if (filled($input['context_key'] ?? null)) {
            $context = $directory->contexts()->first(fn ($row) => $this->contextKey($row->academic_year_id, $row->exam_id, $row->class_id) === $input['context_key']);
            if (! $context) {
                throw ValidationException::withMessages(['context_key' => 'Choose a published class and assessment.']);
            }
            $input['academic_year_id'] = $context->academic_year_id;
            $input['exam_id'] = $context->exam_id;
            $input['class_id'] = $context->class_id;
        }

        return $input;
    }

    private function contextKey(int|string $yearId, int|string $examId, int|string $classId): string
    {
        return $yearId.'-'.$examId.'-'.$classId;
    }

    private function criteriaViewData(ClassResultDirectory $directory, array $filters): array
    {
        $contextRows = $directory->contexts();
        $classOptions = $contextRows->unique(fn ($row) => $this->contextKey($row->academic_year_id, $row->exam_id, $row->class_id))->values();
        $selectedKey = ($filters['academic_year_id'] ?? null) && ($filters['exam_id'] ?? null) && ($filters['class_id'] ?? null)
            ? $this->contextKey($filters['academic_year_id'], $filters['exam_id'], $filters['class_id']) : '';
        $sections = $selectedKey ? $contextRows->filter(fn ($row) => $this->contextKey($row->academic_year_id, $row->exam_id, $row->class_id) === $selectedKey)->values() : collect();

        return ['classOptions' => $classOptions, 'sectionOptions' => $sections, 'allSectionOptions' => $contextRows, 'selectedContextKey' => $selectedKey];
    }

    public function print(Request $request, ClassResultDirectory $directory)
    {
        abort_unless($request->user()->can('result.print'), 403);
        if ($request->input('report_type') === 'consolidated') {
            $report = $this->consolidatedOutput($request);

            return response()->view('class-results.consolidated-print', $report)->header('Cache-Control', 'private, no-store');
        }
        $filters = $directory->validate($request->all());
        $data = $request->validate(['scope' => 'required|in:selected,filtered,class', 'ids' => 'array', 'ids.*' => 'integer']);
        $rows = $directory->output($filters, $data['scope'], $data['ids'] ?? []);

        return response()->view('class-results.print', ['results' => $rows, 'context' => $rows->first()])->header('Cache-Control', 'private, no-store');
    }

    public function export(Request $request, ClassResultDirectory $directory, ClassResultWorkbook $workbook)
    {
        abort_unless($request->user()->can('result.print'), 403);
        if ($request->input('report_type') === 'consolidated') {
            $report = $this->consolidatedOutput($request);
            if ($report['cards']->count() > config('reports.max_batch_students')) {
                throw ValidationException::withMessages(['section_id' => 'Choose a smaller section for the PDF download.']);
            }

            return response(app(ReportCardPdf::class)->consolidated($report))
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="consolidated-marksheet.pdf"')
                ->header('Cache-Control', 'private, no-store');
        }
        $filters = $directory->validate($request->all());
        $rows = $directory->output($filters, 'filtered');
        $path = $workbook->create($rows);

        return response()->download($path, 'class-results.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'private, no-store'])->deleteFileAfterSend(true);
    }

    private function consolidatedOutput(Request $request): array
    {
        $report = app(ConsolidatedMarksheet::class)->generate($request->all());
        if ($report['cards']->isEmpty()) {
            throw ValidationException::withMessages(['results' => 'No published results match this selection.']);
        }

        return $report;
    }
}
