/* Profile: upload the chosen photo as soon as it is picked. */
(function () {
    'use strict';

    const input = document.querySelector('[data-autosubmit]');
    if (!input) return;

    input.addEventListener('change', function () {
        if (input.files && input.files.length) {
            input.form.submit();
        }
    });
})();
