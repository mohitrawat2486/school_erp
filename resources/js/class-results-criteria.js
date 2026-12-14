document.querySelectorAll('[data-marksheet-criteria]').forEach((form) => {
    const classSelect = form.querySelector('[data-class-context]');
    const sectionSelect = form.querySelector('[data-section-context]');
    const yearField = form.querySelector('[data-year-id]');
    const examField = form.querySelector('[data-exam-id]');
    const classField = form.querySelector('[data-class-id]');
    const search = form.querySelector('.marksheet-search');
    const allSections = [...(sectionSelect?.querySelectorAll('option[data-context-key]') ?? [])];

    const syncContext = (resetSection = false) => {
        const option = classSelect.selectedOptions[0];
        const key = option?.value ?? '';
        yearField.value = option?.dataset.academicYear ?? '';
        examField.value = option?.dataset.exam ?? '';
        classField.value = option?.dataset.class ?? '';
        allSections.forEach((section) => {
            const available = Boolean(key) && section.dataset.contextKey === key;
            section.hidden = !available;
            section.disabled = !available;
        });
        sectionSelect.disabled = !key;
        if (resetSection || !key || !allSections.some((section) => section.value === sectionSelect.value && !section.disabled)) {
            sectionSelect.value = '';
        }
        search.disabled = !key;
    };

    classSelect.addEventListener('change', () => syncContext(true));
    syncContext(false);
});
