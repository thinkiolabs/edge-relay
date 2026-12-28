(() => {
    const panel = document.querySelector('[data-er-contact]');
    if (!panel) return;
    const report = panel.querySelector('textarea');
    const status = panel.querySelector('[data-er-status]');
    panel.querySelector('[data-er-contact-tools]').hidden = false;
    panel.querySelector('[data-er-copy]').addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(report.value);
            status.textContent = status.dataset.copied;
        } catch {
            report.focus();
            report.select();
            status.textContent = status.dataset.select;
        }
    });
    panel.querySelector('[data-er-download]').addEventListener('click', () => {
        const file = new Blob([report.value], {type: 'text/plain;charset=utf-8'});
        const url = URL.createObjectURL(file);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'edge-relay-support.txt';
        panel.appendChild(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    });
})();
