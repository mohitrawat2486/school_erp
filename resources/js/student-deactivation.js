document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-student-deactivate-open], [data-deactivate-open]');
    if (trigger) {
        const dialog = document.getElementById(trigger.dataset.studentDeactivateOpen ?? trigger.dataset.deactivateOpen);
        if (dialog && !dialog.open) dialog.showModal();
        return;
    }

    const close = event.target.closest('[data-student-deactivate-close], [data-deactivate-close]');
    if (close) close.closest('dialog').close();
});
