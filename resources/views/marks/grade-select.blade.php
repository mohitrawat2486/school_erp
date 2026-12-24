<select name="{{ $name }}" aria-label="{{ $gradedSubject->subject->name }} grade for {{ $enrollment->student->fullName() }}"
        @if(isset($ri)) data-mark-input data-grid-subject="{{ $gradedSubject->id }}" data-grid-index="{{ $ri }}" data-component="grade" @endif
        data-grade-input class="marks-grade-select">
    <option value="">Grade</option>
    @foreach($gradedSubject->grade_scale['rules'] as $rule)
        <option value="{{ $rule['grade'] }}" @selected($value === $rule['grade'])>{{ $rule['grade'] }}</option>
    @endforeach
</select>
