@php($components = \App\Support\MarksConfiguration::componentsFor($subjects))
<x-data-table :records="$subjects" title="Subject results" :sticky-actions="false">
    <table class="w-full text-left">
        <thead><tr>
            <th>Subject</th>
            @foreach($components as $label)<th>{{ $label }}</th>@endforeach
            <th>Obtained / Maximum</th><th>Percentage</th><th>Grade</th><th>Result</th>
        </tr></thead>
        <tbody>
        @foreach($subjects as $subject)
            <tr>
                <td class="font-semibold">{{ $subject['subject_name'] }}</td>
                @foreach($components as $part => $label)
                    <td>
                        @if(!isset($subject[$part.'_max_marks']))
                            —
                        @elseif($subject['is_absent'])
                            Absent
                        @else
                            {{ $subject[$part.'_marks'] }} / {{ $subject[$part.'_max_marks'] }}
                        @endif
                    </td>
                @endforeach
                <td>{{ $subject['max_marks'] === null ? '—' : $subject['obtained_marks'].' / '.$subject['max_marks'] }}</td>
                <td>{{ $subject['percentage'] === null ? '—' : $subject['percentage'].'%' }}</td><td>{{ $subject['grade'] ?? '—' }}</td>
                <td><x-status-badge :value="$subject['result_status']" /></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</x-data-table>
