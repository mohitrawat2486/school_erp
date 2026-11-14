<div class="employee-profile-management">
    @can('teacher.view')
        <section class="employee-profile-card"><div class="employee-profile-section-heading"><h3><x-icon name="teacher" />Teacher profile</h3>@if($employee->teacherProfile)<x-status-badge :value="$employee->teacherProfile->status->value" :label="ucfirst(strtolower($employee->teacherProfile->status->value))" />@endif</div>
            @if($employee->teacherProfile)
                <dl class="employee-profile-fields employee-profile-teacher">
                    <div><dt>Qualification</dt><dd>{{ $employee->teacherProfile->qualification ?: '—' }}</dd></div>
                    <div><dt>Specialization</dt><dd>{{ $employee->teacherProfile->specialization ?: '—' }}</dd></div>
                    <div><dt>Experience</dt><dd>{{ $employee->teacherProfile->experience !== null ? rtrim(rtrim((string)$employee->teacherProfile->experience, '0'), '.').((float)$employee->teacherProfile->experience === 1.0 ? ' year' : ' years') : '—' }}</dd></div>
                </dl>
                <a href="{{ route('teachers.show', $employee->teacherProfile) }}" class="employee-profile-related-link"><x-icon name="teacher" /><span>View teacher profile</span><x-icon name="chevron-right" /></a>
            @else
                <p class="employee-profile-note">No teacher profile is linked to this employee.</p>
                @can('create', \App\Models\TeacherProfile::class)
                    @if($employee->status === \App\Enums\EmployeeStatus::Active)<a href="{{ route('teachers.create', ['employee_id' => $employee->id]) }}" class="employee-profile-related-link"><x-icon name="plus" /><span>Create teacher profile</span><x-icon name="chevron-right" /></a>
                    @else<p class="employee-profile-note">Activate this employee before creating a teacher profile.</p>@endif
                @endcan
            @endif
        </section>
    @endcan
    @can('update', $employee)
        <details class="employee-profile-status"><summary><span><x-icon name="settings" />{{ $employee->status === \App\Enums\EmployeeStatus::Active ? 'Deactivate employee' : 'Activate employee' }}</span><x-icon name="chevron-right" /></summary>
            <div><p>{{ $employee->status === \App\Enums\EmployeeStatus::Active ? 'Mark this employee inactive and deactivate any linked teacher profile. Records will be retained.' : 'Mark this employee active again. Reactivate their teacher profile separately if needed.' }}</p>
                <form method="POST" action="{{ route($employee->status === \App\Enums\EmployeeStatus::Active ? 'employees.deactivate' : 'employees.activate', $employee) }}">@csrf<button class="class-help-trigger">{{ $employee->status === \App\Enums\EmployeeStatus::Active ? 'Confirm deactivation' : 'Confirm activation' }}</button></form>
            </div>
        </details>
    @endcan
</div>
