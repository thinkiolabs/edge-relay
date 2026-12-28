(() => {
    const panel = document.querySelector('.er-html-test');
    if (!panel) return;
    const button = panel.querySelector('button');
    const output = panel.querySelector('[role=status]');
    const maxBytes = 4 * 1024 * 1024;
    // Optional tab-local history only. No front-end logging, cookies or additional HTTP requests.
    const storageKey = 'edge-relay-html-' + panel.dataset.context;
    const last = document.querySelector('[data-er-last-html]') || document.createElement('p');
    if (!last.isConnected) panel.prepend(last);
    last.hidden = true;
    function displayTest(row) {
        if (!row || !Number.isFinite(row.time) || Date.now() - row.time > 86400000 ||
            typeof row.path !== 'string' || !Number.isInteger(row.raw) || row.raw < 1 ||
            !Number.isInteger(row.selected) || row.selected < 0) return;
        const diff = row.raw - row.selected;
        const percentage = (Math.abs(diff) * 100 / row.raw).toLocaleString(undefined, {maximumFractionDigits:2});
        const change = diff >= 0
            /* translators: First value is the difference in HTML bytes, second is the percentage. */
            ? wp.i18n.sprintf(wp.i18n.__('%1$s bytes saved (%2$s%%)', 'thinkio-labs-edge-relay-cdn'),diff.toLocaleString(),percentage)
            /* translators: First value is the difference in HTML bytes, second is the percentage. */
            : wp.i18n.sprintf(wp.i18n.__('%1$s bytes larger (%2$s%%)', 'thinkio-labs-edge-relay-cdn'),Math.abs(diff).toLocaleString(),percentage);
        last.textContent = [wp.i18n.__('Last HTML preview before gzip', 'thinkio-labs-edge-relay-cdn'),
            row.path, change, row.mode, new Date(row.time).toLocaleString()].join(' · ');
        last.hidden = false;
    }
    try { displayTest(JSON.parse(sessionStorage.getItem(storageKey))); } catch (_) { /* Storage is optional. */ }


    function message(title, text) {
        const line = document.createElement('p');
        const label = document.createElement('strong');
        label.textContent = title + ' ';
        line.append(label, document.createTextNode(text));
        output.append(line);
    }

    function measure(bytes, lines) {
        /* translators: Number of source lines and bytes in the HTML response. */
        return wp.i18n.sprintf(wp.i18n._n('%s line', '%s lines', lines, 'thinkio-labs-edge-relay-cdn'), lines.toLocaleString()) + ' · ' + wp.i18n.sprintf(
            /* translators: Number of bytes in the response. */
            wp.i18n._n('%s byte', '%s bytes', bytes, 'thinkio-labs-edge-relay-cdn'), bytes.toLocaleString());
    }

    // Measure the decoded HTTP body. Read in bounded chunks even when Content-Length is absent.
    async function readHtml(response, limit) {
        /* translators: HTTP response status code. */
        if (response.status !== 200) throw new Error(wp.i18n.sprintf(wp.i18n.__('HTTP %d. Check the public path and its access settings.', 'thinkio-labs-edge-relay-cdn'), response.status));
        if (!/^text\/html(?:\s*;|\s*$)/i.test(response.headers.get('Content-Type') || '') ||
            /\battachment\b/i.test(response.headers.get('Content-Disposition') || '')) {
            throw new Error(wp.i18n.__('The address did not return an HTML page.', 'thinkio-labs-edge-relay-cdn'));
        }
        const reader = response.body.getReader();
        const decoder = new TextDecoder();
        let bytes = 0;
        const pieces = [];
        try {
            while (true) {
                const {done, value} = await reader.read();
                if (done) break;
                bytes += value.length;
                if (bytes > limit) {
                    await reader.cancel();
                    throw new Error(wp.i18n.__('This page exceeds the 4 MiB test limit.', 'thinkio-labs-edge-relay-cdn'));
                }
                pieces.push(decoder.decode(value, {stream:true}));
            }
        } finally {
            reader.releaseLock();
        }
        pieces.push(decoder.decode());
        return {bytes, html:pieces.join('')};
    }

    async function publicPage(url, signal) {
        const response = await fetch(url, {credentials:'omit', redirect:'error', signal,headers:{'X-Edge-Relay-Diagnostic':'1'}});
        const {html, bytes} = await readHtml(response, maxBytes);
        if (!/<\/html\s*>/i.test(html)) throw new Error(wp.i18n.__('Only part of the HTML document was returned.', 'thinkio-labs-edge-relay-cdn'));
        const cache = ['X-Edge-Relay-Cache','CF-Cache-Status','X-Cache','Age']
            .filter(key => response.headers.has(key))
            .map(key => key + ': ' + response.headers.get(key).slice(0,80));
        const header = (response.headers.get('X-Edge-Relay-HTML') || '').trim();
        return {lines:1+(html.match(/\r\n|\r|\n/g)||[]).length, bytes, cache, header};
    }

    async function previewPage(ticket, signal) {
        const response = await fetch(ticket.url, {headers:{'X-Edge-Relay-Test':ticket.key},
            redirect:'error', credentials:'omit', cache:'no-store', signal});
        const {html} = await readHtml(response, maxBytes+8192);
        const marker = html.match(/<!--ERHTML:([a-z0-9/+=]+)-->\s*$/i);
        if (!marker) throw new Error(wp.i18n.__('The private measurement did not reach the WordPress test. Check page access and upstream caching.', 'thinkio-labs-edge-relay-cdn'));
        const data = JSON.parse(atob(marker[1]));
        if (data.id !== ticket.id) throw new Error(wp.i18n.__('The server returned a different test request.', 'thinkio-labs-edge-relay-cdn'));
        if (data.reason) throw new Error(data.reason);
        return data;
    }

    function explain(guest, savedMode) {
        const marker = /^(basic|enhanced|maximum);\s*(processed|size-limit|incomplete|unrecognized)$/i.exec(guest.header);
        if (!marker) {
            return savedMode === 'off' ? wp.i18n.__('Minify HTML is saved as Off.', 'thinkio-labs-edge-relay-cdn') :
                wp.i18n.__('This copy has no Edge Relay HTML processing marker. An older cached page, a bypassed request or a proxy that removes headers can cause this. The line count above is what the public URL delivered.', 'thinkio-labs-edge-relay-cdn');
        }
        const [,mode,state] = marker;
        if (state !== 'processed') {
            const why = {'size-limit':wp.i18n.__('Edge Relay skipped minification because the page exceeded 4 MiB.', 'thinkio-labs-edge-relay-cdn'), incomplete:wp.i18n.__('Edge Relay skipped minification because WordPress returned an incomplete document.', 'thinkio-labs-edge-relay-cdn'),
                unrecognized:wp.i18n.__('Edge Relay skipped minification because the HTML contained markup Edge Relay could not safely rewrite.', 'thinkio-labs-edge-relay-cdn')};
            return why[state.toLowerCase()];
        }
        /* translators: Detected and saved HTML minification levels. */
        if (mode.toLowerCase() !== savedMode) return wp.i18n.sprintf(wp.i18n.__('This copy was processed with %1$s. WordPress currently has %2$s saved. Check which page cache is serving this URL.', 'thinkio-labs-edge-relay-cdn'), mode, savedMode);
        /* translators: The HTML minification level that produced the response. */
        return wp.i18n.sprintf(wp.i18n.__('Edge Relay processed this copy with %s. Scripts, styles and whitespace-sensitive content can still occupy several source lines.', 'thinkio-labs-edge-relay-cdn'), mode);
    }

    function problem(error) {
        return error.name === 'AbortError' ? wp.i18n.__('The request timed out.', 'thinkio-labs-edge-relay-cdn') : error.message;
    }

    button.addEventListener('click', async () => {
        button.disabled = true;
        output.textContent = wp.i18n.__('Measuring the public page and WordPress preview…', 'thinkio-labs-edge-relay-cdn');
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 30000);
        try {
            const params = new URLSearchParams({action:'edge_relay_html_test', _ajax_nonce:panel.dataset.nonce,
                path:panel.querySelector('input').value});
            // The dashboard has a separate editor. Only HTML Output previews unsaved choices.
            if (!panel.hasAttribute('data-use-saved')) {
                const level = document.querySelector('select[name=minify_html]');
                const compact = document.querySelector('select[name=compact]');
                if (level) params.set('level', level.value);
                if (compact) params.set('compact', compact.value);
            }
            const start = await fetch(panel.dataset.endpoint, {method:'POST', credentials:'same-origin', body:params, signal:controller.signal});
            const result = await start.json();
            if (!result.success) throw new Error(typeof result.data === 'string' ? result.data : wp.i18n.__('Reload this settings page and try again.', 'thinkio-labs-edge-relay-cdn'));
            const ticket = result.data;
            const url = new URL(ticket.url);
            if (url.origin !== location.origin) throw new Error(wp.i18n.__('The public site and admin must share an origin for this guest test.', 'thinkio-labs-edge-relay-cdn'));
            url.search = '';
            const [served, preview] = await Promise.allSettled([publicPage(url, controller.signal), previewPage(ticket, controller.signal)]);
            output.replaceChildren();
            /* translators: Plugin version and saved HTML minification level. */
            message(wp.i18n.__('WordPress settings', 'thinkio-labs-edge-relay-cdn'), wp.i18n.sprintf(
                /* translators: Plugin version and saved HTML minification level. */
                wp.i18n.__('Edge Relay %1$s · Saved Minify HTML: %2$s.', 'thinkio-labs-edge-relay-cdn'), ticket.version, ticket.savedMode));
            if (served.status === 'fulfilled') {
                const guest = served.value;
                /* translators: Result label and timestamp. */
                message(wp.i18n.__('Delivered to visitors', 'thinkio-labs-edge-relay-cdn'), wp.i18n.sprintf(
                    /* translators: HTML size and the public URL. */
                    wp.i18n.__('%1$s at %2$s', 'thinkio-labs-edge-relay-cdn'), measure(guest.bytes,guest.lines), url.href));
                message(wp.i18n.__('Processing', 'thinkio-labs-edge-relay-cdn'), explain(guest,ticket.savedMode));
                if (guest.cache.length) message(wp.i18n.__('Cache headers', 'thinkio-labs-edge-relay-cdn'), guest.cache.join(' · '));
            } else { message(wp.i18n.__('Public page unavailable', 'thinkio-labs-edge-relay-cdn'), problem(served.reason)); }
            if (preview.status === 'fulfilled') {
                const data = preview.value;
                const row = {path:url.pathname, raw:data.raw, selected:data.selected, time:Date.now(),
                    /* translators: First value is HTML minification, second is additional compaction. */
                    mode:wp.i18n.sprintf(wp.i18n.__('Minify HTML %1$s · Compaction %2$s', 'thinkio-labs-edge-relay-cdn'), ticket.selectedMode, ticket.compact)};
                displayTest(row);
                try { sessionStorage.setItem(storageKey, JSON.stringify(row)); } catch (_) { /* Optional. */ }
                /* translators: Original measurement, saved measurement, selected mode and preview measurement. */
                message(wp.i18n.__('WordPress HTML-only preview', 'thinkio-labs-edge-relay-cdn'), wp.i18n.sprintf(
                    /* translators: Original measurement, saved measurement, selected mode and preview measurement. */
                    wp.i18n.__('Original: %1$s. Saved settings: %2$s. Selected settings (%3$s): %4$s.', 'thinkio-labs-edge-relay-cdn'),
                    measure(data.raw,data.rawLines), measure(data.saved,data.savedLines), ticket.selectedMode, measure(data.selected,data.selectedLines)));

            } else { message(wp.i18n.__('WordPress preview unavailable', 'thinkio-labs-edge-relay-cdn'), problem(preview.reason)); }
        } catch (error) {
            /* translators: Reason why the test could not run. */
            output.textContent = wp.i18n.sprintf(wp.i18n.__('Test unavailable. %s', 'thinkio-labs-edge-relay-cdn'), problem(error));
        } finally {
            clearTimeout(timeout);
            button.disabled = false;
        }
    });
})();
