(() => {
    'use strict';
    const root = document.querySelector('.edge-relay-suite.er-workspace');
    if (!root) return;
    const mode = root.querySelector('.er-mode');
    const more = root.querySelector('.er-more');
    const hasViewChoices = !!root.querySelector('.er-deep, .er-mode-specific');
    root.querySelectorAll('[data-er-page-review]').forEach(panel => {
        const toggle = panel.closest('form')?.querySelector('input[type="checkbox"][name="page"]');
        const review = panel.querySelector('input[name="er_page_review"]');
        if (!toggle || !review) return;
        const sync = () => {
            panel.hidden = !toggle.checked;
            review.required = toggle.checked;
            if (!toggle.checked) review.checked = false;
        };
        sync();
        toggle.addEventListener('change',sync);
        window.addEventListener('pageshow',sync);
        toggle.form.addEventListener('reset',() => setTimeout(sync,0));
    });
    const prefs = root.querySelector('form[data-er-preferences]');
    const forms = Array.from(root.querySelectorAll('form')).filter(form => (
        form === prefs || form.id === 'er-provider-form' ||
        form.querySelector('#er-login-away, #er-extra-paths, [name="action"][value="ersp_setup_preview"]')
    ));
    const value = field => ['checkbox','radio'].includes(field.type) ? field.checked : field.value;
    const fields = new Map();
    forms.forEach(form => {
        Array.from(form.elements).forEach(field => {
            if (field.name && field.matches('input:not([type="hidden"]):not([type="submit"]),select,textarea')) {
                fields.set(field, value(field));
            }
        });
    });
    const changed = form => Array.from(fields.keys()).filter(field => (!form || field.form === form) && fields.get(field) !== value(field));
    const deepChanged = () => changed().some(field => field.closest('.er-deep'));
    const marker = document.createElement('input');
    marker.type = 'hidden';
    marker.name = 'er_simple';
    if (prefs) prefs.append(marker);
    const tabs = root.querySelector('.er-tabs');
    if (tabs) tabs.append(more);
    else root.querySelector('.er-guided-header').after(more);
    function renderMode(view) {
        const simple = view === 'simple';
        root.classList.toggle('er-simple',simple);
        root.classList.toggle('er-has-deep-edit',simple && deepChanged());
        marker.value = simple && !deepChanged() ? '1' : '0';
        mode.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed',String(b.dataset.view === view)));
        more.hidden = ['general','cdn'].includes(root.dataset.area) || !simple || !root.querySelector('.er-deep');
        mode.hidden = !hasViewChoices;
    }
    function setMode(view) {
        renderMode(view);
        try { localStorage.setItem(root.dataset.viewKey,view); } catch (_) { /* Use this page only. */ }
    }
    let saved = 'simple';
    try {
        const key = root.dataset.viewKey;
        if (root.dataset.resetId && localStorage.getItem(key + '-reset') !== root.dataset.resetId) {
            localStorage.removeItem(key);
            localStorage.setItem(key + '-reset', root.dataset.resetId);
        }
        if (localStorage.getItem(key) === 'advanced') saved = 'advanced';
    } catch (_) { /* Storage is optional. */ }
    renderMode(saved);
    mode.querySelectorAll('button').forEach(b => b.addEventListener('click',() => setMode(b.dataset.view)));
    more.addEventListener('click',() => {
        setMode('advanced');
        const first = root.querySelector('.er-deep a, .er-deep input:not([type=hidden]):not([disabled]), .er-deep textarea, .er-deep select');
        if (first) first.focus();
    });
    if (root.dataset.area === 'general' && location.hash === '#er-quick-setup') {
        const link = root.querySelector('#er-quick-setup');
        if (link) location.replace(link.href);
    }
    if (root.dataset.area === 'general' && location.hash === '#er-reset') {
        const link = root.querySelector('.er-mobile-menu a[href$="-tools"]');
        if (link) location.replace(link.href + '#er-reset');
    }
    if (location.hash === '#er-reset') {
        const panel = root.querySelector('#er-reset details');
        if (panel) panel.open = true;
    }
    const page = root.querySelector('input[name="goals[]"][value="page"]');
    const extra = root.querySelector('#er-extra-paths');
    if (page && extra) {
        const adjust = () => { extra.closest('.er-paths').hidden = !page.checked && !extra.value.trim(); };
        adjust();
        page.addEventListener('change',adjust);
    }
    let submitted = null;
    window.addEventListener('beforeunload',event => {
        if (!changed().some(field => field.form !== submitted)) return;
        event.preventDefault();
        event.returnValue = '';
    });
    document.addEventListener('submit',event => {
        if (event.defaultPrevented) return;
        submitted = event.target;
        setTimeout(() => { submitted = null; },1500);
    });
    window.addEventListener('pageshow',() => { submitted = null; });
    const review = prefs && prefs.querySelector('.er-review');
    const save = prefs && prefs.querySelector('[data-review-text]');
    const saveText = save && save.textContent;
    const discard = prefs && prefs.querySelector('[data-er-discard]');
    function refresh() {
        if (save && save.dataset.restartText) {
            const restart = prefs.elements.warm?.checked && changed(prefs).some(field =>
                ['sources','maps','warm_attachments'].includes(field.name));
            save.textContent = restart ? save.dataset.restartText : saveText;
        }
        if (review) {
            review.hidden = true;
            save.textContent = changed(prefs).length ? save.dataset.reviewText : saveText;
        }
        if (discard) discard.hidden = !changed(prefs).length;
        if (root.classList.contains('er-simple')) {
            const pending = deepChanged();
            root.classList.toggle('er-has-deep-edit',pending);
            marker.value = pending ? '0' : '1';
        }
    }
    forms.forEach(form => {
        form.addEventListener('input',refresh);
        form.addEventListener('change',refresh);
    });
    window.addEventListener('pageshow',refresh);
    if (discard) discard.addEventListener('click',() => {
        prefs.reset();
        for (const [field,initial] of fields) {
            if (field.form !== prefs) continue;
            if (typeof initial === 'boolean') field.checked = initial;
            else field.value = initial;
        }
        for (const field of fields.keys()) {
            if (field.form === prefs && (field.type !== 'radio' || field.checked)) field.dispatchEvent(new Event('change',{bubbles:true}));
        }
        refresh();
        save.focus();
    });
    if (review && save) {
        review.querySelector('[data-er-edit]').addEventListener('click',() => { refresh(); save.focus(); });
        prefs.addEventListener('submit',event => {
            if (!review.hidden || !changed(prefs).length) return;
            event.preventDefault();
            const list = review.querySelector('ul');
            list.replaceChildren();
            const labels = new Set();
            for (const field of changed(prefs)) {
                if (field.type === 'radio' && !field.checked) continue;
                const label = field.labels?.[0] || field.closest('.er-row')?.querySelector('.er-label');
                const name = (label?.textContent || field.name).trim();
                const state = field.type === 'checkbox' ? (field.checked ? '✓' : '✗') :
                    (field.selectedOptions?.[0]?.textContent || field.value || '—');
                labels.add(name + ' · ' + state);
            }
            for (const text of labels) {
                const item = document.createElement('li');
                item.textContent = text;
                list.append(item);
            }
            review.hidden = false;
            save.textContent = saveText;
            review.scrollIntoView({block:'center'});
        });
    }
})();
