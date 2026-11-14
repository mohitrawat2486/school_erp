<x-app-layout title="Review exam setup" :full-width="true">
<div class="assessment-workspace classes-workspace">
    <header class="classes-page-header"><div><p class="student-form-eyebrow">Classes 9–12 · Review setup</p><h1>Ready to create class exams?</h1><p>{{ $plan->schoolClass->name }} · {{ $plan->academicYear->name }} · Plan version {{ $plan->version }}</p></div><a href="{{ route('assessment-plans.setup', $plan) }}" class="class-help-trigger"><x-icon name="chevron-left" /><span>Back to setup</span></a></header>
    <x-admin-feedback />
    <div class="classes-stats" aria-label="Setup preview">
        <div class="classes-stat"><span class="classes-stat-icon is-blue"><x-icon name="calendar" /></span><div><strong>{{ $preview['summary']['new_terms'] }}</strong><span>New terms · {{ $preview['summary']['linked_terms'] }} linked</span></div></div>
        <div class="classes-stat"><span class="classes-stat-icon is-purple"><x-icon name="assignment" /></span><div><strong>{{ $preview['summary']['new_exams'] }}</strong><span>New draft exams · {{ $preview['summary']['linked_exams'] }} linked</span></div></div>
        <div class="classes-stat"><span class="classes-stat-icon is-green"><x-icon name="book" /></span><div><strong>{{ $preview['summary']['new_subjects'] }}</strong><span>New exam subject settings</span></div></div>
        <div class="classes-stat"><span class="classes-stat-icon is-orange"><x-icon name="books" /></span><div><strong>{{ $plan->subjects->count() }}</strong><span>Subjects per exam</span></div></div>
    </div>
    @if($preview['warnings'])<section class="employee-profile-card assessment-section"><h2>Check overlapping dates</h2><ul class="assessment-issue-list">@foreach($preview['warnings'] as $warning)<li>{{ $warning }}</li>@endforeach</ul></section>@endif
    @foreach($preview['rows'] as $row)<section class="employee-profile-card assessment-section"><div class="assessment-section-heading"><div><h2>{{ $row['name'] }}</h2><p>{{ $row['start_date'] }} – {{ $row['end_date'] }} · {{ $row['weight'] }}% theory weight</p></div><span>{{ $row['exam_id'] ? 'Link existing exam' : 'Create draft exam' }}</span></div><p class="assessment-note">Term: {{ $row['term_name'] }} ({{ $row['term_id'] ? 'existing' : 'new' }}) · Exam: {{ $row['exam_name'] }}</p><div class="assessment-matrix" role="region" tabindex="0" aria-label="{{ $row['name'] }} subject preview"><table><thead><tr><th>Subject</th><th>Theory maximum</th><th>Project / practical</th><th>Exam pass mark</th></tr></thead><tbody>@foreach($row['subjects'] as $subject)<tr><th scope="row">{{ $subject['subject_name'] }}</th><td data-label="Theory maximum">{{ $subject['theory_max_marks'] }}</td><td data-label="Project / practical">{{ $subject['practical_max_marks'] ?? 'Unused' }}</td><td data-label="Exam pass mark">{{ $subject['passing_marks'] }}</td></tr>@endforeach</tbody></table></div></section>@endforeach
    <form method="POST" action="{{ route('assessment-plans.generate', $plan) }}" class="employee-profile-card assessment-section" data-assessment-setup-form>
        @csrf<input type="hidden" name="token" value="{{ $preview['token'] }}">
        <h2>Confirm this setup</h2><p class="assessment-note">This locks the plan's configuration and keeps the exams in draft. Open exams separately when ready for marks entry. Annual results, subject choices and publication are later phases. This preview expires in 30 minutes.</p>
        <label class="assessment-confirm"><input type="checkbox" name="confirm" value="1" required><span>I have reviewed the dates, subject settings and exam pass marks for this class.</span></label>
        <div class="assessment-form-actions assessment-confirm-actions"><a href="{{ route('assessment-plans.show', $plan) }}" class="class-help-trigger">Cancel</a><button class="classes-add-button button-primary"><x-icon name="check" /><span>Create or link exams</span></button></div>
    </form>
</div>
</x-app-layout>
