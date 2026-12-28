(function () {
    'use strict';
    document.querySelectorAll('.er-pulse').forEach(function (root) {
        const find = selector => root.querySelector(selector);
        const box = root.closest('.postbox');
        const title = box && box.querySelector('.hndle');
        if (title && root.dataset.logo && !title.querySelector('.er-widget-logo')) {
            const logo = document.createElement('img');
            logo.className = 'er-widget-logo';
            logo.src = root.dataset.logo;
            logo.alt = '';
            const badge = document.createElement('span');
            badge.className = 'er-widget-badge';
            badge.textContent = root.dataset.edition;
            title.prepend(logo);
            title.appendChild(badge);
        }
        const rows = Array.from(root.querySelectorAll('.toggle-row'));
        const expand = find('.expand');
        function setOpen(button, open) {
            button.setAttribute('aria-expanded', String(open));
            find('#' + button.getAttribute('aria-controls')).hidden = !open;
        }
        function sync() {
            if (!expand) return;
            const all = rows.every(row => row.getAttribute('aria-expanded') === 'true');
            expand.setAttribute('aria-expanded', String(all));
            expand.querySelector('span').textContent = all ? expand.dataset.close : expand.dataset.open;
        }
        root.querySelectorAll('.toggle-row,.help').forEach(function (button) {
            button.addEventListener('click', function () {
                setOpen(button, button.getAttribute('aria-expanded') !== 'true');
                sync();
            });
        });
        if (expand) expand.addEventListener('click', function () {
            const open = expand.getAttribute('aria-expanded') !== 'true';
            rows.forEach(row => setOpen(row,open));
            sync();
        });
        const custom = find('.customize');
        if (!custom) return;
        const form = find('.config');
        function validate() {
            find('.primary').disabled = !form.querySelector('input[type="checkbox"]:checked:enabled');
        }
        custom.addEventListener('click', function () {
            find('.body').hidden = true;
            setOpen(custom,true);
            validate();
            form.querySelector('input[type="checkbox"]:enabled').focus();
        });
        function close() {
            form.reset();
            setOpen(custom,false);
            find('.body').hidden = false;
            custom.focus();
        }
        form.addEventListener('change',validate);
        form.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
        find('.cancel').addEventListener('click',close);
    });
}());
