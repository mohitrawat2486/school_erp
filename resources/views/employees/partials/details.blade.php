<div class="employee-profile-details">
    @if(($showPhoto ?? true) && $employee->photo_path)<img src="{{ route('employees.photo', $employee) }}" alt="Photo of {{ $employee->fullName() }}" class="employee-profile-photo">@endif
    <section class="employee-profile-card"><h3><x-icon name="users" />Personal information</h3><dl class="employee-profile-fields">
        @foreach(['first_name' => 'First name', 'middle_name' => 'Middle name', 'last_name' => 'Last name'] as $field => $label)
            <div><dt>{{ $label }}</dt><dd>{{ $employee->$field ?: '—' }}</dd></div>
        @endforeach
        <div><dt>Gender</dt><dd>{{ \App\Models\Employee::GENDERS[$employee->gender] ?? 'Not specified' }}</dd></div>
        <div><dt>Date of birth</dt><dd>{{ $employee->date_of_birth?->format('d M Y') ?? '—' }}</dd></div>
        <div><dt>Aadhaar number</dt><dd>{{ $employee->aadhaar_number ? 'XXXX XXXX '.substr($employee->aadhaar_number, -4) : 'Not recorded' }}</dd></div>
    </dl></section>
    <section class="employee-profile-card"><h3><x-icon name="phone" />Contact details</h3><dl class="employee-profile-fields">
        <div class="employee-profile-wide"><dt>Email address</dt><dd>{{ $employee->email ?: '—' }}</dd></div>
        <div><dt>Phone</dt><dd>{{ $employee->phone ?: '—' }}</dd></div><div><dt>Alternate phone</dt><dd>{{ $employee->alternate_phone ?: '—' }}</dd></div>
        <div class="employee-profile-wide"><dt>Address</dt><dd class="employee-profile-address">{{ $employee->address ?: '—' }}</dd></div>
    </dl></section>
    <section class="employee-profile-card employee-profile-wide"><h3><x-icon name="employees" />Employment information</h3><dl class="employee-profile-fields employee-profile-employment">
        <div><dt>Employee number</dt><dd>{{ $employee->employee_number }}</dd></div><div><dt>Employee type</dt><dd>{{ $employee->employee_type->label() }}</dd></div>
        <div><dt>Joining date</dt><dd>{{ $employee->joining_date->format('d M Y') }}</dd></div>
        <div><dt>Designation</dt><dd>{{ $employee->designation ?: '—' }}</dd></div><div><dt>Department</dt><dd>{{ $employee->department ?: '—' }}</dd></div>
        <div><dt>Status</dt><dd><x-status-badge :value="$employee->status->value" :label="ucfirst(strtolower($employee->status->value))" /></dd></div>
    </dl></section>
</div>
