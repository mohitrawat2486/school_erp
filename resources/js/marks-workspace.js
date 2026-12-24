const contextForm = document.querySelector('[data-marks-context-form]');
let marksWorkspaceDirty = false;
const marksDialog = document.querySelector('[data-marks-dialog]');
const marksDialogTitle = marksDialog?.querySelector('[data-dialog-title]');
const marksDialogMessage = marksDialog?.querySelector('[data-dialog-message]');
const marksDialogConfirm = marksDialog?.querySelector('[data-dialog-confirm]');
const marksDialogCancel = marksDialog?.querySelector('[data-dialog-cancel]');
const confirmedForms = new WeakSet();

const showMarksDialog = ({title, message, confirmLabel = 'Continue', cancelLabel = 'Cancel', alertOnly = false}) => new Promise((resolve) => {
    if (!marksDialog) { resolve(false); return; }
    marksDialogTitle.textContent = title;
    marksDialogMessage.textContent = message;
    marksDialogConfirm.textContent = confirmLabel;
    marksDialogCancel.textContent = cancelLabel;
    marksDialogCancel.hidden = alertOnly;
    marksDialog.returnValue = '';
    marksDialog.addEventListener('close', () => resolve(marksDialog.returnValue === 'confirm'), {once: true});
    marksDialog.showModal();
    marksDialogConfirm.focus();
});

const confirmMarksForm = (form, event, options) => {
    if (confirmedForms.has(form)) { confirmedForms.delete(form); return; }
    event.preventDefault();
    showMarksDialog(options).then((confirmed) => {
        if (!confirmed) return;
        confirmedForms.add(form);
        form.requestSubmit(event.submitter ?? undefined);
    });
};

marksDialogConfirm?.addEventListener('click', () => marksDialog.close('confirm'));
marksDialogCancel?.addEventListener('click', () => marksDialog.close('cancel'));
marksDialog?.addEventListener('click', (event) => { if (event.target === marksDialog) marksDialog.close('cancel'); });

if (contextForm) {
    const selects = [...contextForm.querySelectorAll('[data-context-select]')];
    const previous = new Map(selects.map((select) => [select, select.value]));
    const descendants = {year: ['class', 'section', 'assessment'], class: ['section', 'assessment'], section: [], assessment: []};

    selects.forEach((select) => select.addEventListener('change', async () => {
        const selectedValue = select.value;
        if (marksWorkspaceDirty) {
            select.value = previous.get(select);
            const leave = await showMarksDialog({title:'Discard unsaved marks?',message:'Your grid has unsaved changes. Leave this assessment without saving them?',confirmLabel:'Discard changes'});
            if (!leave) return;
            select.value = selectedValue;
        }
        marksWorkspaceDirty = false;
        const level = select.dataset.level;
        selects.filter((item) => descendants[level].includes(item.dataset.level)).forEach((item) => { item.value = ''; });
        contextForm.querySelector('input[name="exam_subject_id"]')?.remove();
        contextForm.requestSubmit();
    }));
}

const form = document.querySelector('[data-marks-workspace-form]:not(.marks-grid-form)');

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
        if (!fields.length) return;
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
        const count = form.querySelectorAll('[data-mark-input][aria-invalid="true"]:not(:disabled)').length;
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

}

window.addEventListener('beforeunload', (event) => {
    if (!marksWorkspaceDirty) return;
    event.preventDefault();
    event.returnValue = '';
});

let syncBulkToolbar = () => {};

const bulkForm = document.querySelector('[data-bulk-marks-form]');

document.querySelector('[data-subject-grading]')?.addEventListener('submit', (event) => {
    if (!marksWorkspaceDirty) return;
    event.preventDefault();
    showMarksDialog({title: 'Save your entries first', message: 'Save your draft before changing the grading method.', confirmLabel: 'Got it', alertOnly: true});
});

const gridForm = document.querySelector('.marks-grid-form');
if (gridForm) {
    const updateGridSubject = (rowIndex, subjectId, rowElement = null) => {
        const row = rowElement ?? gridForm.querySelectorAll('tbody tr')[Number(rowIndex)];
        const cell = row?.querySelector(`[data-mark-total][data-grid-subject="${subjectId}"]`);
        const fields = [...(row?.querySelectorAll(`[data-mark-input][data-grid-subject="${subjectId}"]`) ?? [])];
        const absent = cell?.querySelector(`[data-grid-absent="${subjectId}"]`);
        const ne = cell?.querySelector(`[data-grid-ne="${subjectId}"]`);
        fields.forEach((field) => { field.disabled = !!(absent?.checked || ne?.checked); });
        const hiddenAbsent = cell?.querySelector(`[data-grid-absent-value="${subjectId}"]`);
        const hiddenNe = cell?.querySelector(`[data-grid-ne-value="${subjectId}"]`);
        if (hiddenAbsent) hiddenAbsent.value = absent?.checked ? '1' : '0';
        if (hiddenNe) hiddenNe.value = ne?.checked ? '1' : '0';
        if (!cell) return;
        if (absent?.checked) { cell.firstChild.textContent = 'AB'; return; }
        if (ne?.checked) { cell.firstChild.textContent = 'NE'; return; }
        const vals = fields.map((field) => field.value.trim());
        if (vals.some((value) => value === '')) { cell.firstChild.textContent = '—'; return; }
        if (fields[0]?.hasAttribute('data-grade-input')) { cell.firstChild.textContent = 'Graded'; return; }
        const numbers = fields.map((field) => Number(field.value));
        if (numbers.some((value, i) => !Number.isFinite(value) || value < 0 || value > Number(fields[i].dataset.max))) { cell.firstChild.textContent = 'Check marks'; return; }
        const total = numbers.reduce((sum, n) => sum + n, 0);
        cell.firstChild.textContent = Number.isInteger(total) ? String(total) : total.toFixed(2).replace(/0+$/, '').replace(/\.$/, '');
    };
    gridForm.querySelectorAll('[data-mark-input]').forEach((field) => {
        // Initialize totals and absence controls once per student and subject.
        if (field.closest('td').nextElementSibling?.hasAttribute('data-mark-total')) {
            updateGridSubject(field.dataset.gridIndex, field.dataset.gridSubject, field.closest('tr'));
        }
        field.addEventListener('input', () => {
            marksWorkspaceDirty = true;
            const value = field.value.trim();
            const valid = field.hasAttribute('data-grade-input') || value === '' || (/^\d{1,4}(?:\.\d{0,2})?$/.test(value) && Number(value) <= Number(field.dataset.max));
            field.setAttribute('aria-invalid', String(!valid));
            const feedback = field.parentElement.querySelector('[data-field-feedback]');
            if (feedback) { feedback.hidden = valid; feedback.textContent = valid ? '' : `Enter a mark from 0 to ${field.dataset.max}, with up to 2 decimals.`; }
            const state = gridForm.querySelector('[data-save-state]');
            if (state) state.textContent = 'Unsaved changes';
            updateGridSubject(field.dataset.gridIndex, field.dataset.gridSubject);
        });
        field.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter') return;
            event.preventDefault();
            const target = gridForm.querySelector(`[data-mark-input][data-grid-subject="${field.dataset.gridSubject}"][data-grid-index="${Number(field.dataset.gridIndex) + 1}"][data-component="${field.dataset.component}"]`);
            target?.focus();
        });
    });
    gridForm.querySelectorAll('[data-grid-absent],[data-grid-ne]').forEach((toggle) => toggle.addEventListener('change', () => {
        const subjectId = toggle.dataset.gridAbsent ?? toggle.dataset.gridNe;
        const cell = toggle.closest('[data-mark-total]');
        const sibling = cell?.querySelector(toggle.hasAttribute('data-grid-absent') ? `[data-grid-ne="${subjectId}"]` : `[data-grid-absent="${subjectId}"]`);
        if (toggle.checked && sibling) sibling.checked = false;
        marksWorkspaceDirty = true;
        const state = gridForm.querySelector('[data-save-state]');
        if (state) state.textContent = 'Unsaved changes';
        updateGridSubject(null, subjectId, toggle.closest('tr'));
    }));
    gridForm.addEventListener('submit', (event) => {
        const invalid = gridForm.querySelector('[data-mark-input][aria-invalid="true"]:not(:disabled)');
        if (invalid) { event.preventDefault(); invalid.focus(); return; }
        if (event.submitter?.value === 'submit') {
            const incomplete = [...gridForm.querySelectorAll('[data-mark-input]')].find((field) => !field.disabled && !field.value.trim());
            if (incomplete) {
                event.preventDefault();
                showMarksDialog({title:'Marks still need attention',message:'Complete every subject mark, or mark the student absent or not evaluated, before submitting.',confirmLabel:'Got it',alertOnly:true}).then(() => incomplete.focus());
                return;
            }
        }
        marksWorkspaceDirty = false;
        const state = gridForm.querySelector('[data-save-state]');
        if (state) state.textContent = 'Saving all subjects…';
    });
}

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
        const verb = action === 'lock' ? 'lock' : 'unlock';
        confirmMarksForm(bulkForm, event, {title:`${verb === 'lock' ? 'Lock' : 'Unlock'} selected marks?`,message:`${verb === 'lock' ? 'Lock' : 'Unlock'} ${selected.length} selected mark${selected.length === 1 ? '' : 's'} across this assessment?${action === 'unlock' ? ' They will return to draft for correction.' : ''}`,confirmLabel:action === 'lock' ? 'Lock marks' : 'Unlock marks'});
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
    confirmMarksForm(verifyForm, event, {title:'Verify all subject marks?',message:'This verifies submitted marks for every subject and student in the selected section.',confirmLabel:'Verify all marks'});
}));

document.querySelectorAll('.marks-workspace a').forEach((link) => link.addEventListener('click', async (event) => {
    if (!marksWorkspaceDirty || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target === '_blank') return;
    event.preventDefault();
    const leave = await showMarksDialog({title:'Discard unsaved marks?',message:'Your grid has unsaved changes. Leave this page without saving them?',confirmLabel:'Discard changes'});
    if (leave) { marksWorkspaceDirty = false; window.location.assign(link.href); }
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
