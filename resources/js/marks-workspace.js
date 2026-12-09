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

    const updateRow = (row) => {
        const totalCell = row.querySelector('[data-mark-total]');
        const absent = row.querySelector('[data-mark-absent]')?.checked ?? false;
        const fields = [...row.querySelectorAll('[data-mark-input]')];
        fields.forEach((field) => { field.disabled = absent; });
        if (absent) { totalCell.textContent = 'AB'; return; }
        const values = fields.map((field) => field.value.trim());
        if (values.some((value) => value === '')) { totalCell.textContent = '—'; return; }
        const numbers = fields.map((field) => Number(field.value));
        if (numbers.some((value, index) => !Number.isFinite(value) || value < 0 || value > maximum(fields[index]))) { totalCell.textContent = 'Check marks'; return; }
        const total = numbers.reduce((sum, value) => sum + value, 0);
        totalCell.textContent = Number.isInteger(total) ? String(total) : total.toFixed(2).replace(/0+$/, '').replace(/\.$/, '');
    };

    rows.forEach((row, rowIndex) => {
        row.querySelectorAll('[data-mark-input]').forEach((field) => {
            field.addEventListener('input', () => {
                dirty = marksWorkspaceDirty = true;
                state.textContent = 'Unsaved changes';
                const value = field.value.trim();
                const valid = value === '' || (/^\d{1,4}(?:\.\d{0,2})?$/.test(value) && Number(value) <= maximum(field));
                field.setAttribute('aria-invalid', String(!valid));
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
        const absentValue = row.querySelector('input[type="hidden"][name$="[is_absent]"]');
        if (absentToggle && absentValue) absentValue.value = absentToggle.checked ? '1' : '0';
        absentToggle?.addEventListener('change', (event) => {
            const hidden = row.querySelector('input[type="hidden"][name$="[is_absent]"]');
            if (hidden) hidden.value = event.currentTarget.checked ? '1' : '0';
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
                if (row.querySelector('[data-mark-absent]')?.checked) return [];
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
