@props(['student', 'placement' => null])
@php($dialogId = 'deactivate-student-'.$student->id)
<button type="button" class="table-action action-link action-link--icon-only cursor-pointer" title="Deactivate {{ $student->fullName() }}" aria-label="Deactivate {{ $student->fullName() }}" aria-haspopup="dialog" aria-controls="{{ $dialogId }}" data-student-deactivate-open="{{ $dialogId }}">
    <x-icon name="trash" /><span class="sr-only">Deactivate student</span>
</button>
<dialog id="{{ $dialogId }}" class="student-workflow-dialog" data-student-deactivate-dialog aria-labelledby="{{ $dialogId }}-heading" aria-describedby="{{ $dialogId }}-description">
    <div class="student-modal-header">
        <div><h2 id="{{ $dialogId }}-heading">Deactivate {{ $student->fullName() }}?</h2><p id="{{ $dialogId }}-description">Review the student details before confirming deactivation.</p></div>
        <button type="button" class="icon-button" data-student-deactivate-close aria-label="Cancel deactivation"><x-icon name="close" /></button>
    </div>
    <div class="student-modal-content whitespace-normal text-left text-sm">
        <p class="mt-2">Admission number: {{ $student->admission_number }}</p>
        @if($placement)
            <p class="mt-2">Class: {{ $placement->schoolClass->name }} · Section: {{ $placement->section?->name ?? '—' }}</p>
        @endif
        <p class="mt-2">The student will be marked inactive. Their admission record, guardians, enrollment history, marks, results and audit logs will be retained.</p>
        <p class="mt-2">This does not record a withdrawal or transfer, or change existing enrollment statuses. You can reactivate the student from their profile. This change is recorded in the audit log.</p>
    </div>
    <form method="POST" action="{{ route('students.deactivate', $student) }}" class="student-modal-footer">
        @csrf
        <button type="button" class="class-help-trigger" data-student-deactivate-close autofocus>Cancel</button>
        <button type="submit" class="button-primary">Confirm deactivation</button>
    </form>
</dialog>
