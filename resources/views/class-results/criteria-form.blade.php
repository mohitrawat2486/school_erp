@php
    $type = $filters['report_type'] ?? 'individual';
    $combined = $type === 'consolidated';
    $groupKey = ($filters['academic_year_id'] ?? '').'-'.($filters['class_id'] ?? '');
    $chosen = $filters['exam_ids'] ?? [];
@endphp
<form method="GET" action="{{ route('class-results.index') }}" class="marksheet-criteria" data-marksheet-criteria>
    <div class="marksheet-criteria-title"><div><span class="marksheet-eyebrow">PUBLISHED RESULTS</span><h2>Select Criteria</h2></div><p>Choose a report, class, and student scope.</p></div>
    <div class="marksheet-criteria-fields">
        <label class="marksheet-field"><span>Report Card Type</span>
            <select name="report_type" data-report-type>
                <option value="individual" @selected($type==='individual')>Individual report cards</option>
                <option value="class_marksheet" @selected($type==='class_marksheet')>Class marksheet</option>
                <option value="consolidated" @selected($combined)>Consolidated marksheet</option>
            </select>
        </label>
        <label class="marksheet-field marksheet-class-field"><span>Class</span>
            <select name="context_key" required data-class-context>
                <option value="">Select class</option>
                @foreach($classOptions as $option)
                    @php($key=$option->academic_year_id.'-'.$option->exam_id.'-'.$option->class_id)
                    <option value="{{ $key }}" data-academic-year="{{ $option->academic_year_id }}" data-exam="{{ $option->exam_id }}" data-class="{{ $option->class_id }}" @selected($selectedContextKey===$key)>{{ $option->class_name }} · {{ $option->academic_year_name }} · {{ $option->exam_name }}</option>
                @endforeach
                @foreach($classOptions->unique(fn($item)=>$item->academic_year_id.'-'.$item->class_id) as $option)
                    @php($key=$option->academic_year_id.'-'.$option->class_id)
                    <option value="{{ $key }}" data-group data-academic-year="{{ $option->academic_year_id }}" data-class="{{ $option->class_id }}" @selected($combined && $groupKey===$key) @disabled(!$combined) @if(!$combined) hidden @endif>{{ $option->class_name }} · {{ $option->academic_year_name }}</option>
                @endforeach
            </select>
        </label>
        <label class="marksheet-field"><span>Section</span>
            <select name="section_id" data-section-context @disabled(!$selectedContextKey && !$combined)>
                <option value="">All sections</option>
                @foreach($allSectionOptions as $option)
                    @php($key=$option->academic_year_id.'-'.$option->exam_id.'-'.$option->class_id)
                    <option value="{{ $option->section_id }}" data-context-key="{{ $key }}" data-group-key="{{ $option->academic_year_id }}-{{ $option->class_id }}" data-exam="{{ $option->exam_id }}" @selected(($selectedContextKey===$key || ($combined && $groupKey===$option->academic_year_id.'-'.$option->class_id)) && (string)($filters['section_id']??'')===(string)$option->section_id)>{{ $option->section_name }}</option>
                @endforeach
            </select>
        </label>
        <label class="marksheet-field"><span>Show</span>
            <select name="result_status">
                <option value="">All published students</option>
                <option value="PASS" @selected(($filters['result_status']??'')==='PASS')>Passed students</option>
                <option value="FAIL" @selected(($filters['result_status']??'')==='FAIL')>Failed students</option>
            </select>
        </label>
        <input type="hidden" name="academic_year_id" value="{{ $filters['academic_year_id']??'' }}" data-year-id>
        <input type="hidden" name="exam_id" value="{{ $filters['exam_id']??'' }}" data-exam-id>
        <input type="hidden" name="class_id" value="{{ $filters['class_id']??'' }}" data-class-id>
        <fieldset class="marksheet-exams" data-exams @if(!$combined) hidden disabled @endif>
            <legend>Examinations</legend>
            <div class="marksheet-exam-options">
                <label><input type="checkbox" data-all-exams> Select all</label>
                @foreach($classOptions as $option)
                    <label data-group-key="{{ $option->academic_year_id }}-{{ $option->class_id }}">
                        <input type="checkbox" name="exam_ids[]" value="{{ $option->exam_id }}" @checked(in_array($option->exam_id, $chosen))>
                        {{ $option->exam_name }}
                    </label>
                @endforeach
            </div>
            <p role="status" data-exam-count>Choose a class to see published examinations.</p>
        </fieldset>
        <button class="marksheet-search" type="submit" @disabled(!$selectedContextKey && !$combined)><span>{{ $combined ? 'Generate' : 'Search' }}</span> <x-icon name="search" /></button>
    </div>
</form>
