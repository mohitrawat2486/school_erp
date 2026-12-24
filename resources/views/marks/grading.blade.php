@if($configurable->isNotEmpty())
    <details class="marks-grading">
        <summary>Subject grading <span>Choose marks or grades</span></summary>
        <p>Choose a subject and method before entering scores. This applies to all sections of this assessment. Grade-only subjects appear on report cards and are excluded from totals, pass/fail and rank. Keep at least one numeric subject for overall results.</p>
        <form method="POST" action="{{ route('marks.workspace.grading') }}" data-subject-grading>
            @csrf
            <input type="hidden" name="section_id" value="{{ $section->id }}">
            <label>Subject
                <select name="exam_subject_id" required>
                    <option value="">Choose subject</option>
                    @foreach($configurable as $option)
                        <option value="{{ $option->id }}">{{ $option->subject->name }} · {{ $option->grade_scale['name'] ?? 'Marks' }}</option>
                    @endforeach
                </select>
            </label>
            <label>Entry method
                <select name="grading_scheme_id">
                    <option value="">Numeric marks</option>
                    @foreach($schemes as $scheme)
                        <option value="{{ $scheme->id }}">Grade only · {{ $scheme->name }} ({{ $scheme->rules->pluck('grade')->join(', ') }})</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="marks-draft-button">Apply method</button>
        </form>
        @if($schemes->isEmpty())<p>Activate a grading scheme to enable grade entry.</p>@endif
    </details>
@endif
