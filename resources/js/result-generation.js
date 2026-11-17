const generationDialog = document.querySelector('[data-result-generation-dialog]');
if (generationDialog && typeof generationDialog.showModal === 'function') {
    document.querySelector('[data-result-generation-open]')?.addEventListener('click', (event) => {
        event.preventDefault();
        generationDialog.showModal();
    });
    generationDialog.querySelectorAll('[data-result-generation-close]').forEach((button) => {
        button.addEventListener('click', () => generationDialog.close());
    });
    if (generationDialog.dataset.reopen === 'true') generationDialog.showModal();
}

document.querySelectorAll('[data-result-generation-form]').forEach((form) => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('[type="submit"]');
        button.disabled = true;
        button.textContent = 'Generating…';
    });
});
