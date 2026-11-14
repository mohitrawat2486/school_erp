<div data-teacher-preview-content>
    <div class="employee-preview-identity"><x-teacher-avatar :profile="$profile" :large="true" class="employee-preview-avatar" /><div class="employee-preview-name"><p class="employee-preview-eyebrow">Teacher profile</p><h3>{{ $profile->employee->fullName() }}</h3><p>{{ $profile->employee->employee_number }} · {{ $profile->employee->employee_type->label() }}</p></div><x-status-badge :value="$profile->status->value" :label="ucfirst(strtolower($profile->status->value))" :muted="!$profile->isEligible()" /></div>
    @include('teachers.partials.details')
    @include('teachers.partials.status')
    <div data-teacher-preview-actions>
        @can('teacher_assignment.view')<a href="{{ route('assignments.index', ['teacher_id'=>$profile->id, ...($year ? ['academic_year_id'=>$year->id, 'status'=>'ACTIVE'] : []), ...$workspace]) }}" class="class-help-trigger" aria-label="View teacher assignments"><x-icon name="assignment" /><span>Assignments</span></a>@endcan
        @can('update', $profile)<a href="{{ route('teachers.edit', ['teacher_profile'=>$profile->id, ...$workspace]) }}" class="classes-add-button button-primary"><x-icon name="pencil" /><span>Edit teacher profile</span></a>@endcan
    </div>
</div>
