const contextForm = document.querySelector('[data-marks-context-form]');
let marksWorkspaceDirty = false;

if (contextForm) {
    const selects = [...contextForm.querySelectorAll('[data-context-select]')];
    const previous = new Map(selects.map((select) => [select, select.value]));
    const descendants = {year: ['class', 'section', 'assessment'], class: ['section', 'assessment'], section: [], assessment: []};

    selects.forEach((select) => select.addEventListener('change', () => {
        if (marksWorkspaceDirty && !window.confirm('Marks have not been saved. Leave this page without saving?')) {
            select.value = previous.get(select);
            return;
        }
        marksWorkspaceDirty = false;
        const level = select.dataset.level;
        selects.filter((item) => descendants[level].includes(item.dataset.level)).forEach((item) => { item.value = ''; });
        contextForm.querySelector('input[name="exam_subject_id"]')?.remove();
        contextForm.requestSubmit();
    }));
}

const form = document.querySelector('[data-marks-workspace-form]');

if (form) {
    let dirty = false;
    const state = form.querySelector('[data-save-state]');
    const rows = [...form.querySelectorAll('[data-mark-row]')];
    const fieldsFor = (row, component) => [...row.querySelectorAll(`[data-mark-input][data-component="${component}"]`)];
    const maximum = (field) => Number(field.dataset.max);
    const hiddenValue = (row, field) => row.querySelector(`input[type="hidden"][name$="[${field}]"]`);

    const updateRow = (row) => {
        const totalCell = row.querySelector('[data-mark-total]');
        const absent = row.querySelector('[data-mark-absent]')?.checked ?? false;
        const notEvaluated = row.querySelector('[data-mark-ne]')?.checked ?? false;
        const fields = [...row.querySelectorAll('[data-mark-input]')];
        fields.forEach((field) => { field.disabled = absent || notEvaluated; });
        if (absent) { totalCell.textContent = 'AB'; return; }
        if (notEvaluated) { totalCell.textContent = 'NE'; return; }
        const values = fields.map((field) => field.value.trim());
        if (values.some((value) => value === '')) { totalCell.textContent = '—'; return; }
        const numbers = fields.map((field) => Number(field.value));
        if (numbers.some((value, index) => !Number.isFinite(value) || value < 0 || value > maximum(fields[index]))) { totalCell.textContent = 'Check marks'; return; }
        const total = numbers.reduce((sum, value) => sum + value, 0);
        totalCell.textContent = Number.isInteger(total) ? String(total) : total.toFixed(2).replace(/0+$/, '').replace(/\.$/, '');
    };
    const updateErrorCount = () => {
        const count = form.querySelectorAll('[data-mark-input][aria-invalid="true"]').length;
        const output = document.querySelector('[data-error-count]');
        if (output) output.textContent = String(count);
    };

    rows.forEach((row, rowIndex) => {
        row.querySelectorAll('[data-mark-input]').forEach((field) => {
            field.addEventListener('input', () => {
                dirty = marksWorkspaceDirty = true;
                state.textContent = 'Unsaved changes';
                const value = field.value.trim();
                const valid = value === '' || (/^\d{1,4}(?:\.\d{0,2})?$/.test(value) && Number(value) <= maximum(field));
                field.setAttribute('aria-invalid', String(!valid));
                const feedback = field.parentElement.querySelector('[data-field-feedback]');
                if (feedback) {
                    feedback.hidden = valid;
                    feedback.textContent = valid ? '' : (!/^\d{1,4}(?:\.\d{0,2})?$/.test(value) ? 'Enter a nonnegative number with up to 2 decimal places.' : `Maximum allowed: ${maximum(field)}.`);
                }
                updateErrorCount();
                updateRow(row);
            });
            field.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    const next = rows.slice(rowIndex + 1).flatMap((nextRow) => fieldsFor(nextRow, field.dataset.component)).find((candidate) => !candidate.disabled);
                    next?.focus();
                } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    const nextIndex = rowIndex + (event.key === 'ArrowDown' ? 1 : -1);
                    const next = rows[nextIndex] && fieldsFor(rows[nextIndex], field.dataset.component).find((candidate) => !candidate.disabled);
                    if (next) { event.preventDefault(); next.focus(); }
                }
            });
            field.addEventListener('blur', () => {
                if (field.value.endsWith('.')) field.value = field.value.slice(0, -1);
                updateRow(row);
            });
        });
        const absentToggle = row.querySelector('[data-mark-absent]');
        const neToggle = row.querySelector('[data-mark-ne]');
        if (absentToggle) hiddenValue(row, 'is_absent').value = absentToggle.checked ? '1' : '0';
        if (neToggle) hiddenValue(row, 'is_not_evaluated').value = neToggle.checked ? '1' : '0';
        absentToggle?.addEventListener('change', (event) => {
            hiddenValue(row, 'is_absent').value = event.currentTarget.checked ? '1' : '0';
            if (event.currentTarget.checked && neToggle) { neToggle.checked = false; hiddenValue(row, 'is_not_evaluated').value = '0'; }
            dirty = marksWorkspaceDirty = true;
            state.textContent = 'Unsaved changes';
            updateRow(row);
        });
        neToggle?.addEventListener('change', (event) => {
            hiddenValue(row, 'is_not_evaluated').value = event.currentTarget.checked ? '1' : '0';
            if (event.currentTarget.checked && absentToggle) { absentToggle.checked = false; hiddenValue(row, 'is_absent').value = '0'; }
            dirty = marksWorkspaceDirty = true;
            state.textContent = 'Unsaved changes';
            updateRow(row);
        });
        updateRow(row);
    });

    form.addEventListener('submit', (event) => {
        const invalid = [...form.querySelectorAll('[data-mark-input][aria-invalid="true"]')][0];
        if (invalid) { event.preventDefault(); invalid.focus(); return; }
        if (event.submitter?.value === 'submit') {
            const incomplete = rows.flatMap((row) => {
                if (row.querySelector('[data-mark-absent]')?.checked || row.querySelector('[data-mark-ne]')?.checked) return [];
                return [...row.querySelectorAll('[data-mark-input]')].filter((field) => field.value.trim() === '');
            })[0];
            if (incomplete) { event.preventDefault(); incomplete.focus(); state.textContent = 'Complete all marks or mark the student absent before submitting.'; return; }
        }
        dirty = marksWorkspaceDirty = false;
        state.textContent = 'Saving…';
    });

    window.addEventListener('beforeunload', (event) => {
        if (!marksWorkspaceDirty) return;
        event.preventDefault();
        event.returnValue = '';
    });
}

let syncBulkToolbar = () => {};

const bulkForm = document.querySelector('[data-bulk-marks-form]');

if (bulkForm) {
    const actionSelect = bulkForm.querySelector('[data-bulk-action]');
    const checks = [...document.querySelectorAll('[data-bulk-mark]')];
    const selectAll = document.querySelector('[data-bulk-select-all]');
    const count = bulkForm.querySelector('[data-bulk-count]');
    const submit = bulkForm.querySelector('[data-bulk-submit]');
    const reasonWrap = bulkForm.querySelector('[data-bulk-reason]');
    const reasonInput = bulkForm.querySelector('[data-bulk-reason-input]');

    syncBulkToolbar = () => {
        const action = actionSelect.value;
        const eligibleStatus = action === 'lock' ? 'VERIFIED' : 'LOCKED';
        checks.forEach((checkbox) => {
            const eligible = checkbox.dataset.markState === eligibleStatus;
            if (!eligible) checkbox.checked = false;
            checkbox.disabled = !eligible;
        });
        const selected = checks.filter((checkbox) => checkbox.checked && !checkbox.disabled);
        count.textContent = String(selected.length);
        submit.textContent = action === 'lock' ? 'Lock selected' : 'Unlock selected';
        submit.disabled = selected.length === 0 || (action === 'unlock' && !reasonInput?.value.trim());
        if (reasonWrap) reasonWrap.hidden = action !== 'unlock';
        if (reasonInput) reasonInput.required = action === 'unlock';

        const visibleEligible = checks.filter((checkbox) => !checkbox.disabled && !checkbox.closest('tr')?.hidden);
        if (selectAll) {
            selectAll.disabled = visibleEligible.length === 0;
            selectAll.checked = visibleEligible.length > 0 && visibleEligible.every((checkbox) => checkbox.checked);
            selectAll.indeterminate = visibleEligible.some((checkbox) => checkbox.checked) && !selectAll.checked;
        }
    };

    actionSelect.addEventListener('change', syncBulkToolbar);
    checks.forEach((checkbox) => checkbox.addEventListener('change', syncBulkToolbar));
    selectAll?.addEventListener('change', () => {
        checks.filter((checkbox) => !checkbox.disabled && !checkbox.closest('tr')?.hidden)
            .forEach((checkbox) => { checkbox.checked = selectAll.checked; });
        syncBulkToolbar();
    });
    reasonInput?.addEventListener('input', syncBulkToolbar);
    bulkForm.addEventListener('submit', (event) => {
        const selected = checks.filter((checkbox) => checkbox.checked && !checkbox.disabled);
        if (selected.length === 0) {
            event.preventDefault();
            return;
        }
        const action = actionSelect.value;
        const actionLabel = action === 'lock' ? 'lock' : 'unlock';
        if (!window.confirm(`Are you sure you want to ${actionLabel} marks for ${selected.length} selected student${selected.length === 1 ? '' : 's'}?`)) event.preventDefault();
    });
    syncBulkToolbar();
}

document.querySelectorAll('[data-mark-filter]').forEach((button) => button.addEventListener('click', () => {
    const form = document.querySelector('[data-marks-workspace-form]');
    const rows = [...(form?.querySelectorAll('[data-mark-row]') ?? [])];
    const filter = button.dataset.markFilter;
    rows.forEach((row) => {
        const state = row.dataset.rowState;
        row.hidden = filter === 'problems' ? !['incomplete', 'not-evaluated'].includes(state)
            : filter === 'incomplete' ? state !== 'incomplete'
            : filter === 'absent' ? state !== 'absent'
            : filter === 'not-evaluated' ? state !== 'not-evaluated' : false;
    });
    document.querySelectorAll('[data-mark-filter]').forEach((item) => item.setAttribute('aria-pressed', String(item === button)));
    syncBulkToolbar();
}));

document.querySelectorAll('[data-verify-form]').forEach((verifyForm) => verifyForm.addEventListener('submit', (event) => {
    if (!window.confirm('Verify and submit the marks for this subject and section?')) event.preventDefault();
}));

document.querySelector('[data-problem-link]')?.addEventListener('click', () => {
    const problemFilter = document.querySelector('[data-mark-filter="problems"]');
    if (problemFilter) problemFilter.click();
    else {
        const firstProblem = [...document.querySelectorAll('[data-mark-row]')].find((row) => ['incomplete', 'not-evaluated'].includes(row.dataset.rowState));
        firstProblem?.scrollIntoView({behavior: 'smooth', block: 'center'});
        firstProblem?.querySelector('[data-mark-input]')?.focus({preventScroll: true});
    }
});
