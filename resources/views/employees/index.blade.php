<x-app-layout title="Employees" :full-width="true">
@php($search = data_get($filters, 'tables.page.search', $filters['q'] ?? ''))
<div class="classes-workspace employee-directory-workspace">
    <header class="classes-page-header"><div><p class="student-form-eyebrow">Staff management</p><h1>Employees</h1><p>Manage your school's staff records and contact details in one place.</p></div><div class="class-directory-actions">
        <a href="{{ route('employees.export', $filters) }}" class="class-help-trigger" data-list-sync="employees-export"><x-icon name="download" /><span>Export</span></a>
        <button type="button" class="class-help-trigger" data-class-help-open aria-haspopup="dialog" aria-controls="employees-help-dialog" hidden><x-icon name="info" /><span>How it works</span></button>
        @can('create', \App\Models\Employee::class)<a href="{{ route('employees.create') }}" class="classes-add-button button-primary"><x-icon name="plus" /><span>Add employee</span></a>@endcan
    </div></header>
    <x-admin-feedback />
    <div class="classes-stats" data-list-sync="employees-stats" aria-label="Employee overview">
        <div class="classes-stat"><span class="classes-stat-icon is-blue"><x-icon name="employees" /></span><div><strong>{{ number_format($totals['employees']) }}</strong><span>Total employees</span></div></div>
        <div class="classes-stat"><span class="classes-stat-icon is-green"><x-icon name="check" /></span><div><strong>{{ number_format($totals['active']) }}</strong><span>Active employees</span></div></div>
        <div class="classes-stat"><span class="classes-stat-icon is-orange"><x-icon name="pause" /></span><div><strong>{{ number_format($totals['inactive']) }}</strong><span>Inactive employees</span></div></div>
        <div class="classes-stat"><span class="classes-stat-icon is-purple"><x-icon name="teacher" /></span><div><strong>{{ number_format($totals['teachers']) }}</strong><span>Teaching staff</span><small>Employees with the Teacher type</small></div></div>
    </div>
    <x-directory-help id="employees-help-dialog" title="Managing employees" description="A quick guide to finding and maintaining staff records." summary="How employee records work">
        <section><span class="class-help-icon"><x-icon name="employees" /></span><div><h3>Keep staff details together</h3><p>Use the <strong>add button</strong> to create an employee record. Enter a primary phone number and a 12-digit Aadhaar number when adding or editing an employee. You can also upload a photo.</p><p>Choose the <strong>eye icon</strong> to open employee details in a popup or, with the appropriate access, the <strong>pencil icon</strong> to update it.</p></div></section>
        <section><span class="class-help-icon"><x-icon name="search" /></span><div><h3>Find the right employee</h3><p>Search by name, employee number, email, phone, department, designation or type. Combine <strong>Employee type</strong> and <strong>Status</strong> to narrow the list, or choose <strong>Reset</strong> to clear the filters.</p><p>Overview cards count all employees in your school. Teaching staff counts employees with the Teacher type, including inactive records.</p></div></section>
        <section><span class="class-help-icon"><x-icon name="pause" /></span><div><h3>Keep employment history</h3><p>Manage active or inactive status from the employee profile. Deactivating a record preserves its details and history.</p></div></section>
        <p class="class-help-note"><x-icon name="download" /><span>Export downloads every employee matching your filters, across all pages. It includes the directory columns; Aadhaar numbers and private profile details are excluded.</span></p>
    </x-directory-help>
    <form data-list-filters method="GET" action="{{ route('employees.index') }}" class="classes-filters list-toolbar">
        <div class="classes-search"><label for="q">Search</label><div><x-icon name="search" /><input id="q" name="q" value="{{ $search }}" maxlength="100" placeholder="Name, number, email or department"></div></div>
        <div><label for="type">Employee type</label><select id="type" name="type"><option value="">All types</option>@foreach(\App\Enums\EmployeeType::cases() as $type)<option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>@endforeach</select></div>
        <div><label for="status">Status</label><select id="status" name="status"><option value="">All statuses</option>@foreach(\App\Enums\EmployeeStatus::cases() as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ ucfirst(strtolower($status->value)) }}</option>@endforeach</select></div>
        <div class="classes-filter-actions"><button type="submit" class="classes-add-button button-primary"><x-icon name="search" /><span>Filter</span></button><a href="{{ route('employees.index') }}" class="class-help-trigger">Reset</a></div>
    </form>
    <div class="classes-context"><span><x-icon name="info" />Overview cards count all employees. Filters apply to the list and export.</span></div>
    <div class="classes-directory">
        <x-data-table :records="$employees" title="Employee directory" icon="employees" data-external-search>
            <table class="classes-directory-table"><thead><tr><th>#</th><th>Employee number</th><th>Employee</th><th>Type</th><th>Department</th><th>Phone</th><th>Status</th><th>Actions</th></tr></thead><tbody>
            @forelse($employees as $employee)
                <tr><td class="classes-row-number">{{ $employees->firstItem() + $loop->index }}</td><td><span class="classes-reference">{{ $employee->employee_number }}</span></td><td class="classes-row-name">{{ $employee->fullName() }}</td><td><span class="directory-type">{{ $employee->employee_type->label() }}</span></td><td>{{ $employee->department ?: '—' }}</td><td>{{ $employee->phone ?: '—' }}</td><td><x-status-badge :value="$employee->status->value" :label="ucfirst(strtolower($employee->status->value))" /></td>
                    <td><div class="classes-row-actions"><x-action-link :href="route('employees.show', $employee, false)" :data-employee-preview-url="route('employees.preview', $employee, false)" aria-haspopup="dialog" aria-controls="employee-preview-dialog" label="View" :icon-only="true" icon="eye" :aria-label="'View '.$employee->fullName()" />@can('update', $employee)<x-action-link :href="route('employees.edit', $employee)" label="Edit" :icon-only="true" icon="pencil" :aria-label="'Edit '.$employee->fullName()" />
@if($employee->status === \App\Enums\EmployeeStatus::Active)
<x-employee-deactivate-action :employee="$employee" />
@endif
@endcan
</div></td></tr>
            @empty
                <tr><td colspan="8">No employees match your filters.</td></tr>
            @endforelse
            </tbody></table>
        </x-data-table>
    </div>
    @include('employees.partials.preview-dialog')
</div>
</x-app-layout>
