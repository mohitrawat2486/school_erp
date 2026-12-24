for (const type of ['employee', 'teacher']) {
    const selector = (part) => `[data-${type}-preview-${part}]`;
    const dialog = document.querySelector(selector('dialog'));
    if (!dialog || typeof dialog.showModal !== 'function') continue;
    const workspace = dialog.parentElement;
    const body = dialog.querySelector(selector('body'));
    const actions = dialog.querySelector(selector('footer-actions'));
    const heading = dialog.querySelector('h2');
    let trigger;
    let controller;

    const load = async () => {
        controller?.abort();
        const pending = new AbortController();
        controller = pending;
        actions.replaceChildren();
        actions.hidden = true;
        body.scrollTop = 0;
        body.setAttribute('aria-busy', 'true');
        body.replaceChildren(dialog.querySelector(selector('loading')).content.cloneNode(true));
        let message;
        try {
            const response = await fetch(trigger.getAttribute(`data-${type}-preview-url`), {
                headers: {Accept: 'text/html'}, mode: 'same-origin', cache: 'no-store', signal: pending.signal,
            });
            if (response.status === 401 || (response.redirected && new URL(response.url).pathname.endsWith('/login'))) {
                message = 'Your session has expired. Reload this page and sign in again.';
            } else if (response.status === 403) {
                message = 'You do not have permission to view this record.';
            } else if (response.status === 404) {
                message = 'This record is unavailable. Refresh the list and try again.';
            }
            if (message || !response.ok) throw new Error('Profile unavailable');
            const fragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            const content = fragment.querySelector(selector('content'));
            if (!content) throw new Error('Profile unavailable');
            if (pending.signal.aborted || !dialog.open) return;
            const profileActions = content.querySelector(selector('actions'));
            if (profileActions) {
                actions.replaceChildren(...profileActions.children);
                profileActions.remove();
            }
            actions.hidden = actions.childElementCount === 0;
            body.replaceChildren(content);
        } catch {
            if (pending.signal.aborted || !dialog.open) return;
            const alert = dialog.querySelector(selector('error')).content.cloneNode(true);
            if (message) alert.querySelector('p').textContent = message;
            body.replaceChildren(alert);
        } finally {
            if (controller === pending) body.setAttribute('aria-busy', 'false');
        }
    };

    // Delegation keeps View working when pagination or filters replace the rows.
    workspace.addEventListener('click', (event) => {
        const link = event.target.closest(`a${selector('url')}`);
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        trigger = link;
        dialog.showModal();
        document.documentElement.classList.add(`${type}-preview-open`);
        heading.focus();
        load();
    });
    dialog.addEventListener('click', (event) => {
        if (event.target.closest(selector('close'))) dialog.close();
        if (event.target.closest(selector('retry'))) {
            heading.focus();
            load();
        }
        if (event.target === dialog) {
            const bounds = dialog.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
        }
    });
    dialog.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') return;
        const focusable = [...dialog.querySelectorAll('a[href], button:not([disabled]), summary, [tabindex="0"]')]
            .filter((element) => element.getClientRects().length);
        const first = focusable[0], last = focusable.at(-1);
        if (event.shiftKey && (document.activeElement === first || document.activeElement === heading)) {
            event.preventDefault(); last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault(); first.focus();
        }
    });
    dialog.addEventListener('close', () => {
        controller?.abort();
        body.replaceChildren();
        actions.replaceChildren();
        actions.hidden = true;
        body.setAttribute('aria-busy', 'false');
        document.documentElement.classList.remove(`${type}-preview-open`);
        const returnTo = trigger?.isConnected ? trigger
            : [...workspace.querySelectorAll(selector('url'))].find((link) => link.href === trigger?.href);
        (returnTo || workspace.querySelector('#q:not(:disabled), .dt-search input, [data-list-table] button'))?.focus();
    });
}
