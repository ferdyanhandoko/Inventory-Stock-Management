/* ---------- Update stock: search, filter, steppers, confirm ---------- */
(function () {
    'use strict';

    /* Stepper buttons (±) ---------------------------------------- */
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.stepper-btn');
        if (!btn) return;

        const input = btn.parentElement.querySelector('.stepper-input');
        if (!input) return;

        const step = Number(btn.dataset.step) || 1;
        const current = Number(input.value) || 0;
        input.value = Math.max(1, current + step);
    });

    /* Live filter ----------------------------------------------- */
    const search = document.getElementById('stock-search');
    const filter = document.getElementById('stock-filter');
    const meta = document.getElementById('result-meta');
    const empty = document.getElementById('no-results');
    const rows = Array.from(document.querySelectorAll('.stock-table tbody tr'));

    if (!search || !rows.length) return;

    const total = rows.length;

    function apply() {
        const term = (search.value || '').trim().toLowerCase();
        const category = (filter.value || '').toLowerCase();
        let visible = 0;

        rows.forEach(function (row) {
            if (!row.dataset.name) return; // skip the "empty" placeholder row
            const ok = (!term ||
                row.dataset.name.includes(term) ||
                row.dataset.category.includes(term)) &&
                (!category || row.dataset.category === category);

            row.hidden = !ok;
            if (ok) visible++;
        });

        if (empty) empty.hidden = visible !== 0;
        if (meta) {
            meta.textContent = visible === total
                ? total + ' items'
                : visible + ' of ' + total + ' items';
        }
    }

    let raf;
    function schedule() {
        cancelAnimationFrame(raf);
        raf = requestAnimationFrame(apply);
    }

    search.addEventListener('input', schedule);
    filter.addEventListener('change', schedule);

    apply();
})();

/* Confirm before applying a change */
function confirmUpdate(form) {
    const qty = Number(form.perubahan.value);
    const aksi = form.aksi.value;

    if (!Number.isFinite(qty) || qty <= 0) {
        form.perubahan.focus();
        return false;
    }

    form.querySelector('button[type="submit"]').disabled = true;
    return true;
}
