@props(['type', 'title', 'description'])
<dialog id="{{ $type }}-preview-dialog" class="student-workflow-dialog employee-preview-dialog" data-{{ $type }}-preview-dialog aria-labelledby="{{ $type }}-preview-title" aria-describedby="{{ $type }}-preview-description">
    <div class="student-modal-header"><div><h2 id="{{ $type }}-preview-title" tabindex="-1">{{ $title }}</h2><p id="{{ $type }}-preview-description">{{ $description }}</p></div><button type="button" class="icon-button" data-{{ $type }}-preview-close aria-label="Close {{ strtolower($title) }}"><x-icon name="close" /></button></div>
    <div class="student-modal-content" data-{{ $type }}-preview-body aria-busy="false"></div>
    <div class="student-modal-footer employee-preview-footer"><div data-{{ $type }}-preview-footer-actions data-profile-preview-footer-actions hidden></div><button type="button" class="button-primary" data-{{ $type }}-preview-close>Close</button></div>
    <template data-{{ $type }}-preview-loading><p role="status">Loading {{ strtolower($title) }}…</p></template>
    <template data-{{ $type }}-preview-error><div role="alert"><p>{{ $title }} could not be loaded. Please try again.</p><div class="employee-preview-actions"><button type="button" class="class-help-trigger" data-{{ $type }}-preview-retry>Try again</button></div></div></template>
</dialog>
