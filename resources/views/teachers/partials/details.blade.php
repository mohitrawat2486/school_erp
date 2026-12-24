<div class="employee-profile-details">
    <section class="employee-profile-card"><h3><x-icon name="teacher" />Professional information</h3><dl class="employee-profile-fields">
        <div class="employee-profile-wide"><dt>Qualifications</dt><dd class="employee-profile-address">{{ $profile->qualification ?: 'Not recorded' }}</dd></div>
        <div><dt>Specialization</dt><dd>{{ $profile->specialization ?: 'Not recorded' }}</dd></div><div><dt>Experience (years)</dt><dd>{{ $profile->experience ?? 'Not recorded' }}</dd></div>
    </dl></section>
    <section class="employee-profile-card"><h3><x-icon name="assignment" />Teaching availability</h3><dl class="employee-profile-fields">
        <div><dt>Teacher profile status</dt><dd><x-status-badge :value="$profile->status->value" :label="ucfirst(strtolower($profile->status->value))" /></dd></div>
        <div><dt>Employee status</dt><dd><x-status-badge :value="$profile->employee->status->value" :label="ucfirst(strtolower($profile->employee->status->value))" /></dd></div>
        <div class="employee-profile-wide"><dt>Available for teaching assignments</dt><dd>{{ $profile->isEligible() ? 'Yes' : 'No' }}</dd></div>
    </dl></section>
    @can('view', $profile->employee)
        <section class="employee-profile-card employee-profile-wide"><h3><x-icon name="employees" />Employee record</h3><p class="employee-profile-note">Personal, contact and employment information is managed in the linked employee record.</p><a href="{{ route('employees.show', $profile->employee, false) }}" class="employee-profile-related-link"><x-icon name="employees" /><span>View employee record</span><x-icon name="chevron-right" /></a></section>
    @endcan
</div>
