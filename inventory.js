/* ---------- Inventory: search, category filter, sorting ---------- */
(function () {
    'use strict';

    const grid = document.getElementById('stock-grid');
    if (!grid) return;

    const search = document.getElementById('stock-search');
    const filter = document.getElementById('stock-filter');
    const sort = document.getElementById('stock-sort');
    const meta = document.getElementById('result-meta');
    const empty = document.getElementById('no-results');

    const cards = Array.from(grid.querySelectorAll('.stock-card'));
    const total = cards.length;

    function apply() {
        const term = (search.value || '').trim().toLowerCase();
        const category = filter.value.toLowerCase();
        let visible = 0;

        cards.forEach(function (card) {
            const name = card.dataset.name || '';
            const cat = card.dataset.category || '';

            const ok = (!term || name.includes(term) || cat.includes(term)) &&
                       (!category || cat === category);

            card.hidden = !ok;
            if (ok) visible++;
        });

        // Sort the visible order by re-appending nodes.
        const mode = sort.value;
        const sorted = cards.slice().sort(function (a, b) {
            if (mode === 'qty-asc') return Number(a.dataset.qty) - Number(b.dataset.qty);
            if (mode === 'qty-desc') return Number(b.dataset.qty) - Number(a.dataset.qty);
            if (mode === 'recent') return Number(b.dataset.updated) - Number(a.dataset.updated);
            return (a.dataset.name || '').localeCompare(b.dataset.name || '');
        });

        sorted.forEach(function (card) { grid.appendChild(card); });

        if (empty) empty.hidden = visible !== 0;
        if (meta) {
            meta.innerHTML = visible === total
                ? 'Showing <strong>' + total + '</strong> item' + (total === 1 ? '' : 's')
                : 'Showing <strong>' + visible + '</strong> of ' + total + ' items';
        }
    }

    let raf;
    function schedule() {
        cancelAnimationFrame(raf);
        raf = requestAnimationFrame(apply);
    }

    [search, filter, sort].forEach(function (el) {
        if (!el) return;
        el.addEventListener('input', schedule);
        el.addEventListener('change', schedule);
    });

    apply();
})();
