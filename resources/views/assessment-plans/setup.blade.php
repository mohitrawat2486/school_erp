<x-app-layout title="Set up class exams" :full-width="true">
<div class="assessment-workspace">
    <header class="classes-page-header"><div><p class="student-form-eyebrow">Classes 9–12 · Exam setup</p><h1>Set up exams for {{ $plan->schoolClass->name }}</h1><p>{{ $plan->academicYear->name }} · Plan version {{ $plan->version }} · All sections share this setup</p></div><div class="class-directory-actions">@if(!$issues)<button type="button" class="class-help-trigger" data-class-help-open hidden aria-haspopup="dialog" aria-controls="assessment-setup-help"><x-icon name="info" /><span>How setup works</span></button>@endif <a href="{{ route('assessment-plans.show', $plan) }}" class="class-help-trigger"><x-icon name="chevron-left" /><span>Back to plan</span></a></div></header>
    <x-admin-feedback />
    @if($issues)
        <section class="employee-profile-card assessment-section"><h2>Complete the plan first</h2><ul class="assessment-issue-list">@foreach($issues as $issue)<li>{{ $issue }}</li>@endforeach</ul><a href="{{ route('assessment-plans.edit', $plan) }}" class="classes-add-button button-primary"><x-icon name="pencil" /><span>Edit draft</span></a></section>
    @else
    <x-directory-help id="assessment-setup-help" title="Set up four class exams" description="Review the rounds, choose existing records if needed, then preview before creating anything." summary="How exam setup works">
        <section><span class="class-help-icon"><x-icon name="calendar" /></span><div><h3>Create or link</h3><p>Each round needs its own term and class exam. Keep “Create new” for a new setup. If the term already exists, select it. To link an existing exam, select its term and the matching draft exam. Existing exams must have the same dates, subjects, maxima and pass marks, with no student marks or results.</p></div></section>
        <section><span class="class-help-icon"><x-icon name="shield" /></span><div><h3>Review exam pass marks</h3><p>Enter the school's pass mark for each subject in each exam. These are marks out of that exam's maximum. Annual passing, rounding and subject choices are separate policies for later phases. Unit tests and Half Yearly use theory only; Session Ending keeps theory and project/practical separate.</p></div></section>
        <section><span class="class-help-icon"><x-icon name="check" /></span><div><h3>Confirm once</h3><p>The preview shows exactly what will be created or linked. Confirmation locks this plan and keeps all four exams in draft. Repeating the same confirmation creates no duplicates.</p></div></section>
    </x-directory-help>
    <form method="POST" action="{{ route('assessment-plans.setup-preview', $plan) }}" data-assessment-setup-form>
        @csrf<input type="hidden" name="version" value="{{ $plan->version }}">
        <section class="employee-profile-card assessment-section"><h2>1. Review each round</h2><p class="assessment-note">Choose an existing term explicitly if it is already in use. Exam settings and dates come from your saved plan.</p><div class="assessment-round-grid">
            @foreach($plan->rounds as $round)<fieldset class="assessment-round"><legend>{{ $round->name }}</legend><p>{{ $round->start_date->format('d M Y') }} – {{ $round->end_date->format('d M Y') }}</p><p>{{ $round->weight }}% of annual theory</p>
                <div class="student-field"><label for="term-{{ $round->code }}">Exam term</label><select id="term-{{ $round->code }}" name="mappings[{{ $round->code }}][term_id]"><option value="">Create new: {{ $round->name }}</option>@foreach($terms as $term)<option value="{{ $term->id }}" @selected(is_scalar(old('mappings.'.$round->code.'.term_id')) && (string)old('mappings.'.$round->code.'.term_id') === (string)$term->id)>Use {{ $term->name }}</option>@endforeach</select></div>
                <div class="student-field"><label for="exam-{{ $round->code }}">Class exam</label><select id="exam-{{ $round->code }}" name="mappings[{{ $round->code }}][exam_id]"><option value="">Create new draft exam</option>@foreach($exams as $exam)<option value="{{ $exam->id }}" @selected(is_scalar(old('mappings.'.$round->code.'.exam_id')) && (string)old('mappings.'.$round->code.'.exam_id') === (string)$exam->id)>{{ $exam->examTerm->name }} · {{ $exam->name }}</option>@endforeach</select></div>
            </fieldset>@endforeach
        </div></section>
        <section class="employee-profile-card assessment-section"><h2>2. Enter exam pass marks</h2><p class="assessment-note">Use the school's confirmed cutoffs. Enter 0 only when no minimum applies. Maxima are shown below each field; the annual overall pass mark is not copied into these exams.</p><div class="assessment-matrix" role="region" tabindex="0" aria-label="Exam pass marks"><table><thead><tr><th>Subject</th>@foreach($plan->rounds as $round)<th>{{ $round->name }}</th>@endforeach</tr></thead><tbody>
            @foreach($plan->subjects as $subject)<tr><th scope="row">{{ $subject->subject_name }}</th>@foreach($plan->rounds as $round)@php
                $theory = match($round->code) { 'ut1' => $subject->ut1_max_marks, 'half_yearly' => $subject->half_yearly_max_marks, 'ut2' => $subject->ut2_max_marks, 'session_ending' => $subject->session_theory_max_marks };
                $practical = $round->code === 'session_ending' ? $subject->session_practical_max_marks : '0.00';
                $maximum = \App\Support\ResultMath::decimal(\App\Support\ResultMath::units($theory) + \App\Support\ResultMath::units($practical));
                $oldMark = old('passing_marks.'.$subject->class_subject_id.'.'.$round->code);
            @endphp<td data-label="{{ $round->name }}"><input aria-label="{{ $subject->subject_name.' · '.$round->name.' pass mark' }}" name="passing_marks[{{ $subject->class_subject_id }}][{{ $round->code }}]" value="{{ is_scalar($oldMark) ? $oldMark : '' }}" type="number" min="0" max="{{ $maximum }}" step="0.01" required placeholder="Pass mark"><span class="assessment-exam-maximum">Out of {{ $maximum }}@if($round->code === 'session_ending') · Theory {{ $theory }} + project {{ $practical }}@endif</span></td>@endforeach</tr>@endforeach
        </tbody></table></div></section>
        <div class="assessment-form-actions"><a href="{{ route('assessment-plans.show', $plan) }}" class="class-help-trigger">Cancel</a><button class="classes-add-button button-primary"><x-icon name="eye" /><span>Preview setup</span></button></div>
    </form>
    @endif
</div>
</x-app-layout>
