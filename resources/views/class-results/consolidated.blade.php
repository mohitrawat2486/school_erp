<x-app-layout title="Generate Marksheet" :full-width="true">
    <div class="marksheet-page-heading">
        <div><p class="marksheet-eyebrow">PUBLISHED RESULTS</p><h1>Generate Marksheet</h1>
            <p>{{ $context->class_name }} · {{ $context->academic_year_name }}</p>
        </div>
        <a href="{{ route('results.index') }}" class="marksheet-back-link">Result Approval <x-icon name="chevron-right" /></a>
    </div>
    <x-admin-feedback />
    @include('class-results.criteria-form')
    <section class="marksheet-results">
        <header class="marksheet-results-heading">
            <div><h2>Consolidated marksheet</h2>
                <p>{{ $exams->count() }} examinations · {{ $cards->total() }} students · {{ $filters['result_status'] ?? 'All results' }}</p>
            </div>
            @can('result.print')
                @if($cards->total())
                    <div class="marksheet-output-actions">
                        <a class="marksheet-secondary-action" target="_blank" rel="noopener" href="{{ route('class-results.print', $filters) }}"><x-icon name="printer" /> Print marksheet</a>
                        <a class="marksheet-primary-action" href="{{ route('class-results.export', $filters) }}">Download PDF</a>
                    </div>
                @endif
            @endcan
        </header>
        @include('class-results.consolidated-method')
        @forelse($cards as $card)
            @include('class-results.consolidated-card', ['screen' => true])
        @empty
            <p class="marksheet-empty-state">No students match these criteria. Try all published students or another section.</p>
        @endforelse
        {{ $cards->links() }}
    </section>
</x-app-layout>
