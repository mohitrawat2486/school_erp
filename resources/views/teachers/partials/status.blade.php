@can('update', $profile)
<div class="employee-profile-management">
    @if($profile->status === \App\Enums\TeacherProfileStatus::Active || $profile->employee->status === \App\Enums\EmployeeStatus::Active)
        @php($deactivating = $profile->status === \App\Enums\TeacherProfileStatus::Active)
        <details class="employee-profile-status"><summary><span><x-icon name="settings" />{{ $deactivating ? 'Deactivate teacher profile' : 'Activate teacher profile' }}</span><x-icon name="chevron-right" /></summary><div><p>{{ $deactivating ? 'Mark this profile inactive while retaining its qualifications and history.' : 'Mark this teacher profile active again.' }}</p>
            <form method="POST" action="{{ route($deactivating ? 'teachers.deactivate' : 'teachers.activate', $profile) }}">@csrf<x-context-fields :values="$workspace" /><button class="class-help-trigger">{{ $deactivating ? 'Confirm deactivation' : 'Confirm activation' }}</button></form>
        </div></details>
    @else
        <p class="employee-profile-card employee-profile-note">The employee record must be active before this teacher profile can be activated.</p>
    @endif
</div>
@endcan
