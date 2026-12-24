<x-app-layout title="Generate Marksheet" :full-width="true">
    <div class="marksheet-page-heading"><div><p class="marksheet-eyebrow">PUBLISHED RESULTS</p><h1>Generate Marksheet</h1><p>Select a report format and student scope to view published results.</p></div><a href="{{ route('results.index') }}" class="marksheet-back-link">Result Approval <x-icon name="chevron-right" /></a></div>
    <x-admin-feedback />
    @include('class-results.criteria-form')
    <section class="marksheet-empty-state"><span><x-icon name="assignment" /></span><div><h2>Your marksheet will appear here</h2><p>Choose a report type and class. For a consolidated marksheet, select two or more published examinations.</p></div></section>
</x-app-layout>
