(() => {
    'use strict';
    const root = document.querySelector('[data-er-media]');
    if (!root) return;
    const el = key => root.querySelector('[data-' + key + ']');
    const action = name => root.querySelector('[data-action="' + name + '"]');
    const history = el('history');
    let selected = null, checkedPhoto = null, page = 1, state = null;
    let activeRequest = null, timer, picker, reconnecting = false;

    function ticket() {
        const bytes = crypto.getRandomValues(new Uint8Array(16));
        bytes[6] = (bytes[6] & 15) | 64;
        bytes[8] = (bytes[8] & 63) | 128;
        return Array.from(bytes, (v, i) => ([4,6,8,10].includes(i) ? '-' : '') + v.toString(16).padStart(2, '0')).join('');
    }
    function disable(button, disabled) {
        if (button.disabled !== disabled) button.disabled = disabled;
    }
    function controls() {
        const saving = Boolean(activeRequest && activeRequest.command);
        const locked = !state || state.running || saving || reconnecting;
        const photoReady = Boolean(selected && selected.id === checkedPhoto);
        disable(el('pick'), locked);
        disable(action('optimize'), locked || !photoReady);
        disable(action('restore'), locked || !photoReady || !state.recoverable);
        disable(el('tested'), locked || !state.counts[0]);
        disable(action('scan'), locked || !state.counts[0] || !el('tested').checked);
        disable(action('restore_library'), locked || !state.recovery_count);
        disable(action('stop'), !state || !state.running || state.stopping || saving);
        disable(el('prev'), locked || page <= 1);
        disable(el('next'), locked || page >= state.results.pages);
    }
    function photo(container, name, url) {
        if (url) {
            const image = document.createElement('img');
            image.src = url; image.alt = ''; image.width = 44; image.height = 44;
            container.append(image);
        }
        container.append(document.createTextNode(name));
    }
    function select(item) {
        if (el('pick').disabled) return;
        selected = item;
        el('photo-status').textContent = '';
        renderReceipt(null);
        checkedPhoto = null;
        el('selection').replaceChildren();
        photo(el('selection'), item.name, item.thumb);
        sync('status', true);
    }
    function element(tag, text, className) {
        const node = document.createElement(tag);
        if (text != null) node.textContent = text;
        if (className) node.className = className;
        return node;
    }
    function weight(bytes) {
        if (!Number.isFinite(bytes)) return wp.i18n.__('Unavailable', 'thinkio-labs-edge-relay-cdn');
        const exact = wp.i18n.sprintf(wp.i18n._n('%s byte', '%s bytes', bytes, 'thinkio-labs-edge-relay-cdn'), bytes.toLocaleString());
        if (bytes < 1024) return exact;
        return (bytes / (bytes >= 1048576 ? 1048576 : 1024)).toLocaleString(undefined, {maximumFractionDigits: 2}) +
            (bytes >= 1048576 ? ' ' + wp.i18n.__('MiB', 'thinkio-labs-edge-relay-cdn') : ' ' + wp.i18n.__('KiB', 'thinkio-labs-edge-relay-cdn')) + ' (' + exact + ')';
    }
    function difference(before, after) {
        if (!Number.isFinite(before) || !Number.isFinite(after)) return wp.i18n.__('Size unavailable', 'thinkio-labs-edge-relay-cdn');
        if (before === after) return wp.i18n.__('Same size', 'thinkio-labs-edge-relay-cdn');
        const delta = Math.abs(after - before);
        const percent = before ? ' (' + (delta * 100 / before).toLocaleString(undefined, {maximumFractionDigits: 2}) + '%)' : '';
        /* translators: File size difference followed by percentage. */
        return wp.i18n.sprintf(after < before ? wp.i18n.__('%1$s smaller%2$s', 'thinkio-labs-edge-relay-cdn') :
            /* translators: File size difference followed by percentage. */
            wp.i18n.__('%1$s larger%2$s', 'thinkio-labs-edge-relay-cdn'), weight(delta), percent);
    }
    function fileLabel(file) {
        if (!file) return wp.i18n.__('Unavailable', 'thinkio-labs-edge-relay-cdn');
        return (file.mime || '').replace('image/', '').toUpperCase() + ' · ' + file.width + ' × ' + file.height + ' px';
    }
    function output(files, format) { return files[format] || files.original; }
    function renderReceipt(report, previews) {
        const panel = el('photo-panel');
        panel.replaceChildren();
        panel.hidden = !report;
        if (!report) return;
        /* translators: Name of the restored image. Name of the optimized image. */
        const title = wp.i18n.sprintf(report.restored ? wp.i18n.__('Restore result for %s', 'thinkio-labs-edge-relay-cdn') :
            /* translators: Name of the optimized image. */
            wp.i18n.__('Optimization result for %s', 'thinkio-labs-edge-relay-cdn'), report.name);

        /* translators: Image format such as WebP. */
        const method = report.format === 'original' ? wp.i18n.__('Optimize JPEG and PNG', 'thinkio-labs-edge-relay-cdn') : wp.i18n.sprintf(
            /* translators: Output format such as WebP. */
            wp.i18n.__('Generate %s', 'thinkio-labs-edge-relay-cdn'), report.format.toUpperCase());
            panel.append(element('h3', title), element('p', report.restored ?
                    /* translators: Image measurement. */
                    wp.i18n.sprintf(wp.i18n.__('Measured %s · Restore used the saved recovery records.', 'thinkio-labs-edge-relay-cdn'), report.time) :
                    /* translators: Image measurement, output format and quality from 1 to 100. */
                    wp.i18n.sprintf(wp.i18n.__('Measured %1$s · %2$s · Quality setting %3$d out of 100.', 'thinkio-labs-edge-relay-cdn'), report.time, method, report.quality)));
        if (!report.restored && ['avif', 'webp'].includes(report.format)) {
            const label = element('label', wp.i18n.__('Published page containing this photo', 'thinkio-labs-edge-relay-cdn') + ' ');
            const input = element('input');
            input.type = 'text'; input.placeholder = '/about/';
            label.append(input);
            const check = element('button', wp.i18n.__('Check photo delivery', 'thinkio-labs-edge-relay-cdn'), 'button');
            check.type = 'button';
            const message = element('p');
            message.setAttribute('role', 'status');
            check.addEventListener('click', async () => {
                if (!input.value.trim()) { message.textContent = wp.i18n.__('Enter the address of a published page containing this photo.', 'thinkio-labs-edge-relay-cdn'); input.focus(); return; }
                check.disabled = true;
                message.textContent = wp.i18n.__('Checking the published page as a signed-out visitor…', 'thinkio-labs-edge-relay-cdn');
                try {
                    const body = new URLSearchParams({action:'edge_relay_guided_media', _ajax_nonce:root.dataset.nonce,
                        part:'page_delivery', attachment:report.id, path:input.value.trim()});
                    const response = await fetch(window.ajaxurl, {method:'POST', body});
                    const result = await response.json();
                    message.textContent = typeof result.data === 'string' ? result.data : wp.i18n.__('The page could not be checked. Reload this tab and try again.', 'thinkio-labs-edge-relay-cdn');
                } catch {
                    message.textContent = wp.i18n.__('The check could not finish. Check your connection and try again.', 'thinkio-labs-edge-relay-cdn');
                } finally { check.disabled = false; }
            });
            panel.append(label, check, message);
        }
        const main = report.rows.find(row => row.primary);
        const before = main && output(main.before, report.format);
        const after = main && output(main.after, report.format);
        /* translators: Number of image sizes with problems. */
        const notice = report.issue || (report.errors ? wp.i18n.sprintf(wp.i18n._n('Finished with %d issue. See the result for each size below.', 'Finished with %d issues. See the result for each size below.', report.errors, 'thinkio-labs-edge-relay-cdn'), report.errors) :
            !report.changed ? wp.i18n.__('No files changed in this run. See the reason for each size below.', 'thinkio-labs-edge-relay-cdn') :
            /* translators: Summary of the restoration. */
            report.restored ? wp.i18n.sprintf(wp.i18n.__('Restore completed. %s', 'thinkio-labs-edge-relay-cdn'), main ? main.outcome : '') :
            report.format === 'original' ? wp.i18n.__('Optimization completed. Smaller JPEG or PNG files replaced the previous versions. Their originals are backed up.', 'thinkio-labs-edge-relay-cdn') :
            /* translators: Image format such as WebP. */
            wp.i18n.sprintf(wp.i18n.__('Optimization completed. Smaller %s copies are available for compatible pages and browsers. Your JPEG or PNG files were kept.', 'thinkio-labs-edge-relay-cdn'), report.format.toUpperCase()));
        panel.append(element('p', notice, report.errors ? 'er-photo-outcome er-photo-warning' : 'er-photo-outcome'));
        if (before || after) {
            panel.append(element('h4', wp.i18n.__('Full-size photo', 'thinkio-labs-edge-relay-cdn')));
            const grid = element('div', null, 'er-photo-pair');
            for (const [key, file, label] of [['before', before, report.restored ? wp.i18n.__('Before restore', 'thinkio-labs-edge-relay-cdn') : wp.i18n.__('Before optimization', 'thinkio-labs-edge-relay-cdn')], ['after', after, report.restored ? wp.i18n.__('After restore', 'thinkio-labs-edge-relay-cdn') : wp.i18n.__('After optimization', 'thinkio-labs-edge-relay-cdn')]]) {
                const item = element('figure');
                if (previews?.[key]) {
                    /* translators: Preview type and image title. */
                    const img = element('img'); img.alt = wp.i18n.sprintf(wp.i18n.__('%1$s preview of %2$s', 'thinkio-labs-edge-relay-cdn'), label, report.name); img.src = previews[key]; item.append(img);
                }
                const caption = element('figcaption');
                caption.append(element('strong', label), element('span', weight(file?.bytes)), element('span', fileLabel(file)));
                item.append(caption); grid.append(item);
            }
            /* translators: Difference in file size. */
            panel.append(grid, element('p', wp.i18n.sprintf(wp.i18n.__('Full-size difference: %s.', 'thinkio-labs-edge-relay-cdn'), difference(before?.bytes, after?.bytes)), 'er-photo-delta'));
            panel.append(element('p', wp.i18n.__('Sizes describe actual files. When a generated format is available, the comparison uses that copy. Visitors may receive a smaller WordPress size or the original format.', 'thinkio-labs-edge-relay-cdn') +
                (previews?.before || previews?.after ? ' ' + wp.i18n.__('The previews are scaled so you can compare appearance.', 'thinkio-labs-edge-relay-cdn') : ' ' + wp.i18n.__('Preview images are available immediately after a run when the server can create them.', 'thinkio-labs-edge-relay-cdn'))));
        }
        let totalBefore = 0, totalAfter = 0, measured = 0;
        for (const row of report.rows) {
            const b = output(row.before, report.format), a = output(row.after, report.format);
            if (a && b) { ++measured; totalBefore += b.bytes; totalAfter += a.bytes; }
        }
        /* translators: Number of sizes, original bytes, optimized bytes and difference. */
        if (measured) panel.append(element('p', wp.i18n.sprintf(wp.i18n._n('Across %1$d measured size: %2$s → %3$s · %4$s. This total combines separate image sizes.', 'Across %1$d measured sizes: %2$s → %3$s · %4$s. This total combines separate image sizes.', measured, 'thinkio-labs-edge-relay-cdn'),
            measured, weight(totalBefore), weight(totalAfter), difference(totalBefore, totalAfter))));
        /* translators: Number of image files. */
        const detail = element('details'); detail.append(element('summary', wp.i18n.sprintf(wp.i18n.__('See every file size and what happened (%d)', 'thinkio-labs-edge-relay-cdn'), report.rows.length)));
        const list = element('div', null, 'er-photo-files');
        for (const row of report.rows) {
            const entry = element('section'); entry.append(element('h4', row.label + ' · ' + row.name), element('p', row.outcome));
            for (const key of ['original', 'webp', 'avif']) {
                const b = row.before[key], a = row.after[key];
                if (!a && !b) continue;
                /* translators: Output file format. */
                const name = key === 'original' ? wp.i18n.__('JPEG or PNG source', 'thinkio-labs-edge-relay-cdn') : wp.i18n.sprintf(
                    /* translators: Output image format. */
                    wp.i18n.__('%s copy', 'thinkio-labs-edge-relay-cdn'), key.toUpperCase());
                const result = b && a ? difference(b.bytes, a.bytes) : a ? wp.i18n.__('Created', 'thinkio-labs-edge-relay-cdn') : key === 'original' ? wp.i18n.__('Unavailable after this run', 'thinkio-labs-edge-relay-cdn') : wp.i18n.__('Removed', 'thinkio-labs-edge-relay-cdn');
                entry.append(element('p', name + ' · ' + (b ? fileLabel(b) + ' / ' + weight(b.bytes) : wp.i18n.__('No file', 'thinkio-labs-edge-relay-cdn')) +
                    ' → ' + (a ? fileLabel(a) + ' / ' + weight(a.bytes) : wp.i18n.__('No file', 'thinkio-labs-edge-relay-cdn')) + ' · ' + result));
                if (key !== 'original') {
                    const filenames = [...new Set([b?.name, a?.name].filter(Boolean))];
                    if (filenames.length) entry.append(element('small', filenames.join(' → ')));
                }
            }
            list.append(entry);
        }
        detail.append(list); panel.append(detail);
    }

    function renderHistory() {
        history.hidden = state.running;
        const list = el('results');
        if (state.running) {
            history.open = false;
            list.replaceChildren();
            page = 1;
            return;
        }
        if (!history.open) return;
        list.replaceChildren();
        /* translators: Current page number and total page count. */
        el('page').textContent = state.results.pages ? wp.i18n.sprintf(wp.i18n.__('Page %1$d of %2$d', 'thinkio-labs-edge-relay-cdn'), page, state.results.pages) : '';
        if (!state.results.items.length) list.textContent = wp.i18n.__('No image reports on this page yet.', 'thinkio-labs-edge-relay-cdn');
        state.results.items.forEach(item => {
            const row = document.createElement('div'); row.className = 'er-image-report';
            const pick = document.createElement('button'); pick.type = 'button'; pick.className = 'button-link';
            photo(pick, item.name, item.thumb); pick.onclick = () => select(item);
            const result = document.createElement('span');
            /* translators: Number of files changed. */
            result.textContent = [item.time, item.restored ? wp.i18n.__('Restore run', 'thinkio-labs-edge-relay-cdn') : wp.i18n.__('Optimization run', 'thinkio-labs-edge-relay-cdn'), wp.i18n.sprintf(
                /* translators: Number of files changed. */
                wp.i18n._n('%d file changed', '%d files changed', item.changed, 'thinkio-labs-edge-relay-cdn'), item.changed),
                    /* translators: Total size saved. Number of errors. */
                    wp.i18n.sprintf(wp.i18n.__('%s saved', 'thinkio-labs-edge-relay-cdn'), item.saved), wp.i18n.sprintf(
                        /* translators: Number of errors. */
                        wp.i18n._n('%d error', '%d errors', item.errors, 'thinkio-labs-edge-relay-cdn'), item.errors)].join(' · ');
            row.append(pick, result); list.append(row);
        });
    }
    function render() {
        const restoring = state.mode === 'restore';
        const measured = Number.isFinite(state.total) && state.total > 0;
        el('progress-box').hidden = !(state.running && measured);
        el('progress').max = measured ? Math.max(state.total, state.done) : 1;
        el('progress').value = measured ? state.done : 0;
        action('stop').textContent = restoring ? wp.i18n.__('Stop library restore', 'thinkio-labs-edge-relay-cdn') : wp.i18n.__('Stop library optimization', 'thinkio-labs-edge-relay-cdn');
        const count = state.recovery_count;
        el('recovery-count').textContent = count == null ? wp.i18n.__('Recovery records could not be counted. Reopen the tab to try again.', 'thinkio-labs-edge-relay-cdn') :
            count === 0 ? wp.i18n.__('No photos currently have saved recovery records.', 'thinkio-labs-edge-relay-cdn') :
            /* translators: Number of photos with recovery data. */
            wp.i18n.sprintf(wp.i18n._n('%d photo has saved recovery records. Each file is checked before it is restored.', '%d photos have saved recovery records. Each file is checked before it is restored.', count, 'thinkio-labs-edge-relay-cdn'), count);
        const incomplete = state.incomplete_photos;
        const summary = el('recovery-summary');
        summary.hidden = !restoring || !state.errors;
        if (!summary.hidden) {
            summary.textContent = Number.isInteger(incomplete) && incomplete > 0
                /* translators: Number of photos that could not be fully restored. */
                ? wp.i18n.sprintf(
                    /* translators: Number of photos that could not be fully restored. */
                    wp.i18n._n('%d photo could not be fully restored. Newer edits are kept. A missing backup can also prevent recovery.', '%d photos could not be fully restored. Newer edits are kept. A missing backup can also prevent recovery.', incomplete, 'thinkio-labs-edge-relay-cdn'), incomplete)
            : wp.i18n.__('Some photos could not be fully restored. Newer edits are kept. A missing backup can also prevent recovery.', 'thinkio-labs-edge-relay-cdn');
        }
        /* translators: Number of photos processed. */
        el('state').textContent = [restoring ? wp.i18n.__('Library restore', 'thinkio-labs-edge-relay-cdn') : wp.i18n.__('Library optimization', 'thinkio-labs-edge-relay-cdn'), state.status, wp.i18n.sprintf(
            /* translators: Number of photos processed. */
            wp.i18n.__('%d processed', 'thinkio-labs-edge-relay-cdn'), state.done),
                /* translators: Number of eligible photos at the start. */
                state.total == null ? '' : wp.i18n.sprintf(wp.i18n.__('%d eligible when started', 'thinkio-labs-edge-relay-cdn'), state.total),
                Number.isInteger(incomplete) && incomplete > 0 ? wp.i18n.sprintf(
                /* translators: 1: affected attachments, 2: file or processing errors. */
                wp.i18n.__('Photos with issues: %1$d · File or processing errors: %2$d', 'thinkio-labs-edge-relay-cdn'), incomplete, state.errors) :
            restoring ? '' : wp.i18n.sprintf(wp.i18n._n('%d error', '%d errors', state.errors, 'thinkio-labs-edge-relay-cdn'), state.errors),
                /* translators: Eligible, previously processed and remaining photo counts. */
                wp.i18n.sprintf(wp.i18n.__('Currently eligible in library: %1$d · previously processed: %2$d · awaiting first pass: %3$d.', 'thinkio-labs-edge-relay-cdn'), ...state.counts)].filter(Boolean).join(' · ');
        el('restore-note').textContent = state.running ? wp.i18n.__('You can choose a photo when the library job ends.', 'thinkio-labs-edge-relay-cdn') :
            !selected ? wp.i18n.__('Choose a photo to see whether it can be restored.', 'thinkio-labs-edge-relay-cdn') :
            state.recoverable ? wp.i18n.__('Restore uses the saved recovery record for this photo and its sizes. It also removes generated alternative formats.', 'thinkio-labs-edge-relay-cdn') :
            wp.i18n.__('This photo has no Edge Relay recovery record.', 'thinkio-labs-edge-relay-cdn');
        renderHistory();
    }

    async function sync(part, replaceRead = false) {
        const command = part !== 'status' && part !== 'tick';
        if (activeRequest && (activeRequest.command || (!command && !replaceRead))) return;
        // A stop can reach WordPress while a worker holds its lease. Ignore the superseded response.
        const request = {command};
        const single = part === 'optimize' || part === 'restore';
        if (single) {
            renderReceipt(null);
            el('photo-status').textContent = part === 'restore' ? wp.i18n.__('Restoring your photo…', 'thinkio-labs-edge-relay-cdn') : wp.i18n.__('Optimizing your photo…', 'thinkio-labs-edge-relay-cdn');
        }
        activeRequest = request;
        clearTimeout(timer); controls();
        try {
            const attachment = selected ? selected.id : 0;
            const body = new URLSearchParams({
                action:'edge_relay_guided_media', _ajax_nonce:root.dataset.nonce, part, attachment, page,
                job_id:state?.job_id || '', history:history.open && !history.hidden ? '1' : '0',
                tested:part === 'scan' && el('tested').checked ? '1' : '0',
                confirm:['restore','scan','restore_library'].includes(part) ? '1' : '0', ticket:ticket()
            });
            const response = await fetch(window.ajaxurl, {method:'POST', body});
            const json = await response.json();
            if (request !== activeRequest) return;
            if (!json.success) throw new Error(typeof json.data === 'string' ? json.data : wp.i18n.__('Reopen this tab to reconnect.', 'thinkio-labs-edge-relay-cdn'));
            const clearMessage = reconnecting || (state && state.running && !json.data.running);
            state = json.data;
            if (single) {
                el('photo-status').textContent = state.message;
                renderReceipt(state.receipt, state.previews);
            } else if (state.running) {
                el('photo-status').textContent = '';
                renderReceipt(null);
            } else if (part === 'status' && selected && (checkedPhoto !== attachment || el('photo-panel').hidden)) {
                renderReceipt(state.receipt);
            }
            if (part === 'scan') el('tested').checked = false;
            checkedPhoto = attachment;
            if (single) el('message').textContent = '';
            else if (state.message || clearMessage) el('message').textContent = state.message;
            reconnecting = false;
            render();
        } catch (error) {
            if (request !== activeRequest) return;
            if (single) el('photo-status').textContent = error.message;
            reconnecting = true;
            el('state').textContent = wp.i18n.__('Could not update the status. Reconnecting…', 'thinkio-labs-edge-relay-cdn');
            el('message').textContent = error.message;
        } finally {
            if (request === activeRequest) {
                activeRequest = null; controls();
                if (reconnecting) timer = setTimeout(() => sync('status'), 3500);
                else if (state && state.running) timer = setTimeout(() => sync('tick'), 3500);
            }
        }
    }

    el('pick').onclick = () => {
        if (!window.wp || !wp.media) { el('message').textContent = wp.i18n.__('The WordPress media picker could not load. Reload this tab.', 'thinkio-labs-edge-relay-cdn'); return; }
        if (!picker) {
            picker = wp.media({title:wp.i18n.__('Choose a JPEG or PNG photo', 'thinkio-labs-edge-relay-cdn'), button:{text:wp.i18n.__('Use this photo', 'thinkio-labs-edge-relay-cdn')},
                library:{type:['image/jpeg','image/png']}, multiple:false});
            picker.on('close', () => { clearTimeout(timer); timer = setTimeout(() => sync('status'), 1200); });
            picker.on('select', () => {
                const item = picker.state().get('selection').first().toJSON();
                if (!['image/jpeg','image/png'].includes(item.mime)) { el('message').textContent = wp.i18n.__('Choose a JPEG or PNG photo.', 'thinkio-labs-edge-relay-cdn'); return; }
                select({id:item.id, name:item.title || item.filename, thumb:item.sizes?.thumbnail?.url || item.url});
            });
        }
        picker.open();
        picker.content.mode('browse');
    };
    el('tested').addEventListener('change', controls);
    root.querySelectorAll('[data-action]').forEach(button => button.onclick = () => {
        const part = button.dataset.action;
        if (button.disabled) return;
        /* translators: Current number of eligible photos. */
        if (part === 'scan' && (!el('tested').checked || !window.confirm(wp.i18n.sprintf(wp.i18n.__('Optimize All Photos? Your saved settings will be applied to the eligible JPEG and PNG photos in your library (currently %d). Smaller files or alternative copies will be saved. Choose Cancel to leave your photos as they are.', 'thinkio-labs-edge-relay-cdn'), state.counts[0])))) return;
        /* translators: Number of photos with a recovery record. */
        if (part === 'restore_library' && !window.confirm(wp.i18n.sprintf(wp.i18n._n('Restore %d photo with a saved recovery record? Newer edits are kept.', 'Restore all %d photos with saved recovery records, including earlier scans and individual optimizations? Newer edits are kept.', state.recovery_count, 'thinkio-labs-edge-relay-cdn'), state.recovery_count))) return;
        /* translators: Title of the photo to restore. */
        if (part === 'restore' && !window.confirm(wp.i18n.sprintf(wp.i18n.__('Restore %s and remove its generated alternative formats?', 'thinkio-labs-edge-relay-cdn'), selected.name))) return;
        sync(part);
    });
    history.addEventListener('toggle', () => { if (history.open && !history.hidden) { page = 1; sync('status', true); } });
    el('prev').onclick = () => { page--; sync('status', true); };
    el('next').onclick = () => { page++; sync('status', true); };
    document.addEventListener('visibilitychange', () => { if (!document.hidden) sync('status'); });
    window.addEventListener('pageshow', e => { if (e.persisted) sync('status'); });
    sync('status');
})();
