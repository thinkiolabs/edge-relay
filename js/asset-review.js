(() => {
    'use strict';
    async function guestPage(url) {
        const response = await fetch(url, { credentials: 'omit', redirect: 'error' ,headers:{'X-Edge-Relay-Diagnostic':'1'}});
        if (response.status !== 200 || !/^text\/html\b/i.test(response.headers.get('content-type') || '')) throw Error(wp.i18n.__('Choose a public HTML page that opens without redirecting.', 'thinkio-labs-edge-relay-cdn'));
        const reader = response.body.getReader();
        const chunks = [];
        let length = 0;
        while (true) {
            const {done, value} = await reader.read();
            if (done) break;
            length += value.length;
            if (length >= 2097152) { await reader.cancel(); throw Error(wp.i18n.__('Choose a page smaller than 2 MiB.', 'thinkio-labs-edge-relay-cdn')); }
            for (let i = 0; i < value.length; i += 8192) chunks.push(String.fromCharCode(...value.subarray(i, i + 8192)));
        }
        return btoa(chunks.join(''));
    }
    function addInput(form, name, value) {
        const field = document.createElement('input');
        field.type = 'hidden'; field.name = name; field.value = value; form.append(field);
    }
    document.addEventListener('submit', async event => {
        const form = event.target, marker = form.querySelector('[data-er-review-home]');
        if (!marker || !window.fetch || !window.ReadableStream) return;
        const op = form.elements.op.value;
        if (!form.edgeRelayPageReview && !['files','analyze'].includes(op)) return;
        event.preventDefault();
        const path = form.elements.path.value.trim();
        let status = form.querySelector('[role=status]');
        if (!status) { status = document.createElement('div'); status.setAttribute('role','status'); form.append(status); }
        if (!/^\/(?!\/)/.test(path) || /[?#\\\s]/.test(path)) { status.textContent = wp.i18n.__('Enter a public path such as /about/.', 'thinkio-labs-edge-relay-cdn'); return; }
        const home = new URL(marker.dataset.erReviewHome);
        const prefix = home.pathname.replace(/\/$/, '');
        const scoped = prefix && (path === prefix || path.startsWith(prefix + '/'));
        const url = new URL(home.origin + (scoped ? path : prefix + path));
        if (prefix && url.pathname !== prefix && !url.pathname.startsWith(prefix + '/')) {
            status.textContent = wp.i18n.__('Enter a public path such as /about/.', 'thinkio-labs-edge-relay-cdn'); return;
        }
        if (url.origin !== location.origin) { HTMLFormElement.prototype.submit.call(form); return; }
        const button = form.querySelector('button[type=submit],button:not([type])');
        if (button.disabled) return;
        button.disabled = true; status.textContent = wp.i18n.__('Checking the signed-out page…', 'thinkio-labs-edge-relay-cdn');
        try {
            const html = await guestPage(url);
            if (form.edgeRelayPageReview) await form.edgeRelayPageReview(form,html,path,status);
            else { addInput(form,'page_bytes',html); HTMLFormElement.prototype.submit.call(form); }
        } catch (err) { status.textContent = err.message || wp.i18n.__('The page could not be checked.', 'thinkio-labs-edge-relay-cdn'); }
        finally { button.disabled = false; }
    });
})();
