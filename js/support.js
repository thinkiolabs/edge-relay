(() => {
    'use strict';
    const list = document.querySelector('[data-er-support-list]');
    if (!list) return;
    const form = document.querySelector('.er-support-search');
    const grid = list.querySelector('.er-support-grid');
    const stop = new Set(list.dataset.stop.split(' '));
    const cards = Array.from(grid.children, card => ({
        card, index: JSON.parse(card.dataset.index)
    }));
    const normalize = value => value.normalize('NFD').replace(/\p{M}+/gu, '').toLowerCase();
    function update() {
        const query = form.elements.er_q.value.trim();
        const topic = form.elements.er_topic.value;
        const browse = document.querySelector('[data-er-browse]');
        if (browse) {
            browse.hidden = Boolean(query || topic);
            list.hidden = !browse.hidden;
        }
        const words = [...new Set((normalize(query).match(/[\p{L}\p{N}]+/gu) || []).filter(word => !stop.has(word)))];
        let count = 0;
        const ranked = cards.map(({card, index}) => {
            let score = 1;
            for (const word of words) {
                const weight = index.reduce((sum, text, i) => sum + (text.includes(word) ? [8, 4, 1][i] : 0), 0);
                if (!weight) { score = 0; break; }
                score += weight;
            }
            card.hidden = score === 0 || Boolean(topic && topic !== card.dataset.topic);
            if (!card.hidden) count++;
            const jumpList = card.querySelector('.er-result-sections');
            if (jumpList) {
                let visible = 0;
                const jumpTerms = words.filter(word => !card.dataset.scope.includes(word));
                for (const item of jumpList.children) {
                    item.hidden = card.hidden || !jumpTerms.length || !jumpTerms.every(word => item.dataset.jump.includes(word));
                    if (!item.hidden) visible++;
                }
                jumpList.hidden = visible === 0;
            }
            return {card, score};
        });
        ranked.sort((a,b) => b.score - a.score).forEach(({card}) => grid.append(card));
        list.querySelector('[data-er-count]').textContent = String(count);
        list.querySelector('[data-er-empty]').hidden = count > 0;
    }
    function syncURL() {
        const url = new URL(location.href);
        url.searchParams.delete('guide');
        for (const name of ['er_q', 'er_topic']) {
            const value = form.elements[name].value.trim();
            if (value) url.searchParams.set(name, value); else url.searchParams.delete(name);
        }
        history.replaceState(null, '', url);
    }
    form.addEventListener('input', () => { update(); syncURL(); });
    form.addEventListener('submit', event => { event.preventDefault(); update(); syncURL(); });
})();

