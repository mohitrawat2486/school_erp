const workspace = document.querySelector('[data-term-workspace]');
if (workspace && typeof HTMLDialogElement !== 'undefined' && typeof HTMLDialogElement.prototype.showModal === 'function') {
    let trigger;
    const setDirectory = (form) => {
        form.querySelectorAll('[data-term-directory-field]').forEach((field) => field.remove());
        const values = new URLSearchParams(location.search);
        for (const field of workspace.querySelector('form[data-list-filters]').elements) {
            if (field.name && !field.disabled) values.set(field.name, field.value);
        }
        if (!values.has('page')) values.set('page', '1');
        for (const [name, value] of values) {
            if (!/^(q|status|academic_year_id|page|tables\[page\]\[(search|length)\])$/.test(name)) continue;
            const input = document.createElement('input'); input.type = 'hidden';
            input.name = `directory${name.match(/[^\[\]]+/g).map((part) => `[${part}]`).join('')}`;
            input.value = value; input.dataset.termDirectoryField = ''; form.append(input);
        }
    };
    const open = (mode, data = {}, source = null) => {
        const dialog = workspace.querySelector(`[data-term-dialog="${mode === 'status' ? 'status' : 'editor'}"]`);
        if (!dialog) return;
        trigger = source;
        const form = dialog.querySelector('form');
        form.elements._term_mode.value = mode;
        form.elements._term_id.value = data.id || '';
        if (mode === 'status') {
            const deactivating = data.status === 'ACTIVE';
            dialog.querySelector('[data-term-heading]').textContent = deactivating ? 'Deactivate exam term?' : 'Activate exam term?';
            dialog.querySelector('[data-term-status-name]').textContent = data.name;
            dialog.querySelector('[data-term-year-label]').textContent = data.year;
            dialog.querySelector('[data-term-status-message]').textContent = deactivating
                ? 'This term will no longer be available for new class exams. Existing exams and results will be kept.'
                : 'This term will be available for new class exams again.';
            dialog.querySelector('[data-term-submit]').textContent = deactivating ? 'Deactivate term' : 'Activate term';
            form.action = data.status_url;
        } else {
            const creating = mode === 'create';
            dialog.querySelector('[data-term-heading]').textContent = creating ? 'Add exam term' : 'Rename exam term';
            dialog.querySelector('[data-term-submit]').textContent = creating ? 'Create term' : 'Save name';
            dialog.querySelector('[data-term-year-picker]').hidden = !creating;
            dialog.querySelector('[data-term-year-fixed]').hidden = creating;
            dialog.querySelector('[data-term-suggestions]').hidden = !creating;
            form.elements.academic_year_id.disabled = !creating;
            form.elements._method.disabled = creating;
            form.action = creating ? form.dataset.createUrl : data.update_url;
            form.elements.name.value = data.name || '';
            if (creating) {
                const year = form.elements.academic_year_id;
                const selected = data.year_id ?? workspace.querySelector('#term-year-filter').value;
                year.value = [...year.options].some((option) => option.value === String(selected) && option.value) ? selected : year.dataset.defaultYear;
            } else dialog.querySelector('[data-term-year-label]').textContent = data.year;
        }
        setDirectory(form);
        dialog.showModal(); document.documentElement.classList.add('term-dialog-open');
        (mode === 'status' ? dialog.querySelector('[data-term-heading]') : form.elements.name).focus();
    };
    workspace.addEventListener('click', (event) => {
        const source = event.target.closest('[data-term-open]');
        if (source && event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
            event.preventDefault(); open(source.dataset.termOpen, source.dataset.term ? JSON.parse(source.dataset.term) : {}, source);
        }
        const suggestion = event.target.closest('[data-term-name]');
        if (suggestion) { const input = suggestion.closest('form').elements.name; input.value = suggestion.dataset.termName; input.focus(); }
        if (event.target.closest('[data-term-close]')) event.target.closest('dialog').close();
    });
    workspace.querySelectorAll('[data-term-dialog]').forEach((dialog) => {
        dialog.addEventListener('click', (event) => {
            if (event.target !== dialog) return;
            const box = dialog.getBoundingClientRect();
            if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) dialog.close();
        });
        dialog.addEventListener('keydown', (event) => {
            if (event.key !== 'Tab') return;
            const fields = [...dialog.querySelectorAll('button:not(:disabled), input:not(:disabled):not([type="hidden"]), select:not(:disabled), a[href]')].filter((field) => field.getClientRects().length);
            const first = fields[0], last = fields.at(-1);
            if (event.shiftKey && (document.activeElement === first || document.activeElement === dialog.querySelector('h2'))) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        });
        dialog.addEventListener('close', () => {
            document.documentElement.classList.remove('term-dialog-open');
            (trigger?.isConnected ? trigger : workspace.querySelector('#term-search'))?.focus();
        });
        dialog.querySelector('form').addEventListener('submit', (event) => {
            if (event.target.dataset.submitting) { event.preventDefault(); return; }
            event.target.dataset.submitting = 'true'; dialog.querySelector('[data-term-submit]').textContent = 'Saving…';
        });
    });
    const reopen = workspace.querySelector('[data-term-reopen]');
    if (reopen) { const data = JSON.parse(reopen.dataset.termReopen); open(data.mode, data); }
}
