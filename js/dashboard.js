(() => {
    'use strict';
    const root = document.querySelector('.er-general');
    const toolbar = root && root.querySelector('.erd-toolbar');
    if (!toolbar) return;

    // The same markup works as ordinary disclosure panels without scripting.
    root.addEventListener('click', (e) => {
        const summary = e.target.closest('.erd-pop > summary');
        if (!summary || !window.HTMLDialogElement || !HTMLDialogElement.prototype.showModal) return;
        const panel = summary.parentElement;
        const content = panel.querySelector('.erd-body');
        if (!content) return;
        e.preventDefault();
        const box = document.createElement('dialog');
        box.className = 'erd-dialog';
        box.setAttribute('aria-label',content.querySelector('h3').textContent);
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'erd-close';
        close.setAttribute('aria-label', toolbar.dataset.close);
        close.textContent = '×';
        close.addEventListener('click', () => box.close());
        panel.open = true;
        box.append(close, content);
        panel.append(box);
        box.addEventListener('close', () => {
            content.querySelectorAll('form').forEach(form => form.reset());
            panel.append(content);
            panel.open = false;
            box.remove();
            summary.focus();
        }, {once:true});
        box.showModal();
    });
    const alerts = root.querySelector('[data-ersp-options]');
    const preferences = root.querySelector('.ersp-dashboard .erd-pop > summary');
    if (alerts && preferences && window.HTMLDialogElement && HTMLDialogElement.prototype.showModal) {
        alerts.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            preferences.click();
            const mail = root.querySelector('.ersp-dashboard dialog[open] select[name="mail"]');
            if (mail) mail.focus();
        });
    }
    const record = root.querySelector('input[name="monitor"]');
    const protect = root.querySelector('input[name="autoblock"]');
    if (record && protect) {
        record.addEventListener('change', () => { if (!record.checked) protect.checked = false; });
        protect.addEventListener('change', () => { if (protect.checked) record.checked = true; });
    }

    const status = root.querySelector('[data-counts]');
    if (!status || !window.ajaxurl || !window.fetch) return;
    status.firstElementChild.hidden = true;
    status.lastElementChild.hidden = false;
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 25000);
    fetch(window.ajaxurl, {
        method:'POST', credentials:'same-origin', signal:controller.signal,
        body:new URLSearchParams({action:'edge_relay_dashboard_counts', _ajax_nonce:status.dataset.counts})
    }).then(response => response.json()).then(result => {
        if (!result.success || typeof result.data !== 'string') throw new Error();
        // Same capability-checked, escaped server template used for cached results.
        const fragment = document.createRange().createContextualFragment(result.data);
        status.replaceWith(fragment);
    }).catch(() => { status.textContent = status.dataset.error; })
        .finally(() => clearTimeout(timeout));
})();
