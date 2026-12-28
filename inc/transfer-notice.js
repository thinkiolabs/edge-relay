(function (config) {
    'use strict';
    if (!config) return;
    var observer;
    function attach() {
        var box = Array.prototype.find.call(document.querySelectorAll('.notice.notice-warning'), function (item) {
            return item.textContent.trim() === config.message;
        });
        if (!box || box.dataset.thinkioHandled) return;
        box.dataset.thinkioHandled = '1';
        if (observer) observer.disconnect();
        if (config.dismissed === 'yes') {
            box.remove();
            return;
        }
        var button = box.querySelector('.notice-dismiss');
        if (!button) {
            box.classList.add('is-dismissible');
            button = document.createElement('button');
            button.type = 'button';
            button.className = 'notice-dismiss';
            button.setAttribute('aria-label', config.close);
            box.appendChild(button);
        }
        // Wait for the user preference to be saved before removing the notice.
        button.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopImmediatePropagation();
            if (button.disabled) return;
            button.disabled = true;
            var data = new URLSearchParams({action: config.action, nonce: config.nonce});
            fetch(config.url, {method:'POST', credentials:'same-origin', body:data, keepalive:true})
                .then(function (response) { return response.json(); })
                .then(function (result) {
                    if (!result || result.success !== true) throw new Error('dismiss');
                    box.remove();
                })
                .catch(function () {
                    button.disabled = false;
                    if (box.querySelector('.thinkio-dismiss-error')) return;
                    var error = document.createElement('p');
                    error.className = 'thinkio-dismiss-error';
                    error.setAttribute('role', 'alert');
                    error.textContent = config.retry;
                    box.appendChild(error);
                });
        }, true);
    }
    // Run before the first paint of a previously dismissed notice.
    if (document.readyState === 'loading') {
        observer = new MutationObserver(attach);
        observer.observe(document.documentElement, {childList:true, subtree:true});
        document.addEventListener('DOMContentLoaded', function () {
            observer.disconnect();
            attach();
        }, {once:true});
    } else {
        attach();
    }
})(window.thinkioTransferNotice);
