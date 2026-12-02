/*
 * Cinema UI behaviour shared by every page. No inline handlers (the CSP blocks them):
 * everything is wired here through data attributes.
 *
 *  [data-topbar]            on pages with body.has-hero, turns solid once the page scrolls
 *  [data-nav-search]        search form in the top bar that opens on the first click
 *  [data-ask-shortcut]      link to the assistant; Ctrl+K / Cmd+K follows it from anywhere
 *  [data-rail]              horizontal poster row; its .rail-btn.prev / .next scroll it
 *  [data-dialog-open="id"]  opens <dialog id="id">; [data-dialog-close] or a click on the backdrop closes it
 */
(function () {
    'use strict';

    var root = document.documentElement;
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function isRtl() {
        return root.getAttribute('dir') === 'rtl';
    }

    function isTyping(element) {
        return element && (/^(INPUT|TEXTAREA|SELECT)$/.test(element.tagName) || element.isContentEditable);
    }

    /* ---------- Top bar over a hero ---------- */
    function setupTopbar() {
        var bar = document.querySelector('[data-topbar]');
        if (!bar || !document.querySelector('.has-hero')) {
            return;
        }
        var update = function () {
            bar.classList.toggle('is-solid', window.scrollY > 40);
        };
        update();
        window.addEventListener('scroll', update, { passive: true });
    }

    /* ---------- Search in the top bar ---------- */
    function setupNavSearch() {
        document.querySelectorAll('[data-nav-search]').forEach(function (form) {
            var toggle = form.querySelector('[data-nav-search-toggle]');
            var input = form.querySelector('input[type="search"]');
            if (!toggle || !input) {
                return;
            }

            var open = function () {
                form.classList.add('is-open');
                toggle.setAttribute('aria-expanded', 'true');
                input.focus();
            };
            var close = function () {
                form.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            };

            // Closed: the first click opens the field. Open and empty: it closes. Open with text: it searches.
            toggle.addEventListener('click', function (event) {
                if (!form.classList.contains('is-open')) {
                    event.preventDefault();
                    open();
                } else if (input.value.trim() === '') {
                    event.preventDefault();
                    close();
                }
            });

            input.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    input.value = '';
                    close();
                    toggle.focus();
                }
            });

            document.addEventListener('click', function (event) {
                if (form.classList.contains('is-open') && !form.contains(event.target) && input.value.trim() === '') {
                    close();
                }
            });

            // "/" focuses search, as on most media sites.
            document.addEventListener('keydown', function (event) {
                if (event.key === '/' && !event.ctrlKey && !event.metaKey && !isTyping(document.activeElement)) {
                    event.preventDefault();
                    open();
                }
            });
        });
    }

    /* ---------- Ctrl+K opens Ask ---------- */
    function setupAskShortcut() {
        var link = document.querySelector('[data-ask-shortcut]');
        document.addEventListener('keydown', function (event) {
            if (!(event.ctrlKey || event.metaKey) || event.key.toLowerCase() !== 'k') {
                return;
            }
            event.preventDefault();
            // Already on the assistant page: jump to its question field.
            var field = document.querySelector('[data-ask-input]');
            if (field) {
                field.focus();
                return;
            }
            if (link) {
                window.location.href = link.href;
            }
        });
    }

    /* ---------- Poster rows ---------- */
    function setupRails() {
        document.querySelectorAll('[data-rail]').forEach(function (wrap) {
            var rail = wrap.querySelector('.rail');
            var prev = wrap.querySelector('.rail-btn.prev');
            var next = wrap.querySelector('.rail-btn.next');
            if (!rail) {
                return;
            }

            var update = function () {
                var max = rail.scrollWidth - rail.clientWidth - 2;
                var pos = Math.abs(rail.scrollLeft);
                if (prev) {
                    prev.disabled = pos <= 2;
                }
                if (next) {
                    next.disabled = pos >= max;
                }
            };

            var go = function (direction) {
                var step = (rail.clientWidth - 80) * direction * (isRtl() ? -1 : 1);
                rail.scrollBy({ left: step, behavior: reduceMotion ? 'auto' : 'smooth' });
            };

            if (prev) {
                prev.addEventListener('click', function () { go(-1); });
            }
            if (next) {
                next.addEventListener('click', function () { go(1); });
            }
            rail.addEventListener('scroll', update, { passive: true });
            window.addEventListener('resize', update);
            update();
        });
    }

    /* ---------- Dialogs ---------- */
    function setupDialogs() {
        document.addEventListener('click', function (event) {
            var opener = event.target.closest && event.target.closest('[data-dialog-open]');
            if (opener) {
                var dialog = document.getElementById(opener.getAttribute('data-dialog-open'));
                if (dialog && typeof dialog.showModal === 'function') {
                    event.preventDefault();
                    dialog.showModal();
                }
                return;
            }

            var closer = event.target.closest && event.target.closest('[data-dialog-close]');
            if (closer) {
                var parent = closer.closest('dialog');
                if (parent) {
                    parent.close();
                }
                return;
            }

            // A click on the dark backdrop lands on the <dialog> element itself.
            if (event.target.tagName === 'DIALOG' && event.target.classList.contains('ui-dialog')) {
                event.target.close();
            }
        });
    }

    /* ---------- <details> dropdowns (account menu, language and theme) ---------- */
    // Escape or a click outside closes an open dropdown. Only details with a summary that
    // works as a menu button: .menu, and any details marked data-dropdown.
    function setupDropdowns() {
        var selector = 'details.menu[open], details[data-dropdown][open]';

        document.addEventListener('click', function (event) {
            document.querySelectorAll(selector).forEach(function (details) {
                if (!details.contains(event.target)) {
                    details.removeAttribute('open');
                }
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') {
                return;
            }
            document.querySelectorAll(selector).forEach(function (details) {
                details.removeAttribute('open');
                var summary = details.querySelector('summary');
                if (summary && details.contains(document.activeElement)) {
                    summary.focus();
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        setupDropdowns();
        setupTopbar();
        setupNavSearch();
        setupAskShortcut();
        setupRails();
        setupDialogs();
    });
})();
