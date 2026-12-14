<x-app-layout title="Generate Marksheet" :full-width="true">
    <div class="marksheet-page-heading"><div><p class="marksheet-eyebrow">PUBLISHED RESULTS</p><h1>Generate Marksheet</h1><p>{{ $context->academic_year_name }} · {{ $context->exam_name }} · {{ $context->class_name }}@if($sectionName) · {{ $sectionName }}@else · All sections @endif</p></div><a href="{{ route('results.index') }}" class="marksheet-back-link">Result Approval <x-icon name="chevron-right" /></a></div>
    <x-admin-feedback />
    @include('class-results.criteria-form')
    <section class="marksheet-results">
        <header class="marksheet-results-heading"><div><span class="marksheet-eyebrow">GENERATED FROM PUBLISHED SNAPSHOTS</span><h2>{{ ($filters['report_type']??'individual')==='class_marksheet'?'Class marksheet':'Individual report cards' }}</h2><p>{{ $results->total() }} students · {{ $sectionName?:'All sections' }} · {{ $filters['result_status']??'All results' }}</p></div><div class="marksheet-results-count"><strong>{{ $results->count() }}</strong><span>on this page</span></div></header>
        <form method="POST" action="{{ route('class-results.print') }}" target="_blank" rel="noopener" class="marksheet-table-form">@csrf @foreach($filters as $f=>$value)@if($value!==null)<input type="hidden" name="{{ $f }}" value="{{ $value }}">@endif @endforeach
        @can('result.print')
            <div class="marksheet-output-actions">
                @if(($filters['report_type']??'individual')==='class_marksheet')
                    <a data-result-export href="{{ route('class-results.export',$filters) }}" class="marksheet-secondary-action">Export Excel</a>
                    <button formaction="{{ route('class-results.print') }}" formtarget="_blank" name="scope" value="class" class="marksheet-primary-action">Print Entire Class</button><button formaction="{{ route('class-results.print') }}" formtarget="_blank" name="scope" value="filtered" class="marksheet-secondary-action">Print filtered results</button>
                @else
                    <a href="{{ route('report-pdfs.index') }}" class="marksheet-secondary-action">PDF downloads</a>
                    <button formaction="{{ route('report-pdfs.store') }}" formtarget="_self" name="scope" value="selected" class="marksheet-secondary-action">PDF selected</button><button formaction="{{ route('report-pdfs.store') }}" formtarget="_self" name="scope" value="filtered" class="marksheet-primary-action">Generate PDFs for filtered students</button>
                @endif
            </div>
        @endcan
            <x-data-table :records="$results" title="Published student results" data-result-list :sticky-actions="true"><table class="w-full text-left"><thead><tr>@can('result.print')<th><input type="checkbox" data-result-select-all aria-label="Select all students on this page"></th>@endcan<th>Roll / Section</th><th>Student</th><th>Total / Maximum</th><th>Percentage</th><th>Grade</th><th>Result</th><th>Rank</th><th>Report</th></tr></thead><tbody>@forelse($results as $result)<tr>@can('result.print')<td><input type="checkbox" name="ids[]" value="{{ $result->id }}" aria-label="Select {{ $result->student_name }}"></td>@endcan<td>{{ $result->roll_number }} · {{ $result->section_name }}</td><td class="font-semibold">{{ $result->student_name }}</td><td>{{ $result->obtained_marks }} / {{ $result->total_max_marks }}</td><td>{{ $result->percentage }}%</td><td>{{ $result->grade }}</td><td><x-status-badge :value="$result->result_status" /></td><td>{{ $result->rank??'—' }}</td><td><div class="flex flex-wrap gap-2"><x-action-link :href="route('results.snapshot',$result)" label="Details" icon="eye" />@can('result.print')<x-action-link :href="route('report-cards.show',$result)" label="Print" icon="printer" target="_blank" rel="noopener" />@endcan</div></td></tr>@empty<tr><td colspan="9">No published results match these criteria.</td></tr>@endforelse</tbody></table></x-data-table>
            @can('result.print')<div class="marksheet-table-footer"><span>Select students on this page for individual printing. Class-wide ranks remain as published.</span><button name="scope" value="selected" class="marksheet-secondary-action">Print selected</button><button name="scope" value="filtered" class="marksheet-primary-action">Print filtered results</button></div>@endcan
        </form>
    </section>
</x-app-layout>
