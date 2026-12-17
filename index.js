/* SIGMA dashboard — count-up on the KPI numbers. */
(function () {
    'use strict';

    const targets = document.querySelectorAll('.kpi-value[data-count]');
    if (!targets.length) return;

    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function run(el) {
        const end = Number(el.dataset.count);
        if (!Number.isFinite(end)) return;

        if (reduce) {
            el.textContent = end.toLocaleString();
            return;
        }

        const duration = 700;
        const start = performance.now();

        function tick(now) {
            const p = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - p, 3);
            el.textContent = Math.round(end * eased).toLocaleString();
            if (p < 1) requestAnimationFrame(tick);
        }

        requestAnimationFrame(tick);
    }

    const io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                run(entry.target);
                io.unobserve(entry.target);
            }
        });
    }, { threshold: 0.4 });

    targets.forEach(function (el) { io.observe(el); });
})();
