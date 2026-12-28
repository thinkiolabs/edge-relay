(() => {
    'use strict';
    const fonts = () => document.querySelectorAll('link[data-er-font]').forEach(link => { link.media = 'all'; });
    const wake = () => {
        fonts();
        document.querySelectorAll('img[data-er-placeholder]').forEach(img => {
            const clear = () => { img.style.removeProperty('background-image'); img.removeAttribute('data-er-placeholder'); };
            if (img.complete) clear(); else img.addEventListener('load', clear, {once:true});
        });
        const targets = document.querySelectorAll('[data-er-background]');
        const display = element => { element.style.cssText += ';' + element.dataset.erBackground; element.removeAttribute('data-er-background'); };
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(entries => entries.forEach(entry => {
                if (entry.isIntersecting) { display(entry.target); observer.unobserve(entry.target); }
            }), {rootMargin: '200px'});
            targets.forEach(el => observer.observe(el));
        } else { targets.forEach(display); }
    };
    let started = false;
    const events = ['pointerdown', 'keydown', 'scroll', 'touchstart'];
    if (document.currentScript && document.currentScript.hasAttribute('data-er-mouse')) events.push('mousemove');
    async function scripts() {
        if (started) return;
        started = true;
        events.forEach(type => window.removeEventListener(type, scripts));
        for (const previous of document.querySelectorAll('script[data-er-src],script[data-er-inline]')) {
            const current = document.createElement('script');
            for (const attr of previous.attributes) {
                if (!['type','data-er-src','data-er-inline','src'].includes(attr.name)) current.setAttribute(attr.name,attr.value);
            }
            if (previous.hasAttribute('data-er-inline')) {
                current.textContent = previous.textContent;
                previous.replaceWith(current);
                continue;
            }
            current.async = false;
            const loaded = new Promise(resolve => {current.onload = current.onerror = resolve;});
            current.src = previous.dataset.erSrc;
            previous.replaceWith(current);
            await loaded;
        }
    }
    events.forEach(type => window.addEventListener(type,scripts,{passive:true}));
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',wake,{once:true}); else wake();
})();
