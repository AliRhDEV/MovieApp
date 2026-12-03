/*
 * «Ask MovieApp» (S4-21): example chips fill the box, and while the answer is prepared the
 * page shows the three steps (NFR-2). The Content-Security-Policy blocks inline handlers.
 */
(function () {
    'use strict';

    document.addEventListener('click', function (event) {
        var chip = event.target.closest ? event.target.closest('[data-example]') : null;
        var box = document.getElementById('assistant-prompt');
        if (chip && box) {
            box.value = chip.getAttribute('data-example');
            box.focus();
        }
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.hasAttribute || !form.hasAttribute('data-assistant-form')) {
            return;
        }

        var button = form.querySelector('button[type="submit"]');
        if (button) {
            button.disabled = true;
        }

        var progress = document.querySelector('.assistant-progress');
        if (!progress) {
            return;
        }

        var steps = [];
        try {
            steps = JSON.parse(progress.getAttribute('data-steps') || '[]');
        } catch (error) {
            steps = [];
        }

        var index = 0;
        progress.hidden = false;
        progress.textContent = steps[0] || '';
        window.setInterval(function () {
            index = Math.min(index + 1, steps.length - 1);
            progress.textContent = steps[index] || '';
        }, 2500);
    });

    // Final defense: action chips fill the action box.
    document.addEventListener('click', function (event) {
        var chip = event.target.closest ? event.target.closest('[data-action-example]') : null;
        var box = document.getElementById('assistant-action');
        if (chip && box) {
            box.value = chip.getAttribute('data-action-example');
            box.focus();
        }
    });

    // One click only: Prepare, Confirm and Cancel are disabled while the page is sent.
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.hasAttribute || !form.hasAttribute('data-action-form')) {
            return;
        }

        var button = form.querySelector('button[type="submit"]');
        if (button) {
            button.disabled = true;
        }
    });
})();
