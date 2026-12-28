(() => {
    'use strict';
    let active = null;
    let pinned = false;
    let pendingClose;
    function close() {
        clearTimeout(pendingClose);
        if (!active) return;
        active.open = false;
        active.classList.remove('er-positioned');
        active.querySelector('summary').removeAttribute('aria-describedby');
        active = null;
        pinned = false;
    }
    function position() {
        if (!active) return;
        const trigger = active.querySelector('summary').getBoundingClientRect();
        const panel = active.querySelector('.er-tooltip');
        const width = panel.offsetWidth, height = panel.offsetHeight;
        panel.style.left = Math.max(12, Math.min(innerWidth - width - 12, trigger.left - 4)) + 'px';
        const below = trigger.bottom + 5;
        panel.style.top = Math.max(8, Math.min(innerHeight - height - 8, below + height + 8 <= innerHeight ? below : trigger.top - height - 5)) + 'px';
    }
    function show(item) {
        clearTimeout(pendingClose);
        if (!item || active === item) return;
        close();
        active = item;
        item.open = true;
        item.classList.add('er-positioned');
        item.querySelector('summary').setAttribute('aria-describedby', item.querySelector('.er-tooltip').id);
        position();
    }
    document.addEventListener('pointerover', event => {
        if (event.pointerType === 'touch') return;
        const item = event.target.closest('.er-help');
        if (item && (!pinned || active === item)) show(item);
    });
    document.addEventListener('pointerout', event => {
        if (!active || pinned || event.pointerType === 'touch') return;
        if (active.contains(event.target) && !active.contains(event.relatedTarget) && !active.contains(document.activeElement)) {
            pendingClose = setTimeout(close, 200);
        }
    });
    document.addEventListener('focusin', event => {
        const item = event.target.closest('.er-help');
        if (item) show(item);
        else close();
    });
    document.addEventListener('focusout', event => {
        if (active && active.contains(event.target) && !active.contains(event.relatedTarget)) close();
    });
    document.addEventListener('click', event => {
        const summary = event.target.closest('.er-help > summary');
        if (summary) {
            event.preventDefault();
            const item = summary.parentElement;
            if (active === item && pinned) close();
            else { show(item); pinned = true; }
        } else if (active && !active.contains(event.target)) close();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && active) { event.preventDefault(); close(); }
    });
    window.addEventListener('resize', position);
    window.addEventListener('scroll', position, {passive:true, capture:true});

    const picker = document.querySelector('.er-choose-placeholder');
    if (picker && window.wp && wp.media) {
        const input = document.getElementById('er-placeholder_url');
        picker.hidden = false;
        const availability = () => { picker.disabled = document.getElementById('er-placeholder').value !== 'custom'; };
        availability();
        document.getElementById('er-placeholder').addEventListener('change', availability);
        picker.addEventListener('click', () => {
            const frame = wp.media({title: picker.textContent, library: {type:'image'}, multiple:false});
            frame.on('select', () => {
                input.value = frame.state().get('selection').first().get('url');
                input.dispatchEvent(new Event('input', {bubbles:true}));
            });
            frame.open();
        });
    }

    const demo = document.querySelector('.er-placeholder-examples');
    if (demo) {
        const play = demo.querySelector('.er-play-placeholder');
        const status = demo.querySelector('.er-demo-status');
        play.hidden = false;
        play.addEventListener('click', () => {
            play.disabled = true;
            const photos = demo.querySelectorAll('.er-demo-photo');
            photos.forEach(photo => { photo.hidden = true; });
            status.textContent = status.dataset.loading;
            window.setTimeout(() => {
                photos.forEach(photo => { photo.hidden = false; });
                status.textContent = status.dataset.finished;
                play.disabled = false;
            }, 1400);
        });
    }

    const preview = document.getElementById('er-security-preview');
    if (preview) {
        const mode = document.getElementById('er-ip_rules');
        const monitor = document.getElementById('er-monitor');
        const auto = document.getElementById('er-autoblock');
        const canEditAuto = auto && !auto.matches(':disabled');
        const saved = preview.dataset;
        const refresh = () => {
            if (mode) {
                const active = mode.value === 'on' || (mode.value === 'monitor' && saved.monitor === '1');
                preview.textContent = mode.value === saved.mode ? '' : (active ? saved.on : saved.off);
            } else if (monitor) {
                const changed = monitor.checked !== (saved.monitor === '1') || (canEditAuto && auto.checked !== (saved.auto === '1'));
                const enabling = (monitor.checked && saved.monitor !== '1') || (canEditAuto && auto.checked && saved.auto !== '1');
                const active = saved.mode === 'on' || (saved.mode === 'monitor' && monitor.checked);
                preview.textContent = changed ? (enabling ? saved.follow : (active ? saved.on : saved.off)) : '';
            }
        };
        if (mode) mode.addEventListener('change', refresh);
        if (monitor) {
            monitor.addEventListener('change', () => { if (canEditAuto && !monitor.checked) auto.checked = false; refresh(); });
        }
        if (monitor && canEditAuto) {
            auto.addEventListener('change', () => {
                if (auto.checked && !monitor.checked) {
                    monitor.checked = true;
                    monitor.dispatchEvent(new Event('change', { bubbles: true }));
                } else {
                    refresh();
                }
            });
        }
        window.addEventListener('pageshow', refresh);
    }

    const updates = [];
    const cacheTest = document.querySelector('form.er-cache-test');
    if (cacheTest) {
        const submit = cacheTest.querySelector('button[type=submit]');
        const status = cacheTest.querySelector('[data-er-test-progress]');
        cacheTest.addEventListener('submit', () => { submit.disabled = true; status.hidden = false; });
        window.addEventListener('pageshow', () => { submit.disabled = false; status.hidden = true; });
    }
    for (const scope of document.querySelectorAll('[data-er-file-scope]')) {
        const individual = scope.querySelector('[data-er-individual]');
        const paths = scope.querySelector('textarea');
        const help = scope.querySelector('[data-er-path-help]');
        const sync = () => {
            paths.disabled = !individual.checked;
            help.hidden = !individual.checked;
        };
        scope.addEventListener('change', sync);
        updates.push(sync);
    }
    const minification = document.getElementById('er-minify_html');
    const compactionNote = document.getElementById('er-compaction-overlap');
    if (minification && compactionNote) {
        const showOverlap = () => { compactionNote.hidden = minification.value !== 'maximum'; };
        minification.addEventListener('change', showOverlap);
        updates.push(showOverlap);
    }
    for (const row of document.querySelectorAll('.edge-relay-suite [data-er-parent]')) {
        const parent = document.getElementById(row.dataset.erParent);
        const input = row.querySelector('.er-switch-input, .er-control > :is(select,input,textarea)');
        const note = row.querySelector('.er-dependency');
        if (!parent || !input || !note) continue;
        const sync = () => {
            const value = parent.type === 'checkbox' && !parent.checked ? '' : parent.value;
            input.disabled = value !== row.dataset.erMatch;
            if (input.id === 'er-mobile_theme' || input.id === 'er-placeholder_url') row.hidden = input.disabled;
            note.hidden = !input.disabled;
        };
        updates.push(sync);
        parent.addEventListener('change', sync);
        if (parent.id === 'er-autoblock') document.getElementById('er-monitor').addEventListener('change', sync);
    }
    const form = document.getElementById('er-provider-form');
    if (form) {
        const mode = form.elements.mode, host = form.elements.host, alias = form.elements.alias;
        const hostnameFields = document.getElementById('er-host-fields');
        const note = document.getElementById('er-proxy-note');
        const aliasNote = document.getElementById('er-custom-host-note');
        const sync = () => {
            const proxy = Boolean(mode && mode.value === 'proxy');
            hostnameFields.hidden = proxy;
            hostnameFields.disabled = proxy;
            if (note) note.hidden = !proxy;
            if (alias) {
                host.disabled = Boolean(alias.value.trim());
                aliasNote.hidden = !host.disabled;
            }
        };
        updates.push(sync);
        if (mode) mode.addEventListener('change',sync);
        if (alias) {
            alias.addEventListener('input',sync);
            alias.addEventListener('change',sync);
            form.addEventListener('formdata', event => {
                if (host.disabled && host.value && !hostnameFields.disabled) event.formData.set('host',host.value);
            });
        }
    }
    const syncAll = () => updates.forEach(update => update());
    syncAll();
    window.addEventListener('pageshow', syncAll);
})();

(() => {
    'use strict';
    const scope = '.edge-relay-suite, #edge_relay_dashboard, #edge_relay_cache_dashboard';
    document.addEventListener('submit', event => {
        const form = event.target;
        if (!form.closest(scope) || event.defaultPrevented) return;
        if (form.dataset.erSubmitting) { event.preventDefault(); return; }
        form.dataset.erSubmitting = '1';
        form.setAttribute('aria-busy', 'true');
        // Keep the clicked button's name/value available to the browser when constructing the POST.
        setTimeout(() => {
            if (event.defaultPrevented) { delete form.dataset.erSubmitting; form.removeAttribute('aria-busy'); return; }
            for (const button of form.querySelectorAll('button[type=submit],button:not([type]),input[type=submit]')) {
                if (!button.disabled) { button.dataset.erPending = '1'; button.disabled = true; }
            }
        }, 0);
    });
    window.addEventListener('pageshow', () => {
        for (const form of document.querySelectorAll('form[data-er-submitting]')) {
            delete form.dataset.erSubmitting;
            form.removeAttribute('aria-busy');
            for (const button of form.querySelectorAll('[data-er-pending]')) { delete button.dataset.erPending; button.disabled = false; }
        }
    });
    if (!window.jQuery || !document.querySelector('[data-er-job], [data-er-summary-job], button[data-er-op="clean"]')) return;
    const events = window.jQuery(document);
    const report = document.querySelector('[data-er-preload-report]');
    let reportHtml;
    events.on('heartbeat-send.edgeRelay', (_, data) => {
        data.edge_relay_jobs = true;
        if (report) data.edge_relay_preload_panel = true;
    });
    events.on('heartbeat-tick.edgeRelay', (_, data) => {
        const state = data.edge_relay_jobs;
        if (!state) return;
        for (const summary of document.querySelectorAll('[data-er-summary-job]')) {
            const snapshot = state[summary.dataset.erSummaryJob];
            if (snapshot && summary.textContent !== snapshot[0]) summary.textContent = snapshot[0];
        }
        if (report && state.preloadPanel) {
            const panel = state.preloadPanel;
            if (panel.html !== reportHtml) {
                report.innerHTML = panel.html;
                reportHtml = panel.html;
            }
            const announcement = document.querySelector('[data-er-preload-announcement]');
            if (announcement.textContent !== panel.label) announcement.textContent = panel.label;
            document.querySelector('[data-er-preload-start]').hidden = panel.active;
            const stop = document.querySelector('[data-er-preload-stop]');
            stop.hidden = !panel.active;
            stop.querySelector('input[name="value"]').value = panel.id;
        }
        for (const group of document.querySelectorAll('[data-er-job]')) {
            const values = state[group.dataset.erJob];
            if (values) group.querySelectorAll('tbody td').forEach((cell, i) => {
                const value = String(values[i]);
                if (cell.textContent !== value) cell.textContent = value;
            });
        }
        for (const button of document.querySelectorAll('button[data-er-op]')) {
            const reason = state.buttons[button.dataset.erOp];
            if (typeof reason !== 'string' || button.closest('form').dataset.erSubmitting) continue;
            button.disabled = !!reason;
            const note = document.getElementById(button.getAttribute('aria-describedby'));
            if (note) {note.textContent = reason; note.hidden = !reason;}
        }
    });
})();

