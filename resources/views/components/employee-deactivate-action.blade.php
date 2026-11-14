@props(['employee'])
@php($dialogId = 'deactivate-employee-'.$employee->id)
<button type="button" class="table-action action-link action-link--icon-only cursor-pointer" title="Deactivate {{ $employee->fullName() }}" aria-label="Deactivate {{ $employee->fullName() }}" aria-haspopup="dialog" aria-controls="{{ $dialogId }}" data-deactivate-open="{{ $dialogId }}">
    <x-icon name="trash" /><span class="sr-only">Deactivate employee</span>
</button>
<dialog id="{{ $dialogId }}" class="student-workflow-dialog" aria-labelledby="{{ $dialogId }}-heading" aria-describedby="{{ $dialogId }}-description">
    <div class="student-modal-header">
        <div><h2 id="{{ $dialogId }}-heading">Deactivate {{ $employee->fullName() }}?</h2><p id="{{ $dialogId }}-description">Review the employee details before confirming deactivation.</p></div>
        <button type="button" class="icon-button" data-deactivate-close aria-label="Cancel deactivation"><x-icon name="close" /></button>
    </div>
    <div class="student-modal-content whitespace-normal text-left text-sm">
        <p>Employee number: {{ $employee->employee_number }}</p>
        <p class="mt-2">Type: {{ $employee->employee_type->label() }}</p>
        <p class="mt-2">Department: {{ $employee->department ?: '—' }}</p>
        <p class="mt-2">The employee will be marked inactive. Any active teacher profile linked to this employee will also be deactivated and become unavailable for new teaching assignments.</p>
        <p class="mt-2">Employee records, existing assignments and audit logs are retained. Status changes are recorded in the audit log.</p>
        <p class="mt-2">You can reactivate the employee from their profile. A linked teacher profile must be reactivated separately.</p>
    </div>
    <form method="POST" action="{{ route('employees.deactivate', $employee) }}" class="student-modal-footer">
        @csrf
        <button type="button" class="class-help-trigger" data-deactivate-close autofocus>Cancel</button>
        <button type="submit" class="button-primary">Confirm deactivation</button>
    </form>
</dialog>
