/*
 * Asks before a destructive form is sent (S3-34). The Content-Security-Policy blocks inline handlers
 * such as onsubmit="return confirm(…)", so forms carry data-confirm="Question?" instead.
 */
(function () {
    'use strict';

    document.addEventListener('submit', function (event) {
        var form = event.target;
        var message = form && form.getAttribute ? form.getAttribute('data-confirm') : null;

        if (message && !window.confirm(message)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);
})();
