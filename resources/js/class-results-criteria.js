document.querySelectorAll('[data-marksheet-criteria]').forEach((form) => {
    const type = form.querySelector('[data-report-type]');
    const classes = form.querySelector('[data-class-context]');
    const sections = form.querySelector('[data-section-context]');
    const search = form.querySelector('.marksheet-search');
    const exams = form.querySelector('[data-exams]');
    const all = exams.querySelector('[data-all-exams]');
    const choices = [...exams.querySelectorAll('[name="exam_ids[]"]')];
    const sectionOptions = [...sections.querySelectorAll('[data-context-key]')];
    const combined = () => type.value === 'consolidated';

    function syncExams() {
        const key = classes.value;
        const available = choices.filter(box => {
            const offered = combined() && box.parentElement.dataset.groupKey === key &&
                (!sections.value || sectionOptions.some(option => option.dataset.groupKey === key &&
                    option.dataset.exam === box.value && option.value === sections.value));
            box.parentElement.hidden = box.disabled = !offered;
            if (!offered) box.checked = false;
            return offered;
        });
        const count = available.filter(box => box.checked).length;
        all.disabled = available.length < 2;
        all.checked = count > 0 && count === available.length;
        all.indeterminate = count > 0 && !all.checked;
        exams.querySelector('[data-exam-count]').textContent = !key ? 'Choose a class to see published examinations.'
            : available.length < 2 ? 'This selection needs at least two published examinations.'
            : count + ' of ' + available.length + ' selected · Choose at least two examinations.';
        search.disabled = !key || (combined() && count < 2);
    }

    function syncContext(reset = false) {
        const option = classes.selectedOptions[0];
        const sectionId = reset ? '' : sections.value;
        form.querySelector('[data-year-id]').value = option?.dataset.academicYear ?? '';
        form.querySelector('[data-exam-id]').value = option?.dataset.exam ?? '';
        form.querySelector('[data-class-id]').value = option?.dataset.class ?? '';
        const seen = new Set();
        sections.selectedIndex = 0;
        sectionOptions.forEach(section => {
            const key = combined() ? section.dataset.groupKey : section.dataset.contextKey;
            const available = key === classes.value && !seen.has(section.value);
            section.hidden = section.disabled = !available;
            if (available) {
                seen.add(section.value);
                if (section.value === sectionId) section.selected = true;
            }
        });
        sections.disabled = !classes.value;
        syncExams();
    }

    function syncType() {
        const previous = classes.selectedOptions[0];
        const group = previous?.dataset.academicYear + '-' + previous?.dataset.class;
        for (const option of classes.options) {
            if (option.value) option.hidden = option.disabled = option.hasAttribute('data-group') !== combined();
        }
        if (previous?.disabled) classes.value = combined() ? group : '';
        classes.name = combined() ? '' : 'context_key';
        exams.hidden = exams.disabled = !combined();
        search.querySelector('span').textContent = combined() ? 'Generate' : 'Search';
        syncContext();
    }

    type.addEventListener('change', syncType);
    classes.addEventListener('change', () => syncContext(true));
    sections.addEventListener('change', syncExams);
    exams.addEventListener('change', event => {
        if (event.target === all) choices.forEach(box => { if (!box.disabled) box.checked = all.checked; });
        syncExams();
    });
    syncType();
});
