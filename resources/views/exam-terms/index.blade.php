<x-app-layout title="Exam Terms" :full-width="true">
<div class="classes-workspace exam-term-workspace" data-term-workspace>
    <header class="classes-page-header"><div><p class="student-form-eyebrow">Examinations</p><h1>Exam Terms</h1><p>Create terms, manage their status and start class exams from one place.</p></div><div class="class-directory-actions">
        <a href="{{ route('assessment-plans.index') }}" class="class-help-trigger"><x-icon name="books" /><span>Exam plans · Classes 1–12</span></a>
        <button type="button" class="class-help-trigger" data-class-help-open aria-haspopup="dialog" aria-controls="exam-terms-help" hidden><x-icon name="info" /><span>How it works</span></button>
        @can('create', \App\Models\ExamTerm::class)@if($defaultYear)<a href="{{ route('exam-terms.create', ['academic_year_id'=>$defaultYear->id]) }}" class="classes-add-button button-primary" data-term-open="create" data-list-sync="term-add" aria-haspopup="dialog" aria-controls="term-editor-dialog"><x-icon name="plus" /><span>Add exam term</span></a>@endif
@endcan
    </div></header>
    <x-admin-feedback />
    <div class="classes-stats" data-list-sync="term-stats" aria-label="Exam term overview">
        <div class="classes-stat"><span class="classes-stat-icon is-blue"><x-icon name="calendar" /></span><div><strong>{{ number_format($totals['terms']) }}</strong><span>Total terms</span></div></div>
        <div class="classes-stat"><span class="classes-stat-icon is-green"><x-icon name="check" /></span><div><strong>{{ number_format($totals['active']) }}</strong><span>Active terms</span></div></div>
        <div class="classes-stat"><span class="classes-stat-icon is-orange"><x-icon name="pause" /></span><div><strong>{{ number_format($totals['inactive']) }}</strong><span>Inactive terms</span></div></div>
        <div class="classes-stat"><span class="classes-stat-icon is-purple"><x-icon name="assignment" /></span><div><strong>{{ number_format($totals['exams']) }}</strong><span>Class exams</span></div></div>
    </div>
    <x-directory-help id="exam-terms-help" title="Exam terms made simple" description="A term groups class exams within an academic year." summary="How exam terms work">
        <section><span class="class-help-icon"><x-icon name="calendar" /></span><div><h3>Create a term once</h3><p>Choose <strong>Add exam term</strong>, check the academic year and enter a name such as Half Yearly or Annual. The same term can be used for every class in that year.</p></div></section>
        <section><span class="class-help-icon"><x-icon name="assignment" /></span><div><h3>Go straight to class exams</h3><p><strong>View exams</strong> opens exams for that term. <strong>Add class exam</strong> already selects the year and term, so you can choose the class next.</p></div></section>
        <section><span class="class-help-icon"><x-icon name="shield" /></span><div><h3>Keep completed work safe</h3><p>You can rename a term while all its exams are drafts. Once exams have been released, the name is locked. Inactive terms keep their exams and history, but cannot be used for new exams. Close or return released exams to draft before deactivating a term.</p><p>Closed and archived academic years are read-only. Overview cards reflect the selected academic year; search and status filters apply to the list.</p></div></section>
    </x-directory-help>
    <form method="GET" action="{{ route('exam-terms.index') }}" class="classes-filters list-toolbar" data-list-filters>
        <div class="classes-search"><label for="term-search">Search</label><div><x-icon name="search" /><input id="term-search" name="q" maxlength="100" value="{{ data_get($filters, 'tables.page.search', $filters['q'] ?? '') }}" placeholder="Term name or academic year"></div></div>
        <div><label for="term-year-filter">Academic year</label><select id="term-year-filter" name="academic_year_id"><option value="">All academic years</option>@foreach($years as $year)<option value="{{ $year->id }}" @selected((string)($filters['academic_year_id'] ?? '') === (string)$year->id)>{{ $year->name }}{{ \App\Support\ExamSetup::writable($year) ? '' : ' · Read-only' }}</option>@endforeach</select></div>
        <div><label for="term-status-filter">Status</label><select id="term-status-filter" name="status"><option value="">All statuses</option>@foreach(\App\Enums\ExamTermStatus::cases() as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ ucfirst(strtolower($status->value)) }}</option>@endforeach</select></div>
        <div class="classes-filter-actions"><button class="classes-add-button button-primary"><x-icon name="search" /><span>Filter</span></button><a href="{{ route('exam-terms.index') }}" class="class-help-trigger">Reset</a></div>
    </form>
    <div class="classes-context" data-list-sync="term-context"><span><x-icon name="calendar" />{{ $selectedYear ? $selectedYear->name : 'All academic years' }} · Overview counts follow the academic year. @if($selectedYear && !\App\Support\ExamSetup::writable($selectedYear))This year is read-only.@endif</span></div>
    @can('create', \App\Models\ExamTerm::class)@if($writableYears->isEmpty())<p class="term-notice">No draft or active academic year is available. @can('academic_year.view')<a href="{{ route('academic-years.index') }}">Set up an academic year</a> before creating a term.@else Ask your school administrator to set up an academic year.@endcan</p>@endif
@endcan
    <div class="classes-directory"><x-data-table :records="$terms" title="Academic-year exam terms" icon="calendar" data-external-search><table class="classes-directory-table"><thead><tr><th>#</th><th>Term</th><th>Academic year</th><th>Class exams</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($terms as $term)
            @php($termData = \App\Support\ExamTermWorkspace::formData($term))
            <tr><td class="classes-row-number">{{ $terms->firstItem() + $loop->index }}</td><td><a href="{{ route('exam-terms.show', $term) }}" class="term-name-link">{{ $term->name }}</a>@if($term->has_released_exams)<span class="term-row-note">Name locked · exams released</span>@endif</td><td>{{ $term->academicYear->name }}@if(!\App\Support\ExamSetup::writable($term->academicYear))<span class="term-row-note">Read-only year</span>@endif</td><td><span class="assignment-count {{ $term->exams_count ? '' : 'is-empty' }}">{{ $term->exams_count ? $term->exams_count.' exams' : 'No exams yet' }}</span></td><td><x-status-badge :value="$term->status->value" :label="ucfirst(strtolower($term->status->value))" /></td>
            <td><div class="classes-row-actions term-row-actions"><x-action-link :href="route('exams.index', ['academic_year_id'=>$term->academic_year_id, 'exam_term_id'=>$term->id])" label="View exams" icon="assignment" :aria-label="'View exams for '.$term->name" />
                @can('create', \App\Models\Exam::class)@if(\App\Support\ExamSetup::writable($term->academicYear) && $term->status->value === 'ACTIVE')<x-action-link :href="route('exams.create', ['academic_year_id'=>$term->academic_year_id, 'exam_term_id'=>$term->id])" label="Add class exam" icon="plus" :aria-label="'Add class exam to '.$term->name" />@endif
@endcan
                @can('update', $term)
                    @unless($term->has_released_exams)<x-action-link :href="route('exam-terms.edit', $term)" label="Rename term" icon="pencil" :icon-only="true" :aria-label="'Rename '.$term->name" data-term-open="edit" :data-term="json_encode($termData)" aria-haspopup="dialog" aria-controls="term-editor-dialog" />@endunless
                    @if($term->status->value === 'INACTIVE' || !$term->has_open_exams)<x-action-link :href="route('exam-terms.show', $term).'#term-status'" :label="$term->status->value === 'ACTIVE' ? 'Deactivate term' : 'Activate term'" :icon="$term->status->value === 'ACTIVE' ? 'pause' : 'check'" :icon-only="true" :aria-label="($term->status->value === 'ACTIVE' ? 'Deactivate ' : 'Activate ').$term->name" data-term-open="status" :data-term="json_encode($termData)" aria-haspopup="dialog" aria-controls="term-status-dialog" />@else<span class="term-action-locked" tabindex="0" title="Close or return released exams to draft before deactivating this term." aria-label="Term status locked while released exams remain open"><x-icon name="info" /></span>@endif
                @endcan
            </div></td></tr>
        @empty<tr><td colspan="6">No exam terms match your filters.</td></tr>@endforelse
    </tbody></table></x-data-table></div>
    @include('exam-terms.partials.dialogs')
</div>
</x-app-layout>
