<div class="combined-method">
    @if($rounds->isNotEmpty())
        <strong>Weighted assessment · </strong>
        @foreach($rounds as $examId => $round){{ $exams[$examId]->exam_name }} ({{ $round->weight }}){{ $loop->last ? '.' : ', ' }} @endforeach
        Each exam score is scaled by its share of the selected weights. The combined theory score uses the subject’s final theory maximum.
        @if($rounds->contains('code', 'session_ending'))Final practical marks are added once.@endif
        @if($rounds->count() === 4)Configured overall subject pass marks apply where available. Otherwise each exam must be passed.@else Each selected exam must be passed.@endif
    @else
        <strong>Published totals · </strong>These exams have no shared assessment plan. Marks and maxima are added across the selected exams. Each exam must be passed.
    @endif
    All subjects must pass. Absence counts as a failed assessment. Missing marks leave the result incomplete.
    @if($gradesAvailable)
        Combined grades use {{ $context->grading_scheme_name }} from {{ $context->exam_name }}.
    @else
        The original grading scale for {{ $context->exam_name }} is unavailable. Only published grades are shown.
    @endif
</div>
