document.querySelectorAll('[data-assessment-setup-form]').forEach((form) => {
    const button = form.querySelector('button[type="submit"], button:not([type])');
    form.addEventListener('submit', (event) => {
        if (form.dataset.submitting) { event.preventDefault(); return; }
        form.dataset.submitting = 'true';
        button.disabled = true;
    });
    window.addEventListener('pageshow', () => { delete form.dataset.submitting; button.disabled = false; });
});

const editor = document.querySelector('[data-assessment-editor]');
if (editor) {
    const scope = editor.querySelector('[data-assessment-scope]');
    const form = editor.querySelector('[data-assessment-form]');
    const body = editor.querySelector('[data-assessment-subjects]');
    const fields = JSON.parse(editor.dataset.fields);
    const save = editor.querySelector('[data-assessment-save]');
    const error = editor.querySelector('[data-assessment-error]');
    const theoryFields = ['ut1_max_marks', 'half_yearly_max_marks', 'ut2_max_marks', 'session_theory_max_marks'];
    const theoryLimitCents = Math.round(Number(editor.dataset.theoryLimit) * 100);
    const theoryLimit = Number(editor.dataset.theoryLimit);
    let controller;
    let requestId = 0;
    const weightTotal = () => {
        const cents = [...form.querySelectorAll('[data-assessment-weight]')].reduce((sum, input) => sum + Math.round(Number(input.value || 0) * 100), 0);
        const total = editor.querySelector('[data-assessment-weight-total]');
        total.textContent = `Maximum marks total: ${(cents / 100).toFixed(2)} / 300`;
        total.classList.toggle('is-invalid', cents !== 30000);
    };
    const componentTotal = () => {
        const weight = Number(form.querySelector('#round-ut2-weight')?.value || 0);
        const inputs = [...form.querySelectorAll('[data-assessment-component]')];
        const sum = inputs.reduce((total, input) => total + Math.round(Number(input.value || 0) * 100), 0);
        const expected = Math.round(weight * 100);
        const status = editor.querySelector('[data-assessment-component-total]');
        if (!status) return;
        status.textContent = `Components total ${(sum / 100).toFixed(2)} / ${weight}`;
        status.classList.toggle('is-invalid', sum !== expected);
        inputs.forEach((input) => input.setCustomValidity(sum !== expected ? `Notebook, oral and written marks must total ${weight}.` : ''));
    };
    form.addEventListener('input', (event) => {
        if (event.target.matches('[data-assessment-weight]')) weightTotal();
        if (event.target.matches('[data-assessment-weight], [data-assessment-component]')) componentTotal();
    });
    weightTotal();
    componentTotal();
    const renderSubjects = (subjects) => {
        body.replaceChildren();
        subjects.forEach((row, index) => {
            const tr = document.createElement('tr'), th = document.createElement('th'); th.scope = 'row';
            const name = document.createElement('span'); name.textContent = row.subject_name;
            const id = document.createElement('input'); id.type = 'hidden'; id.name = `subjects[${index}][class_subject_id]`; id.value = row.class_subject_id;
            th.append(name, id); tr.append(th);
            for (const [field, label] of Object.entries(fields)) {
                const td = document.createElement('td'); td.dataset.label = label;
                const input = document.createElement('input'); input.type = 'number'; input.name = `subjects[${index}][${field}]`;
                input.setAttribute('aria-label', `${row.subject_name} · ${label}`); input.step = '0.01'; input.max = '9999.99';
                input.min = ['session_practical_max_marks', 'passing_marks'].includes(field) ? '0' : '0.01'; input.placeholder = 'Pending'; input.value = row[field] ?? '';
                td.append(input); tr.append(td);
            }
            const totalCell = document.createElement('td'); totalCell.dataset.label = 'Total theory (max 300)';
            const total = document.createElement('strong'); total.dataset.theoryTotal = ''; total.textContent = `0 / ${theoryLimit}`;
            totalCell.append(total); tr.append(totalCell);
            body.append(tr);
        });
        updateTheoryTotals();
        editor.querySelector('[data-assessment-subject-count]').textContent = `${subjects.length} subjects`;
        editor.querySelector('[data-assessment-no-subjects]').hidden = subjects.length !== 0;
        editor.querySelector('[data-assessment-matrix]').hidden = subjects.length === 0;
    };
    const updateTheoryTotals = () => {
        body.querySelectorAll('tr').forEach((row) => {
            const inputs = theoryFields.map((field) => row.querySelector(`input[name$="[${field}]"]`)).filter(Boolean);
            const cents = inputs.reduce((sum, input) => sum + Math.round(Number(input.value || 0) * 100), 0);
            const total = row.querySelector('[data-theory-total]');
            total.textContent = `${(cents / 100).toFixed(2).replace(/\.00$/, '')} / ${theoryLimit}`;
            total.classList.toggle('is-invalid', cents > theoryLimitCents);
            inputs.forEach((input) => input.setCustomValidity(cents > theoryLimitCents ? `Theory maximum marks across all four rounds cannot exceed ${theoryLimit}.` : ''));
        });
    };
    form.addEventListener('input', (event) => { if (event.target.name?.startsWith('subjects[')) updateTheoryTotals(); });
    updateTheoryTotals();
    if (scope) {
        const load = async () => {
            controller?.abort(); controller = new AbortController(); const current = ++requestId;
            const year = scope.elements.academic_year_id.value, schoolClass = scope.elements.class_id.value;
            save.disabled = true; editor.dataset.subjectsReady = 'false'; error.hidden = true;
            editor.querySelector('[data-assessment-existing]').hidden = true;
            if (!year || !schoolClass) { renderSubjects([]); editor.querySelector('[data-assessment-loading]').hidden = true; return; }
            editor.querySelector('[data-assessment-loading]').hidden = false;
            try {
                const url = new URL(editor.dataset.optionsUrl, location.href); url.searchParams.set('academic_year_id', year); url.searchParams.set('class_id', schoolClass);
                const response = await fetch(url, {headers: {Accept: 'application/json'}, credentials: 'same-origin', signal: controller.signal, cache: 'no-store'});
                if (!response.ok || response.redirected) throw new Error('Subjects could not be loaded. Check the selected year and class, then choose Load subjects to try again.');
                const data = await response.json();
                if (current !== requestId) return;
                renderSubjects(data.subjects);
                form.elements.academic_year_id.value = data.year_id; form.elements.class_id.value = data.class_id;
                form.querySelectorAll('input[type="date"]').forEach((input) => { input.min = data.start_date; input.max = data.end_date; });
                if (data.existing_url) {
                    editor.querySelector('[data-assessment-existing]').hidden = false;
                    editor.querySelector('[data-assessment-existing-link]').href = data.existing_url;
                } else if (data.subjects.length) { editor.dataset.subjectsReady = 'true'; save.disabled = false; }
            } catch (failure) {
                if (failure.name === 'AbortError' || current !== requestId) return;
                renderSubjects([]); error.textContent = 'Subjects could not be loaded. Check the year and class, then choose Load subjects to try again.'; error.hidden = false;
            } finally {
                if (current === requestId) editor.querySelector('[data-assessment-loading]').hidden = true;
            }
        };
        scope.addEventListener('change', (event) => {
            if (event.target.name === 'class_id') form.elements.grade_level.value = '';
            load();
        });
        scope.addEventListener('submit', (event) => { event.preventDefault(); load(); });
    }
    form.addEventListener('submit', (event) => {
        if (editor.dataset.subjectsReady !== 'true' || form.dataset.submitting) { event.preventDefault(); return; }
        form.dataset.submitting = 'true'; save.disabled = true; save.querySelector('span').textContent = 'Saving draft…';
    });
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;
        delete form.dataset.submitting; save.disabled = editor.dataset.subjectsReady !== 'true'; save.querySelector('span').textContent = 'Save draft plan';
    });
}
