/*
 * «Copy» buttons (S4-06 UI-1). The Content-Security-Policy blocks inline handlers, so a button
 * carries data-copy-target="id of the input" and data-copied-label="text shown after copying".
 */
(function () {
    'use strict';

    document.addEventListener('click', function (event) {
        var button = event.target.closest ? event.target.closest('[data-copy-target]') : null;
        if (!button) {
            return;
        }

        var input = document.getElementById(button.getAttribute('data-copy-target'));
        if (!input) {
            return;
        }

        var done = function () {
            var label = button.getAttribute('data-copied-label');
            if (label) {
                button.textContent = label;
            }
        };

        input.select();
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(input.value).then(done, function () {
                document.execCommand('copy');
                done();
            });
        } else {
            document.execCommand('copy');
            done();
        }
    });
})();
