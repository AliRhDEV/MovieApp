/*
 * Theme switch (S3-32 FR-2). partials/theme-script already applied the theme before the page was drawn;
 * this file reacts to the System / Light / Dark radios. Members' choice is also saved to their account.
 */
(function () {
    'use strict';

    var root = document.documentElement;

    function apply(theme) {
        if (theme === 'light' || theme === 'dark') {
            root.setAttribute('data-theme', theme);
        } else {
            root.removeAttribute('data-theme');
        }
        try {
            localStorage.setItem('theme', theme);
        } catch (e) {
            /* Private mode: the theme still applies for this page. */
        }
    }

    document.addEventListener('change', function (event) {
        var input = event.target;
        if (!input.matches || !input.matches('.theme-switcher input[name="theme"]')) {
            return;
        }
        apply(input.value);

        var form = input.form;
        if (form && form.hasAttribute('data-save')) {
            fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                body: new FormData(form),
            }).catch(function () {
                /* Offline: the choice is kept in this browser and saved next time. */
            });
        }
    });

    // Dark style (Noir or Midnight): kept in this browser only, never sent to the server.
    function applyPalette(palette) {
        if (palette === 'midnight') {
            root.setAttribute('data-palette', 'midnight');
        } else {
            root.removeAttribute('data-palette');
        }
        try {
            localStorage.setItem('palette', palette === 'midnight' ? 'midnight' : 'noir');
        } catch (e) {}
        document.querySelectorAll('[data-palette-set]').forEach(function (button) {
            button.setAttribute('aria-pressed', String(button.getAttribute('data-palette-set') === (palette === 'midnight' ? 'midnight' : 'noir')));
        });
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest && event.target.closest('[data-palette-set]');
        if (button) {
            applyPalette(button.getAttribute('data-palette-set'));
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-palette-switcher]').forEach(function (group) {
            group.hidden = false;
        });
        applyPalette(root.getAttribute('data-palette') === 'midnight' ? 'midnight' : 'noir');
    });

    // Guests: tick the radio that matches the choice saved in this browser.
    document.addEventListener('DOMContentLoaded', function () {
        if (root.hasAttribute('data-theme-account')) {
            return;
        }
        var saved = 'system';
        try {
            saved = localStorage.getItem('theme') || 'system';
        } catch (e) {}
        document.querySelectorAll('.theme-switcher input[name="theme"]').forEach(function (input) {
            input.checked = input.value === saved;
        });
    });
})();