<x-app-layout title="Import students" :full-width="true">
<div class="student-import" data-student-import>
    @csrf
    <script type="application/json" data-import-config>@json($importConfig)</script>
    <header class="classes-page-header"><div><p class="student-form-eyebrow">Students</p><h1>Import students</h1><p>Paste rows from Excel or Google Sheets, match the columns and review the data before importing.</p></div><a href="{{ route('students.index') }}" class="class-help-trigger"><x-icon name="chevron-left" /><span>Back to students</span></a></header>
    <section class="student-form-card import-settings" aria-label="Import settings">
        <div class="student-field"><label for="import-date-format">Pasted date format</label><select id="import-date-format" data-import-date-format><option value="d/m/Y">Day / month / year (DD/MM/YYYY)</option><option value="m/d/Y">Month / day / year (MM/DD/YYYY)</option><option value="Y-m-d">Year-month-day (YYYY-MM-DD)</option></select><p class="student-field-hint">This setting resolves dates such as 05/06/2012. ISO dates are also accepted.</p></div>
        <div class="student-field"><label for="import-admission-date">Default admission date</label><input id="import-admission-date" type="date" value="{{ $importConfig['admissionDate'] }}" data-import-admission-date><p class="student-field-hint">Used only when no Admission date column is mapped.</p></div>
        <div class="student-field"><label for="import-academic-year">Academic year for class placement</label><select id="import-academic-year" data-import-year><option value="">No default year</option>@foreach($importConfig['years'] as $year)<option value="{{ $year->id }}" @selected($year->id === $importConfig['currentYear'])>{{ $year->name }}</option>@endforeach</select><p class="student-field-hint">Used when Class and Section are supplied without a year column. Blank roll numbers are allocated automatically.</p></div>
    </section>
    <ol class="import-steps" aria-label="Import progress"><li data-import-step="1" aria-current="step"><span>1</span>Paste</li><li data-import-step="2"><span>2</span>Map columns</li><li data-import-step="3"><span>3</span>Validate</li><li data-import-step="4"><span>4</span>Review</li><li data-import-step="5"><span>5</span>Import</li></ol>
    <noscript><p class="student-field-error">The spreadsheet preview requires JavaScript. You can still add students using the existing student form.</p></noscript>
    <div class="import-error" data-import-error role="alert" hidden></div>
    <p class="import-live" data-import-live role="status" aria-live="polite"></p>
    <details class="student-form-card import-paste-panel" data-import-paste-panel open>
        <summary class="import-paste-summary"><span>Paste data</span></summary>
        <div class="import-paste-layout">
            <section class="import-paste-entry" aria-labelledby="import-paste-heading">
                <h2 id="import-paste-heading">Paste here</h2>
                <p class="import-paste-description">Copy cells from Excel or Google Sheets and paste them below.</p>
                <div class="student-field">
                    <label for="import-paste" class="sr-only">Copied spreadsheet rows</label>
                    <textarea id="import-paste" rows="10" data-import-paste placeholder="Paste your Excel data here…" spellcheck="false" autocomplete="off" aria-describedby="import-paste-help"></textarea>
                    <p id="import-paste-help" class="student-field-hint">Include the headers if you have them. Paste up to {{ $importConfig['maxRows'] }} students and {{ $importConfig['maxColumns'] }} columns at a time.</p>
                </div>
                <div class="import-paste-actions"><label class="student-check-option"><input type="checkbox" data-import-header><span>Use first row as header</span></label><div><button type="button" class="student-cancel" data-import-clear>Clear</button><button type="button" class="button-primary" data-import-parse>Continue to mapping<x-icon name="chevron-right" /></button></div></div>
            </section>
            <aside class="import-supported" aria-labelledby="import-supported-heading">
                <h2 id="import-supported-heading">Supported column titles</h2>
                <p class="import-paste-description">After pasting, match your columns to these Student fields. Map First name, with Middle name and Last name if available.</p>
                <div class="import-supported-region" role="region" aria-label="Supported Student columns" tabindex="0">
                    <ul class="import-supported-list">
                        @foreach(collect($importConfig['fields'])->sortByDesc(fn ($field) => $field['required'] ?? false) as $field)
                            <li @class(['is-required' => $field['required'] ?? false])>{{ rtrim($field['label'], ' *') }}@if($field['required'] ?? false)<span aria-hidden="true"> *</span><span class="sr-only"> (required)</span>@endif</li>
                        @endforeach
                    </ul>
                </div>
                <p class="import-supported-note"><span class="student-required">*</span> Required columns. Admission date can use the default above. Phone and email belong to guardian contacts.</p>
                <div class="import-template-guide"><x-icon name="info" /><div><strong>Need a template?</strong><p>Download the sample file below. Open it in Excel or Google Sheets, replace the example rows with your student data, then copy the cells here, including the headers.</p></div></div>
                <div class="import-paste-actions"><a href="{{ route('students.import.sample') }}" class="class-help-trigger"><x-icon name="download" /><span>Download sample file (Excel)</span></a></div>
            </aside>
        </div>
    </details>
    <section class="import-preview" data-import-preview hidden aria-labelledby="import-preview-heading">
        <div class="import-preview-heading"><div><h2 id="import-preview-heading">Map columns &amp; verify</h2><p>Choose a field above each column. A field assigned elsewhere moves to the selected column. Edit any cell to correct it; unmapped columns are ignored.</p></div><div class="import-preview-buttons"><button type="button" class="student-cancel" data-import-fill hidden>Fill missing cells with blanks</button><button type="button" class="button-primary" data-import-validate>Validate data</button></div></div>
        <div class="classes-stats import-stats" data-import-summary aria-label="Validation summary"></div>
        <div class="import-preview-toolbar"><div class="import-row-filters" role="group" aria-label="Filter import rows"><button type="button" data-import-filter="all" aria-pressed="true">Show all</button><button type="button" data-import-filter="valid" aria-pressed="false">✓ Valid</button><button type="button" data-import-filter="warning" aria-pressed="false">! Warnings</button><button type="button" data-import-filter="invalid" aria-pressed="false">× Invalid</button></div><span class="import-legend">✓ Valid · ! Review · × Fix · — Ignored</span></div>
        <div class="import-grid-region" tabindex="0" role="region" aria-label="Editable student import grid"><table class="import-grid"><caption class="sr-only">Pasted rows with column mapping and cell validation messages</caption><thead data-import-grid-head></thead><tbody data-import-grid-body></tbody></table></div>
        <div class="import-pagination"><p data-import-page-summary></p><nav class="list-pagination" aria-label="Import preview pages"><button type="button" class="pagination-link" data-import-previous><x-icon name="chevron-left" />Previous</button><span data-import-page></span><button type="button" class="pagination-link" data-import-next>Next<x-icon name="chevron-right" /></button></nav></div>
        <div class="import-review-bar"><div><label class="student-check-option"><input type="checkbox" data-import-warnings><span>Include rows with non-blocking warnings</span></label><p class="student-field-hint">Invalid rows are always skipped. Review every warning before including it.</p></div><button type="button" class="button-primary" data-import-review disabled>Review import</button></div>
    </section>
    <section class="student-form-card import-result" data-import-result hidden aria-labelledby="import-result-heading"><h2 id="import-result-heading">Import summary</h2><p data-import-result-text role="status"></p><div class="class-directory-actions"><button type="button" class="class-help-trigger" data-import-success-open aria-haspopup="dialog" aria-controls="import-success-dialog" hidden>View summary</button><a href="{{ route('students.index') }}" class="class-help-trigger">View students<x-icon name="chevron-right" /></a></div></section>
    <dialog id="import-success-dialog" class="student-workflow-dialog" data-import-success aria-labelledby="import-success-heading" aria-describedby="import-success-description">
        <div class="student-modal-header"><div class="import-success-heading"><span class="classes-stat-icon is-green"><x-icon name="check" /></span><div><h2 id="import-success-heading" tabindex="-1">Import completed</h2><p id="import-success-description">Review the results of your student import.</p></div></div><button type="button" class="icon-button" data-import-success-close aria-label="Close import summary"><x-icon name="close" /></button></div>
        <div class="student-modal-content"><p data-import-success-text></p><dl class="import-success-counts"><div><dt>Total rows</dt><dd data-import-success-total>0</dd></div><div class="is-imported"><dt>Imported</dt><dd data-import-success-imported>0</dd></div><div class="is-skipped"><dt>Skipped</dt><dd data-import-success-skipped>0</dd></div></dl><p class="student-field-hint" data-import-success-skipped-help hidden>Skipped rows remain in the preview with their reasons.</p></div>
        <div class="student-modal-footer"><button type="button" class="student-cancel" data-import-success-close>Done</button><a href="{{ route('students.index') }}" class="button-primary">View students<x-icon name="chevron-right" /></a></div>
    </dialog>
    <dialog class="student-workflow-dialog" data-import-confirm aria-labelledby="import-confirm-heading" aria-describedby="import-confirm-description"><div class="student-modal-header"><div><h2 id="import-confirm-heading" tabindex="-1">Review student import</h2><p id="import-confirm-description">Only the verified selection below will be imported.</p></div><button type="button" class="icon-button" data-import-cancel aria-label="Close import review"><x-icon name="close" /></button></div><div class="student-modal-content"><p data-import-confirm-summary></p><p class="student-field-hint">Students are created as active records. Supplied father, mother and guardian details create up to three new contacts; the first supplied contact becomes primary. Existing student records are never updated.</p><p class="student-field-hint">Each batch of up to 100 rows saves together. Earlier completed batches remain saved if a later batch fails. Retrying the same batch will not create duplicate students.</p><label class="student-check-option"><input type="checkbox" data-import-confirm-check><span>I reviewed the mappings, normalized values and warnings for this selection.</span></label></div><div class="student-modal-footer"><button type="button" class="student-cancel" data-import-cancel>Back to preview</button><button type="button" class="button-primary" data-import-start disabled>Import verified students</button></div></dialog>
</div>
</x-app-layout>
