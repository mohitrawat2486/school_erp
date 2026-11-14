<x-app-layout title="Exam Plans" :full-width="true">
<div class="classes-workspace assessment-workspace">
    <header class="classes-page-header"><div><p class="student-form-eyebrow">Examinations · Classes 1–12</p><h1>Exam Plans</h1><p>Set up assessment rounds and subject marks once for each class and academic year.</p></div><div class="class-directory-actions">@can('create', \App\Models\AssessmentPlan::class)<a href="{{ route('assessment-plans.create') }}" class="classes-add-button button-primary"><x-icon name="plus" /><span>Create assessment plan</span></a>@endcan</div></header>
    <x-admin-feedback />
    <form action="{{ route('assessment-plans.index') }}" method="GET" class="classes-filters list-toolbar" data-list-filters>
        <div class="classes-search"><label for="q">Search plans</label><div><x-icon name="search" /><input name="q" id="q" maxlength="100" placeholder="Class or academic year" value="{{ data_get($filters, 'tables.page.search', $filters['q'] ?? '') }}"></div></div>
        <div><label for="academic_year_id">Academic year</label><select name="academic_year_id" id="academic_year_id"><option value="">All academic years</option>@foreach($years as $year)<option value="{{ $year->id }}" @selected((string)($filters['academic_year_id'] ?? '') === (string)$year->id)>{{ $year->name }}</option>@endforeach</select></div>
        <div class="classes-filter-actions"><button class="classes-add-button button-primary"><x-icon name="search" /><span>Filter</span></button><a href="{{ route('assessment-plans.index') }}" class="class-help-trigger">Reset</a></div>
    </form>
    <p class="assessment-note">Review draft plans before creating exams. Classes 9–12 plans can create or link their four exams; Classes 1–8 remain in draft setup.</p>
    <div class="classes-directory"><x-data-table :records="$plans" title="Class assessment plans" icon="books" data-external-search><table class="classes-directory-table"><thead><tr><th>Class</th><th>Class level</th><th>Academic year</th><th>Subjects</th><th>Status / version</th><th>Actions</th></tr></thead><tbody>
        @forelse($plans as $plan)<tr><td class="classes-row-name">{{ $plan->schoolClass->name }}</td><td>{{ $plan->grade_level }}</td><td>{{ $plan->academicYear->name }}</td><td>{{ $plan->subjects_count }}</td><td><x-status-badge :value="$plan->status" :label="($plan->status === 'GENERATED' ? 'Exams ready' : 'Draft').' · v'.$plan->version" /></td><td><div class="classes-row-actions"><x-action-link :href="route('assessment-plans.show', $plan)" label="Review plan" icon="eye" />@can('update', $plan)<x-action-link :href="route('assessment-plans.edit', $plan)" label="Edit draft" icon="pencil" />@endcan</div></td></tr>
        @empty<tr><td colspan="6">No assessment plans yet. Choose a class and academic year to start its draft.</td></tr>@endforelse
    </tbody></table></x-data-table></div>
</div>
</x-app-layout>
