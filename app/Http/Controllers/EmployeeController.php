<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeStatus;
use App\Enums\EmployeeType;
use App\Http\Requests\EmployeeIndexRequest;
use App\Http\Requests\SaveEmployeeRequest;
use App\Models\Employee;
use App\Services\EmployeeService;
use App\Support\CurrentSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeController extends Controller
{
    public function index(EmployeeIndexRequest $request): View
    {
        $filters = $request->validated();
        $totals = [
            'employees' => Employee::count(),
            'active' => Employee::where('status', EmployeeStatus::Active)->count(),
            'inactive' => Employee::where('status', EmployeeStatus::Inactive)->count(),
            'teachers' => Employee::where('employee_type', EmployeeType::Teacher)->count(),
        ];

        return view('employees.index', [
            'employees' => $this->directoryQuery($filters)->paginateTable(20, ['*'], 'page', [])->withQueryString(),
            'filters' => $filters,
            'totals' => $totals,
        ]);
    }

    private function directoryQuery(array $filters): Builder
    {
        $query = Employee::query();
        $q = data_get($filters, 'tables.page.search', $filters['q'] ?? '');
        if (is_string($q) && $q !== '') {
            $pattern = '%'.$q.'%';
            $query->where(function ($search) use ($pattern) {
                $search->where('employee_number', 'like', $pattern)
                    ->orWhereRaw("CONCAT_WS(' ', first_name, middle_name, last_name) LIKE ?", [$pattern])
                    ->orWhere('email', 'like', $pattern)->orWhere('department', 'like', $pattern)
                    ->orWhere('employee_type', 'like', $pattern)->orWhere('designation', 'like', $pattern)
                    ->orWhere('phone', 'like', $pattern)->orWhere('status', 'like', $pattern);
            });
        }
        if ($status = $filters['status'] ?? null) {
            $query->where('status', $status);
        }
        if ($type = $filters['type'] ?? null) {
            $query->where('employee_type', $type);
        }

        return $query->orderBy('first_name')->orderBy('last_name')->orderBy('id');
    }

    public function export(EmployeeIndexRequest $request): StreamedResponse
    {
        $query = $this->directoryQuery($request->validated());
        $school = app(CurrentSchool::class)->get();

        return response()->streamDownload(function () use ($query, $school) {
            app(CurrentSchool::class)->set($school);
            $stream = fopen('php://output', 'w');
            try {
                fwrite($stream, "\xEF\xBB\xBF");
                fputcsv($stream, ['Employee number', 'Employee', 'Type', 'Department', 'Phone', 'Status'], ',', '"', '');
                foreach ($query->lazy(200) as $employee) {
                    $values = [$employee->employee_number, $employee->fullName(), $employee->employee_type->label(), $employee->department ?? '', $employee->phone ?? '', $employee->status->value];
                    fputcsv($stream, array_map(fn ($value) => is_string($value) && preg_match('/^\s*[=+\-@]|^[\t\r\n]/', $value) ? "'".$value : $value, $values), ',', '"', '');
                }
            } finally {
                fclose($stream);
                app(CurrentSchool::class)->clear();
            }
        }, 'employees.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function create(): View
    {
        Gate::authorize('create', Employee::class);

        return view('employees.form', ['employee' => new Employee]);
    }

    public function store(SaveEmployeeRequest $request, EmployeeService $service): RedirectResponse
    {
        $employee = $service->save($request->user(), null, $request->validated(), $request->file('photo'));

        return redirect()->route('employees.show', $employee)->with('status', 'Employee created.');
    }

    public function show(Employee $employee): View
    {
        Gate::authorize('view', $employee);

        return view('employees.show', compact('employee'));
    }

    public function preview(Employee $employee): Response
    {
        Gate::authorize('view', $employee);

        return response()->view('employees.partials.preview', compact('employee'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function edit(Employee $employee): View
    {
        Gate::authorize('update', $employee);

        return view('employees.form', compact('employee'));
    }

    public function update(SaveEmployeeRequest $request, Employee $employee, EmployeeService $service): RedirectResponse
    {
        $service->save($request->user(), $employee, $request->validated(), $request->file('photo'));

        return redirect()->route('employees.show', $employee)->with('status', 'Employee saved.');
    }

    public function activate(Request $request, Employee $employee, EmployeeService $service): RedirectResponse
    {
        $service->setStatus($request->user(), $employee, EmployeeStatus::Active);

        return redirect()->route('employees.show', $employee)->with('status', 'Employee activated.');
    }

    public function deactivate(Request $request, Employee $employee, EmployeeService $service): RedirectResponse
    {
        $service->setStatus($request->user(), $employee, EmployeeStatus::Inactive);

        return redirect()->route('employees.index')->with('status', $employee->fullName().' ('.$employee->employee_number.') deactivated. Any active linked teacher profile was also deactivated. Records and audit logs are retained.');
    }

    public function photo(Employee $employee): StreamedResponse
    {
        Gate::authorize('view', $employee);
        abort_unless($employee->photo_path && Storage::disk('local')->exists($employee->photo_path), 404);

        return Storage::disk('local')->response($employee->photo_path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
