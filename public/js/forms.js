// S4-18 FR-4: lock the submit button while a form is sent. Opt out with data-no-lock.
(function () {
    'use strict';
    var saving = document.currentScript.getAttribute('data-saving');

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (form.method === 'get' || form.target === '_blank' || form.hasAttribute('data-no-lock')) return;
        if (form.hasAttribute('data-locked')) return event.preventDefault();
        var button = event.submitter || form.querySelector('[type=submit], button:not([type])');

        // Wait one tick: other scripts may cancel, and the button's value must still be sent.
        setTimeout(function () {
            if (event.defaultPrevented || !button) return;
            form.setAttribute('data-locked', '');
            button.lockedHtml = button.innerHTML;
            button.setAttribute('data-busy', '');
            button.setAttribute('aria-busy', 'true');
            button.disabled = true;
            var text = button.textContent.trim() && !button.classList.contains('btn-icon') ? saving : '';
            button.innerHTML = '<span class="spinner" aria-hidden="true"></span>';
            button.append(text);
        });
    });

    // The back button restores the page as it was left: unlock it.
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('[data-locked]').forEach(function (form) { form.removeAttribute('data-locked'); });
        document.querySelectorAll('[data-busy]').forEach(function (button) {
            button.innerHTML = button.lockedHtml;
            button.disabled = false;
            button.removeAttribute('data-busy');
            button.removeAttribute('aria-busy');
        });
    });
})();
