/**
 * SIGMA — shared shell behaviour.
 * Mobile navigation drawer only; everything else is progressive enhancement.
 */
(function () {
    'use strict';

    const sidebar = document.getElementById('sidebar');
    const toggles = document.querySelectorAll('[data-drawer-toggle]');
    const menuBtn = document.querySelector('.menu-btn');

    if (!sidebar || !toggles.length) return;

    function setOpen(open) {
        sidebar.classList.toggle('open', open);

        toggles.forEach(function (el) {
            if (el.classList.contains('drawer-backdrop')) {
                el.hidden = !open;
                // allow the transition to run after unhiding
                requestAnimationFrame(function () {
                    el.classList.toggle('show', open);
                });
            } else {
                el.setAttribute('aria-expanded', String(open));
                el.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
            }
        });

        document.body.style.overflow = open ? 'hidden' : '';
    }

    toggles.forEach(function (el) {
        el.addEventListener('click', function () {
            setOpen(!sidebar.classList.contains('open'));
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && sidebar.classList.contains('open')) {
            setOpen(false);
            if (menuBtn) menuBtn.focus();
        }
    });

    // Close the drawer after navigating (mobile only)
    sidebar.addEventListener('click', function (e) {
        if (e.target.closest('a') && window.matchMedia('(max-width: 960px)').matches) {
            setOpen(false);
        }
    });

    window.matchMedia('(min-width: 961px)').addEventListener('change', function (e) {
        if (e.matches) setOpen(false);
    });
})();
