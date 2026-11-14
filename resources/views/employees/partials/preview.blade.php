<div data-employee-preview-content>
    <div class="employee-preview-identity">
        @if($employee->photo_path)<img src="{{ route('employees.photo', $employee) }}" alt="Photo of {{ $employee->fullName() }}" class="employee-preview-avatar">@else<span class="employee-preview-avatar employee-preview-avatar-fallback"><x-icon name="users" /></span>@endif
        <div class="employee-preview-name"><p class="employee-preview-eyebrow">Employee profile</p><h3>{{ $employee->fullName() }}</h3><p>{{ $employee->employee_number }} · {{ $employee->employee_type->label() }}</p></div>
        <x-status-badge :value="$employee->status->value" :label="ucfirst(strtolower($employee->status->value))" />
    </div>
    @include('employees.partials.details', ['showPhoto' => false])
    @include('employees.partials.management')
    <div class="employee-preview-actions" data-employee-preview-actions>@can('update', $employee)<a href="{{ route('employees.edit', $employee) }}" class="classes-add-button button-primary"><x-icon name="pencil" /><span>Edit employee</span></a>@endcan</div>
</div>
