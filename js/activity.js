(() => {
    'use strict';
    const root = document.querySelector('.er-activity');
    if (!root || typeof window.fetch !== 'function') return;
    root.querySelectorAll('.er-ip-lookup').forEach(box => {
        const button = box.querySelector('button'), output = box.querySelector('[role="status"]');
        button.hidden = false;
        button.addEventListener('click', async () => {
            if (button.disabled) return;
            button.disabled = true;
            output.textContent = box.dataset.wait;
            try {
                const body = new URLSearchParams({action:'edge_relay_ip_details', ip:box.dataset.ip, nonce:box.dataset.nonce});
                const response = await fetch(window.ajaxurl, {method:'POST',credentials:'same-origin',body});
                const result = await response.json();
                if (!response.ok || !result.success || !Array.isArray(result.data)) {
                    output.textContent = typeof result.data === 'string' ? result.data : box.dataset.error;
                    return;
                }
                const list = document.createElement('dl');
                for (const [key,value] of result.data) {
                    const label = document.createElement('dt'), detail = document.createElement('dd');
                    label.textContent = key;
                    detail.textContent = value;
                    list.append(label,detail);
                }
                output.replaceChildren(list);
                button.hidden = true;
                box.querySelector('p').hidden = true;
            } catch {
                output.textContent = box.dataset.error;
            } finally {
                button.disabled = false;
            }
        });
    });
})();
