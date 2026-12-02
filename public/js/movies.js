/*
 * Movie pages behaviour. ui.js opens and closes the dialogs ([data-dialog-open] / [data-dialog-close]);
 * this file only fills them and cleans up. No inline handlers: the CSP blocks them.
 *
 *  [data-preview-open]       inside a [data-preview-card]: copies that card into #movie-preview first
 *  dialog[data-trailer]      its iframe gets its src (data-src) when it opens and loses it on close,
 *                            so the video stops and nothing loads from YouTube until asked
 *  dialog[data-open-on-load] opens on page load (a message from the form inside it is waiting)
 *  [data-section-nav]        in-page links; the one for the section on screen gets aria-current
 */
(function () {
    'use strict';

    function text(card, name) {
        return card.getAttribute('data-' + name) || '';
    }

    function fillPreview(card) {
        var dialog = document.getElementById('movie-preview');
        if (!dialog) {
            return;
        }

        var titleLink = card.querySelector('.card-body h3 a');
        var title = text(card, 'title') || (titleLink ? titleLink.textContent.trim() : '');
        var image = text(card, 'image');
        var img = dialog.querySelector('[data-preview-image]');
        var hero = dialog.querySelector('.preview-hero');

        dialog.querySelector('[data-preview-title]').textContent = title;
        dialog.querySelector('[data-preview-year]').textContent = text(card, 'year');
        dialog.querySelector('[data-preview-rating]').textContent = text(card, 'rating');
        dialog.querySelector('[data-preview-overview]').textContent = text(card, 'overview');
        dialog.querySelector('[data-preview-link]').setAttribute('href', text(card, 'url'));
        dialog.querySelector('[data-preview-year]').hidden = text(card, 'year') === '';

        if (image) {
            img.hidden = false;
            img.src = image;
            hero.classList.remove('no-art');
        } else {
            img.hidden = true;
            img.removeAttribute('src');
            hero.classList.add('no-art');
        }
    }

    function setupPreview() {
        var dialog = document.getElementById('movie-preview');
        if (!dialog) {
            return;
        }

        // A broken image falls back to the gradient instead of an empty box.
        var img = dialog.querySelector('[data-preview-image]');
        img.addEventListener('error', function () {
            img.hidden = true;
            dialog.querySelector('.preview-hero').classList.add('no-art');
        });

        // Capture phase: runs before ui.js opens the dialog on the same click.
        document.addEventListener('click', function (event) {
            var opener = event.target.closest && event.target.closest('[data-preview-open]');
            if (!opener) {
                return;
            }
            var card = opener.closest('[data-preview-card]');
            if (card) {
                fillPreview(card);
            }
        }, true);
    }

    function setupTrailers() {
        document.querySelectorAll('dialog[data-trailer]').forEach(function (dialog) {
            var frame = dialog.querySelector('iframe[data-src]');
            if (!frame) {
                return;
            }

            document.addEventListener('click', function (event) {
                var opener = event.target.closest && event.target.closest('[data-dialog-open]');
                if (opener && opener.getAttribute('data-dialog-open') === dialog.id) {
                    frame.setAttribute('src', frame.getAttribute('data-src'));
                }
            }, true);

            // Navigating the frame away stops the video and its sound.
            dialog.addEventListener('close', function () {
                frame.setAttribute('src', 'about:blank');
            });
        });
    }

    function openWaitingDialogs() {
        document.querySelectorAll('dialog[data-open-on-load]').forEach(function (dialog) {
            if (typeof dialog.showModal === 'function' && !dialog.open) {
                dialog.showModal();
            }
        });
    }

    function setupSectionNav() {
        var nav = document.querySelector('[data-section-nav]');
        if (!nav) {
            return;
        }

        var links = Array.prototype.slice.call(nav.querySelectorAll('a[href^="#"]'));
        var targets = links.map(function (link) {
            return document.getElementById(link.getAttribute('href').slice(1));
        });
        var queued = false;

        // The current section is the last one whose heading has passed just under the sticky links.
        var update = function () {
            queued = false;
            var line = nav.getBoundingClientRect().bottom + 24;
            var current = -1;
            targets.forEach(function (target, index) {
                if (target && target.getBoundingClientRect().top <= line) {
                    current = index;
                }
            });
            links.forEach(function (link, index) {
                if (index === current) {
                    link.setAttribute('aria-current', 'true');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        };

        window.addEventListener('scroll', function () {
            if (!queued) {
                queued = true;
                window.requestAnimationFrame(update);
            }
        }, { passive: true });
        update();
    }

    document.addEventListener('DOMContentLoaded', function () {
        setupPreview();
        setupTrailers();
        setupSectionNav();
        openWaitingDialogs();
    });
})();
