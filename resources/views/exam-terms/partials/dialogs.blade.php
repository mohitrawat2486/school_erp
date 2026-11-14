@if(auth()->user()->can('create', \App\Models\ExamTerm::class) || auth()->user()->can('exam.update'))
<dialog id="term-editor-dialog" class="student-workflow-dialog term-dialog" data-term-dialog="editor" aria-labelledby="term-editor-title" aria-describedby="term-editor-description">
    <div class="student-modal-header"><div><h2 id="term-editor-title" tabindex="-1" data-term-heading>Add exam term</h2><p id="term-editor-description">A term can be reused for all classes in the selected academic year.</p></div><button type="button" class="icon-button" data-term-close aria-label="Close term form"><x-icon name="close" /></button></div>
    <form method="POST" action="{{ route('exam-terms.store') }}" data-term-form data-create-url="{{ route('exam-terms.store') }}">
        @csrf<input type="hidden" name="_method" value="PUT" disabled><input type="hidden" name="_term_mode" value="create"><input type="hidden" name="_term_id" value="">
        <div class="student-modal-content">
            @if($errors->any() && in_array($failedMode, ['create', 'edit'], true))<div class="term-form-errors" role="alert"><p>Please review your changes.</p><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <div class="student-field" data-term-year-picker><label for="term-academic-year">Academic year <span aria-hidden="true">*</span></label><select id="term-academic-year" name="academic_year_id" required data-default-year="{{ $defaultYear?->id }}"><option value="">Choose an academic year</option>@foreach($writableYears as $year)<option value="{{ $year->id }}" @selected((string)old('academic_year_id', $defaultYear?->id) === (string)$year->id)>{{ $year->name }}</option>@endforeach</select></div>
            <div class="term-fixed-year" data-term-year-fixed hidden><span>Academic year</span><strong data-term-year-label></strong><p>The academic year stays fixed after creation.</p></div>
            <div class="student-field"><label for="term-name">Term name <span aria-hidden="true">*</span></label><input id="term-name" name="name" maxlength="100" required placeholder="For example, Half Yearly" autocomplete="off" aria-describedby="term-name-help"><p id="term-name-help" class="student-field-help">Use a name your staff will recognize.</p></div>
            <div class="term-name-suggestions" data-term-suggestions><span>Quick names</span>@foreach(['Term 1', 'Half Yearly', 'Annual'] as $name)<button type="button" data-term-name="{{ $name }}">{{ $name }}</button>@endforeach</div>
        </div>
        <div class="student-modal-footer"><button type="button" class="class-help-trigger" data-term-close>Cancel</button><button type="submit" class="button-primary" data-term-submit>Save term</button></div>
    </form>
</dialog>
@endif
@can('exam.update')
<dialog id="term-status-dialog" class="student-workflow-dialog term-dialog" data-term-dialog="status" aria-labelledby="term-status-title" aria-describedby="term-status-description">
    <div class="student-modal-header"><div><h2 id="term-status-title" tabindex="-1" data-term-heading>Change term status</h2><p id="term-status-description">Exams and their history are retained.</p></div><button type="button" class="icon-button" data-term-close aria-label="Close status confirmation"><x-icon name="close" /></button></div>
    <form method="POST" data-term-form>@csrf<input type="hidden" name="_term_mode" value="status"><input type="hidden" name="_term_id" value="">
        <div class="student-modal-content">@if($errors->any() && $failedMode === 'status')<div class="term-form-errors" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif<div class="term-fixed-year"><strong data-term-status-name></strong><span data-term-year-label></span></div><p class="term-status-explanation" data-term-status-message></p></div>
        <div class="student-modal-footer"><button type="button" class="class-help-trigger" data-term-close>Cancel</button><button type="submit" class="button-primary" data-term-submit>Confirm status change</button></div>
    </form>
</dialog>
@endcan
@if($errors->any())
    @if($failedMode === 'create' && auth()->user()->can('create', \App\Models\ExamTerm::class))<span hidden data-term-reopen="{{ json_encode(['mode'=>'create', 'name'=>old('name'), 'year_id'=>old('academic_year_id')]) }}"></span>
    @elseif($failedTerm && auth()->user()->can('update', $failedTerm))<span hidden data-term-reopen="{{ json_encode(['mode'=>$failedMode, ...\App\Support\ExamTermWorkspace::formData($failedTerm), 'name'=>$failedMode === 'edit' ? old('name', $failedTerm->name) : $failedTerm->name]) }}"></span>@endif
@endif
