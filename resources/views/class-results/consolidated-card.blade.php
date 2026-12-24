@php($student = $card['student'])
@php($overall = $card['overall'])
<div class="combined-card">
    <div class="combined-heading">
        <div>
            <h3>{{ $student['student_name'] }}</h3>
            <p>{{ $context->class_name }} · {{ $student['section_name'] }} · Roll {{ $student['roll_number'] }}</p>
        </div>
        @if($screen ?? false)
            @can('result.print')
                @php($single = ['student_id' => $student['student_id']] + $filters)
                <div class="marksheet-output-actions">
                    <a class="marksheet-secondary-action" href="{{ route('class-results.print', $single) }}" target="_blank" rel="noopener">Print student</a>
                    <a class="marksheet-secondary-action" href="{{ route('class-results.export', $single) }}">Student PDF</a>
                </div>
            @endcan
        @endif
    </div>
    @if($exams->count() > 4)
        <p>Combined scores cover all {{ $exams->count() }} examinations across the tables below.</p>
    @endif
    @foreach($exams->chunk(4) as $columns)
        <div class="combined-scroll" tabindex="0" role="region" aria-label="Subject marks for {{ $student['student_name'] }}">
            <table class="combined-table">
                <thead><tr>
                    <th scope="col">Subject</th>
                    @foreach($columns as $exam)<th scope="col">{{ $exam->exam_name }}</th>@endforeach
                    <th scope="col">Combined</th><th scope="col">Grade</th><th scope="col">Result</th>
                </tr></thead>
                <tbody>
                @foreach($card['subjects'] as $subject)
                    @php($summary = $subject['summary'])
                    <tr>
                        <th scope="row">{{ $subject['name'] }}</th>
                        @foreach($columns as $exam)
                            @php($score = $subject['scores'][$exam->exam_id])
                            <td>
                                @if(!$score) Missing
                                @elseif($score['is_absent']) Absent
                                @elseif($score['max_marks'] === null) {{ $score['grade'] }}
                                @else
                                    {{ $score['obtained_marks'] }} / {{ $score['max_marks'] }}
                                    <small>{{ $score['grade'] }} · {{ $score['result_status'] }}</small>
                                @endif
                            </td>
                        @endforeach
                        <td class="combined-score">@if($summary){{ $summary['marks'] }} / {{ $summary['max'] }}<small>{{ $summary['percentage'] }}%</small>@else — @endif</td>
                        <td>{{ $summary['grade'] ?? '—' }}</td>
                        <td>{{ $subject['grade_only'] ? 'Grade only' : ($summary['status'] ?? 'Incomplete') }}</td>
                    </tr>
                @endforeach
                <tr class="combined-total">
                    <th scope="row">Total</th>
                    @foreach($columns as $exam)
                        @php($total = $card['totals'][$exam->exam_id])
                        <td>@if($total)
                            {{ $total['obtained_marks'] }} / {{ $total['total_max_marks'] }}
                            <small>{{ $total['percentage'] }}% · {{ $total['grade'] }} · {{ $total['result_status'] }}</small>
                        @else Missing @endif</td>
                    @endforeach
                    <td>@if($overall){{ $overall['marks'] }} / {{ $overall['max'] }}<small>{{ $overall['percentage'] }}%</small>@else — @endif</td>
                    <td>{{ $overall['grade'] ?? '—' }}</td>
                    <td>{{ $overall['status'] ?? 'Incomplete' }}</td>
                </tr>
                </tbody>
            </table>
        </div>
    @endforeach
</div>
