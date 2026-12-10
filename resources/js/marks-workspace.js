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
