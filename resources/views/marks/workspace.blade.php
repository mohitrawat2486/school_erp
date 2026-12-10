<x-app-layout title="Marks Entry" :full-width="true">
<div class="marks-workspace">
    <header class="marks-workspace-heading"><div><p class="marks-workspace-eyebrow">TEACHER WORKSPACE</p><h1>Marks entry</h1><p>Enter, review and verify marks in one continuous workspace.</p></div><a href="{{ route('marks.index') }}" class="marks-history-link">Marks overview <x-icon name="chevron-right" /></a></header>
    <x-admin-feedback />
    <form method="GET" action="{{ route('marks.workspace') }}" class="marks-context-card" data-marks-context-form>
        <label><span><b>1</b> Academic year</span><select name="academic_year_id" data-context-select data-level="year"><option value="">Choose year</option>@foreach($years as $option)<option value="{{ $option->id }}" @selected($year?->id===$option->id)>{{ $option->name }}</option>@endforeach</select></label><span class="marks-context-chevron"><x-icon name="chevron-right" /></span>
        <label><span><b>2</b> Class</span><select name="class_id" data-context-select data-level="class" @disabled(!$year)><option value="">Choose class</option>@foreach($classes as $option)<option value="{{ $option->id }}" @selected($class?->id===$option->id)>{{ $option->name }}</option>@endforeach</select></label><span class="marks-context-chevron"><x-icon name="chevron-right" /></span>
        <label><span><b>3</b> Section</span><select name="section_id" data-context-select data-level="section" @disabled(!$class)><option value="">Choose section</option>@foreach($sections as $option)<option value="{{ $option->id }}" @selected($section?->id===$option->id)>{{ $option->name }}</option>@endforeach</select></label><span class="marks-context-chevron"><x-icon name="chevron-right" /></span>
        <label><span><b>4</b> Assessment</span><select name="exam_id" data-context-select data-level="assessment" @disabled(!$class)><option value="">Choose assessment</option>@foreach($assessments as $option)<option value="{{ $option->id }}" @selected($exam?->id===$option->id)>{{ $option->name }} · {{ $option->examTerm->name }}</option>@endforeach</select></label>
        @if($requestedSubjectId)<input type="hidden" name="exam_subject_id" value="{{ $requestedSubjectId }}">@endif<noscript><button class="marks-context-apply">Apply selection</button></noscript>
    </form>
    @if($exam && !$section)<div class="marks-workspace-prompt"><span><x-icon name="sections" /></span><div><strong>Choose a section to continue</strong><p>The roster and available subjects follow your teaching assignments.</p></div></div>@endif
    @if($section && !$exam)<div class="marks-workspace-prompt"><span><x-icon name="assignment" /></span><div><strong>Choose an assessment</strong><p>Assessments are loaded from this academic year and class.</p></div></div>@endif
    @if($section && $exam)
        <nav class="marks-subject-nav" aria-label="Subjects for {{ $class->name }} {{ $section->name }} · {{ $exam->name }}"><div class="marks-subject-nav-title"><span>SUBJECT</span><strong>{{ $subjects->count() }} available</strong></div><div class="marks-subject-tabs">@forelse($subjects as $option)<a href="{{ route('marks.workspace',['academic_year_id'=>$year->id,'class_id'=>$class->id,'section_id'=>$section->id,'exam_id'=>$exam->id,'exam_subject_id'=>$option->id,'mode'=>$mode]) }}" @class(['marks-subject-tab','is-active'=>$subject?->id===$option->id]) @if($subject?->id===$option->id) aria-current="page" @endif>{{ $option->subject->name }}<small>{{ ($subjectProgress[$option->id]??false) ? '✓ Submitted' : 'In progress' }}</small></a>@empty<span class="marks-subject-empty">No subjects assigned for this section.</span>@endforelse</div></nav>
    @endif
    @if($subject && $section && $exam)
        @php($maximum=(float)($subject->theory_max_marks??0)+(float)($subject->practical_max_marks??0))
        @php($hasEditableRows=$roster->contains(fn($enrollment)=>!$marks->has($enrollment->id)||($marks[$enrollment->id]->status->value==='DRAFT'&&auth()->user()->can('marks.update'))))
        @php($canSave=$canEdit && $hasEditableRows)
        @php($marksCanTransition=$year?->status?->value==='ACTIVE' && in_array($exam->status->value,['OPEN','MARKS_ENTRY'],true))
        @php($subjectIndex=$subjects->search(fn($option)=>(int)$option->id===(int)$subject->id))
        @php($nextSubject=$subjects->get(($subjectIndex===false?0:$subjectIndex)+1))
        <section class="marks-entry-panel" data-marks-review-mode="{{ $mode }}">
            <header class="marks-entry-panel-heading"><div><div class="marks-entry-context"><span>{{ $class->name }} · {{ $section->name }}</span><span>{{ $exam->name }}</span></div><h2>{{ $subject->subject->name }}</h2><p>{{ number_format($roster->count()) }} students <span>·</span> Maximum {{ number_format($maximum,2) }} marks</p></div><div class="marks-assessment-state"><x-status-badge :value="$exam->status->value" />@if(!$writable)<small>Read only</small>@endif</div></header>
            <nav class="marks-mode-tabs" aria-label="Marks workflow"><a href="{{ route('marks.workspace',['academic_year_id'=>$year->id,'class_id'=>$class->id,'section_id'=>$section->id,'exam_id'=>$exam->id,'exam_subject_id'=>$subject->id,'mode'=>'edit']) }}" @class(['is-active'=>$mode==='edit'])>Edit Marks</a><a href="{{ route('marks.workspace',['academic_year_id'=>$year->id,'class_id'=>$class->id,'section_id'=>$section->id,'exam_id'=>$exam->id,'exam_subject_id'=>$subject->id,'mode'=>'review']) }}" @class(['is-active'=>$mode==='review'])>Review &amp; Verify</a></nav>
            <section class="marks-summary" aria-label="Marks entry summary">
                <div><strong>{{ $summary['students'] }}</strong><span>Students</span></div><div><strong>{{ $summary['complete'] }}</strong><span>Complete</span></div><div><strong>{{ $summary['incomplete'] }}</strong><span>Incomplete</span></div><div><strong>{{ $summary['absent'] }}</strong><span>Absent</span></div><div><strong>{{ $summary['not_evaluated'] }}</strong><span>Not evaluated</span></div><a href="#marks-roster" data-problem-link><strong>{{ $summary['needs_review'] }}</strong><span>Needs review</span></a><div><strong data-error-count>{{ $summary['errors'] }}</strong><span>Errors</span></div>
            </section>
            @if(!$writable && $mode==='edit')<div class="marks-entry-readonly"><x-icon name="info" /><span>This assessment is not open for entry. Saved marks are available for review.</span></div>@endif
            @if($mode==='review')
                <div class="marks-review-toolbar"><strong>Reviewing {{ $roster->count() }} students</strong><div class="marks-review-filters" role="group" aria-label="Filter students by status">@foreach(['all'=>'All','problems'=>'Needs Review','incomplete'=>'Incomplete','absent'=>'Absent','not-evaluated'=>'Not Evaluated'] as $filter=>$label)<button type="button" data-mark-filter="{{ $filter }}">{{ $label }}</button>@endforeach</div></div>
            @endif
            @if($mode==='review' && (auth()->user()->can('marks.lock') || auth()->user()->can('marks.unlock')) && !$marksCanTransition)
                <div class="marks-workflow-blocked"><x-icon name="info" /><div><strong>Marks actions are unavailable for this assessment</strong><p>@if($year?->status?->value!=='ACTIVE')The academic year is {{ strtolower($year?->status?->value??'inactive') }}. Marks can only be changed while the year is active.@elseif(in_array($exam->status->value,['VERIFICATION','APPROVED'],true))A result batch is under review. Return it from Result Approval to restore Marks Entry, then retry the mark changes.@elseif($exam->status->value==='PUBLISHED')Results are published, so these marks are read-only.@elseif($exam->status->value==='CLOSED')This assessment is closed and its marks are read-only in the current workflow.@elseThis assessment must be Open or in Marks Entry before marks can be locked or unlocked.@endif</p>@if(in_array($exam->status->value,['VERIFICATION','APPROVED'],true) && auth()->user()->can('result.view'))<a href="{{ route('results.index') }}">Open Result Approval <x-icon name="chevron-right" /></a>@endif</div></div>
            @endif
            @if($mode==='review' && $roster->isNotEmpty() && $marksCanTransition && (auth()->user()->can('marks.lock') || auth()->user()->can('marks.unlock')))
                <form id="marks-bulk-form" method="POST" action="{{ route('marks.workspace.bulk-transition',$subject) }}" class="marks-bulk-toolbar" data-bulk-marks-form>
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $year->id }}"><input type="hidden" name="class_id" value="{{ $class->id }}"><input type="hidden" name="section_id" value="{{ $section->id }}"><input type="hidden" name="exam_id" value="{{ $exam->id }}">
                    <div class="marks-bulk-selection"><span class="marks-bulk-selection-icon"><x-icon name="check" /></span><div><strong><span data-bulk-count>0</span> selected</strong><small>Choose eligible students in the roster</small></div></div>
                    <div class="marks-bulk-controls">
                        <label class="marks-bulk-action-label"><span>Action</span><select name="action" data-bulk-action>@can('marks.lock')<option value="lock">Lock verified marks</option>@endcan @can('marks.unlock')<option value="unlock" @selected(!auth()->user()->can('marks.lock'))>Unlock locked marks</option>@endcan</select></label>
                        @can('marks.unlock')<label class="marks-bulk-reason" data-bulk-reason @if(auth()->user()->can('marks.lock')) hidden @endif><span>Reason for unlocking</span><input type="text" name="reason" maxlength="1000" placeholder="Required to unlock marks" data-bulk-reason-input></label>@endcan
                        <button type="submit" class="marks-bulk-submit" data-bulk-submit disabled>Lock selected</button>
                    </div>
                    @foreach($roster as $enrollment)
                        @php($mark=$marks->get($enrollment->id))
                        @if($mark && (($mark->status->value==='VERIFIED' && auth()->user()->can('marks.lock')) || ($mark->status->value==='LOCKED' && auth()->user()->can('marks.unlock'))))
                            <input type="hidden" name="versions[{{ $mark->id }}]" value="{{ $mark->lock_version }}">
                        @endif
                    @endforeach
                </form>
            @endif
            @if($roster->isEmpty())<div class="marks-entry-empty"><h3>No active students in this section</h3><p>Check enrollments for {{ $year->name }}.</p></div>@else
                <form method="POST" action="{{ route('marks.workspace.store',$subject) }}" class="marks-roster-form" data-marks-workspace-form data-mode="{{ $mode }}" data-review-url="{{ route('marks.workspace',['academic_year_id'=>$year->id,'class_id'=>$class->id,'section_id'=>$section->id,'exam_id'=>$exam->id,'exam_subject_id'=>$subject->id,'mode'=>'review']) }}" data-edit-url="{{ route('marks.workspace',['academic_year_id'=>$year->id,'class_id'=>$class->id,'section_id'=>$section->id,'exam_id'=>$exam->id,'exam_subject_id'=>$subject->id,'mode'=>'edit']) }}">@csrf<input type="hidden" name="section_id" value="{{ $section->id }}">
                    @if($mode==='edit')<div class="marks-grid-help"><div><strong>Type a mark, then press Enter for the next student.</strong><span>Leave blank to save a draft. Select Absent or Not Evaluated when appropriate.</span></div><kbd>ENTER ↓</kbd></div>@endif
                    <div class="marks-roster-scroll" id="marks-roster" role="region" tabindex="0" aria-label="{{ $subject->subject->name }} marks for {{ $section->name }}"><table class="marks-roster-table"><thead><tr><th>Roll</th><th>@if($mode==='review' && $marksCanTransition && (auth()->user()->can('marks.lock') || auth()->user()->can('marks.unlock')))<label class="marks-select-all"><input type="checkbox" data-bulk-select-all form="marks-bulk-form"><span>Student</span></label>@else Student @endif</th>@if($subject->theory_max_marks!==null)<th>Written <small>Max {{ $subject->theory_max_marks }}</small></th>@endif @if($subject->practical_max_marks!==null)<th>Practical <small>Max {{ $subject->practical_max_marks }}</small></th>@endif<th>Total</th><th>Entry status</th><th>Remark</th></tr></thead><tbody>
                        @foreach($roster as $index=>$enrollment)
                            @php($mark=$marks->get($enrollment->id))@php($previous=old('rows.'.$index))@php($previous=is_array($previous)&&(string)($previous['enrollment_id']??'')===(string)$enrollment->id?$previous:[])@php($editable=$mode==='edit'&&$canEdit&&(!$mark||($mark->status->value==='DRAFT'&&auth()->user()->can('marks.update'))))@php($rowState=!$mark?'incomplete':($mark->is_absent?'absent':($mark->is_not_evaluated?'not-evaluated':($mark->total_marks===null?'incomplete':'complete'))))
                            <tr data-mark-row data-row-state="{{ $rowState }}"><td class="marks-roll-cell">{{ $enrollment->roll_number ?: '—' }}@if($editable)<input type="hidden" name="rows[{{ $index }}][enrollment_id]" value="{{ $enrollment->id }}"><input type="hidden" name="rows[{{ $index }}][version]" value="{{ $previous['version']??$mark?->lock_version??0 }}"><input type="hidden" name="rows[{{ $index }}][is_absent]" value="{{ ($previous['is_absent']??$mark?->is_absent)?'1':'0' }}"><input type="hidden" name="rows[{{ $index }}][is_not_evaluated]" value="{{ ($previous['is_not_evaluated']??$mark?->is_not_evaluated)?'1':'0' }}">@endif</td><td class="marks-name-cell">@if($mode==='review' && $marksCanTransition && $mark && (($mark->status->value==='VERIFIED' && auth()->user()->can('marks.lock')) || ($mark->status->value==='LOCKED' && auth()->user()->can('marks.unlock'))))<input class="marks-student-select" type="checkbox" name="mark_ids[]" value="{{ $mark->id }}" form="marks-bulk-form" data-bulk-mark data-mark-state="{{ $mark->status->value }}" aria-label="Select {{ $enrollment->student->fullName() }} for bulk action">@endif<strong>{{ $enrollment->student->fullName() }}</strong><small>{{ $enrollment->student->admission_number }}</small></td>
                            @foreach(['theory','practical'] as $component)@if($subject->{$component.'_max_marks'}!==null)<td class="marks-value-cell">@if($editable)<input aria-label="{{ ucfirst($component) }} marks for {{ $enrollment->student->fullName() }}" name="rows[{{ $index }}][{{ $component }}_marks]" type="text" inputmode="decimal" autocomplete="off" value="{{ array_key_exists($component.'_marks',$previous)?$previous[$component.'_marks']:$mark?->{$component.'_marks'} }}" data-mark-input data-component="{{ $component }}" data-max="{{ $subject->{$component.'_max_marks'} }}"><small data-field-feedback hidden></small>@else{{ $mark?->{$component.'_marks'}??'—' }}@endif</td>@endif @endforeach
                            <td class="marks-row-total" data-mark-total>{{ $mark?->is_absent?'AB':($mark?->is_not_evaluated?'NE':($mark?->total_marks??'—')) }}</td>
                            <td>
                                @if($editable)
                                    <div class="marks-row-status-options">
                                        <label class="marks-absent-toggle"><input type="checkbox" value="1" @checked($previous['is_absent']??$mark?->is_absent) data-mark-absent> Absent</label>
                                        <label class="marks-ne-toggle"><input type="checkbox" value="1" @checked($previous['is_not_evaluated']??$mark?->is_not_evaluated) data-mark-ne> Not evaluated</label>
                                    </div>
                                @endif
                                <span class="marks-row-status">{{ $mark?->status?->value ? ucfirst(strtolower($mark->status->value)) : 'Not entered' }}</span>
                                @if($mark?->status?->value==='SUBMITTED' && auth()->user()->can('marks.lock'))
                                    @if($canVerify)<a class="marks-row-action-hint" href="{{ route('marks.workspace',['academic_year_id'=>$year->id,'class_id'=>$class->id,'section_id'=>$section->id,'exam_id'=>$exam->id,'exam_subject_id'=>$subject->id,'mode'=>'review']) }}">Verify roster to enable locking</a>@else<span class="marks-row-action-hint">Waiting for marks verification</span>@endif
                                @endif
                                @if($mode === 'review')
                                    <span class="marks-review-indicator" data-row-indicator>
                                        @if($rowState === 'complete')
                                            ✓ Complete
                                        @elseif($rowState === 'absent')
                                            AB Absent
                                        @elseif($rowState === 'not-evaluated')
                                            NE Not Evaluated
                                        @else
                                            ⚠ Incomplete
                                        @endif
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($editable)
                                    <details class="marks-remark-editor"><summary>{{ filled($previous['remarks']??$mark?->remarks) ? 'Edit remark' : 'Add remark' }}</summary><input aria-label="Optional remark for {{ $enrollment->student->fullName() }}" name="rows[{{ $index }}][remarks]" maxlength="500" value="{{ array_key_exists('remarks',$previous)?$previous['remarks']:$mark?->remarks }}" placeholder="Optional remark"></details>
                                @else
                                    {{ $mark?->remarks??'—' }}
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody></table></div>
                    @if($mode==='edit' && $canSave)<div class="marks-savebar"><div><span data-save-state>All changes are local</span><small>Save keeps marks editable. Submit sends completed marks for review.</small></div><div><button name="action" value="draft" class="marks-draft-button"><x-icon name="save" /> Save marks</button>@can('marks.submit')<button name="action" value="submit" class="marks-submit-button"><x-icon name="check" /> Submit completed marks</button>@endcan</div></div>@endif
                </form>
            @endif
            @if($mode==='review' && $canEdit)<a class="marks-back-edit" href="{{ route('marks.workspace',['academic_year_id'=>$year->id,'class_id'=>$class->id,'section_id'=>$section->id,'exam_id'=>$exam->id,'exam_subject_id'=>$subject->id,'mode'=>'edit']) }}">Back to Edit Marks</a>@endif
            @if($mode==='review' && $canVerify && !$allVerified)
                <form id="marks-section-verification" method="POST" action="{{ route('marks.workspace.verify',$subject) }}" class="marks-verification-card {{ $readyToVerify ? '' : 'is-blocked' }}" data-verify-form>
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $year->id }}"><input type="hidden" name="class_id" value="{{ $class->id }}"><input type="hidden" name="section_id" value="{{ $section->id }}"><input type="hidden" name="exam_id" value="{{ $exam->id }}">
                    <span class="marks-verification-icon"><x-icon :name="$readyToVerify ? 'check' : 'info'" /></span>
                    <div class="marks-verification-copy">
                        <span class="marks-verification-eyebrow">SECTION VERIFICATION</span>
                        <strong>{{ $readyToVerify ? 'Ready to verify this roster' : 'Roster needs attention' }}</strong>
                        <p>{{ $readyToVerify ? 'This will verify and submit marks for every student in '.$class->name.' · '.$section->name.'.' : 'Every active student needs a submitted mark. Complete draft or missing entries before verification.' }}</p>
                        <small>{{ $roster->count() }} students · Not Evaluated entries remain flagged and block result calculation.</small>
                    </div>
                    <button type="submit" class="marks-verification-submit" @disabled(!$readyToVerify)>
                        @if($readyToVerify)<x-icon name="check" /> Verify &amp; submit <span>{{ $roster->count() }}</span>@else Complete roster first @endif
                    </button>
                </form>
            @elseif($mode==='review' && $allVerified)
                <div class="marks-verification-card is-complete">
                    <span class="marks-verification-icon"><x-icon name="check" /></span>
                    <div class="marks-verification-copy"><span class="marks-verification-eyebrow">ROSTER VERIFIED</span><strong>{{ $subject->subject->name }} · {{ $class->name }} · {{ $section->name }}</strong><p>Marks are verified and submitted for all {{ $roster->count() }} students.</p></div>
                    @if($nextSubject)<a class="marks-next-subject" href="{{ route('marks.workspace',['academic_year_id'=>$year->id,'class_id'=>$class->id,'section_id'=>$section->id,'exam_id'=>$exam->id,'exam_subject_id'=>$nextSubject->id,'mode'=>'edit']) }}">Next subject <span>{{ $nextSubject->subject->name }}</span><x-icon name="chevron-right" /></a>@else<span class="marks-all-reviewed">All subjects reviewed</span>@endif
                </div>
            @endif
        </section>
    @endif
</div>
</x-app-layout>
