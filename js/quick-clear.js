(function (config) {
    'use strict';
    if (!config || !window.fetch || !window.URLSearchParams || !window.AbortController) return;
    const widget = document.querySelector('.er-quick-clear button');
    const targets = new Map();
    let busy = false, timeout, notice;
    function tell(message, error) {
        if (!notice) {
            notice = document.createElement('div');
            notice.className = 'er-clear-notice';
            notice.setAttribute('role', 'status');
            document.body.appendChild(notice);
        }
        clearTimeout(timeout);
        notice.hidden = false;
        notice.classList.toggle('is-error', error);
        notice.textContent = message;
        timeout = setTimeout(() => { notice.hidden = true; }, error ? 8500 : 4000);
    }
    function resetTotals(since) {
        document.querySelectorAll('[data-er-window]').forEach(item => { item.textContent = config.window; });
        document.querySelectorAll('[data-er-clear-marker]').forEach(line => {
            line.setAttribute('x1','527');
            line.setAttribute('x2','527');
            line.setAttribute('visibility','visible');
        });
        document.querySelectorAll('.er-pulse .redis').forEach(card => {
            card.querySelectorAll('.nums dd').forEach((item, i) => { item.textContent = i ? config.zero : '—'; });
            card.querySelectorAll('[data-er-rate-detail],[data-er-sample-message]').forEach(item => { item.hidden = true; });
            card.classList.add('waiting');
        });
        document.querySelectorAll('[data-er-metric]').forEach(item => {
            item.textContent = item.dataset.erMetric === 'rate' ? '—' : config.zero;
        });
        document.querySelectorAll('[data-er-since]').forEach(item => {
            item.textContent = since;
            item.hidden = false;
        });
    }
    let restore;
    async function clear(target, button, confirmed) {
        if (busy) return;
        if (target === 'objects' && config.network && !confirmed && !window.confirm(config.network)) return;
        busy = true;
        const quick = button === widget;
        if (quick) {
            clearTimeout(restore);
            button.textContent = config.busy;
        }
        targets.forEach((kind, el) => {
            el.setAttribute('aria-busy', 'true');
            if (el.tagName === 'BUTTON') el.disabled = true;
        });
        const abort = new AbortController();
        const timer = setTimeout(() => abort.abort(), 20000);
        let success = false;
        try {
            const response = await fetch(config.url, {
                method: 'POST', credentials: 'same-origin', signal: abort.signal, cache: 'no-store',
                body: new URLSearchParams({action:'edge_relay_quick_clear', target, _ajax_nonce:config[target], confirm:'yes'})
            });
            const result = await response.json();
            if (!response.ok || !result || result.success !== true || !result.data || !result.data.message) {
                tell(result && typeof result.data === 'string' ? result.data : config.error, true);
                return;
            }
            success = true;
            if (target === 'objects') {
                resetTotals(result.data.since);
            } else {
                document.querySelectorAll('[data-er-page-label]').forEach(el => { el.textContent = config.emptyPages; });
                document.querySelectorAll('[data-er-page-count]').forEach(el => { el.textContent = config.zero; });
            }
            tell(result.data.message, false);
        } catch (error) {
            tell(config.error, true);
        } finally {
            clearTimeout(timer);
            busy = false;
            targets.forEach((kind, el) => {
                el.removeAttribute('aria-busy');
                if (el.tagName === 'BUTTON') el.disabled = false;
            });
            if (quick) {
                button.textContent = success ? '✓ ' + config.done : initial;
                if (success) restore = setTimeout(() => { button.textContent = initial; }, 3000);
            }
        }
    }
    const initial = widget && widget.textContent;
    function bind() {
        ['page', 'objects'].forEach(kind => {
            const id = kind === 'page' ? 'local' : 'objects';
            const link = document.querySelector('#wp-admin-bar-edge-relay-' + id + '-clear > a');
            if (!link || !config[kind] || targets.has(link)) return;
            targets.set(link, kind);
            link.addEventListener('click', event => {
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                clear(kind, link, false);
            });
        });
        if (!config.objects) return;
        document.querySelectorAll('.er-quick-clear, .erd-toolbar form, .ero form.ero-form').forEach(form => {
            const action = form.elements.namedItem('action');
            const operation = form.elements.namedItem('op');
            if (!action || (action.value !== 'er_dashboard_clear_objects' &&
                !(action.value === 'er_objects' && operation && operation.value === 'clear'))) return;
            const button = form.querySelector('button[type=submit]');
            if (!button || targets.has(button)) return;
            targets.set(button, 'objects');
            form.addEventListener('submit', event => {
                event.preventDefault();
                const checkbox = form.elements.namedItem('confirm');
                if (checkbox && !checkbox.checked) return;
                clear('objects', button, Boolean(checkbox));
                if (checkbox) checkbox.checked = false;
            });
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bind);
    else bind();
})(window.edgeRelayClear);
