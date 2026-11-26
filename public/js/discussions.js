/*
 * Discussion room page (S3-11): send messages without reloading and check for new ones every 5 seconds.
 * Plain JavaScript, no framework. Without JavaScript the page still works: the form posts and reloads.
 * Message text is always written with textContent, never innerHTML, so it can never run as HTML.
 */
(function () {
    'use strict';

    var room = document.querySelector('[data-discussion-room]');
    if (!room) {
        return;
    }

    var POLL_EVERY_MS = 5000;
    var STOP_AFTER_IDLE_MS = 10 * 60 * 1000;
    var MAX_LENGTH = 1000;

    var list = room.querySelector('[data-message-list]');
    var liveRegion = room.querySelector('[data-live-region]');
    var form = room.querySelector('[data-message-form]');
    var textarea = form ? form.querySelector('textarea') : null;
    var counter = form ? form.querySelector('[data-counter]') : null;
    var formError = form ? form.querySelector('[data-form-error]') : null;
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    var lastId = Number(room.dataset.lastId || 0);
    var lastActivity = Date.now();
    var timer = null;
    var polling = room.dataset.polling === 'on';

    // Texts in the page language, written by discussions/show.blade.php (S3-31). English is the fallback.
    var i18n = {};
    try {
        i18n = JSON.parse(room.dataset.i18n || '{}');
    } catch (error) {
        i18n = {};
    }

    function t(key, fallback) {
        return i18n[key] || fallback;
    }

    // Arabic keeps Western digits (S3-31 FR-6).
    var pageLang = document.documentElement.lang || 'en';
    var timeLocale = pageLang === 'ar' ? 'ar-u-nu-latn' : pageLang;

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined) {
            node.textContent = text;
        }
        return node;
    }

    function relativeTime(iso) {
        var seconds = Math.round((Date.now() - new Date(iso).getTime()) / 1000);
        if (seconds < 60) {
            return t('justNow', 'just now');
        }
        return new Date(iso).toLocaleTimeString(timeLocale, { hour: '2-digit', minute: '2-digit' });
    }

    /* Same markup as resources/views/discussions/partials/message.blade.php. */
    function buildMessage(message) {
        var item = el('li', 'chat-message' + (message.isMine ? ' is-mine' : ''));
        item.id = 'message-' + message.id;
        item.dataset.messageId = String(message.id);

        if (!message.isMine) {
            if (message.user.avatarUrl) {
                var img = el('img', 'avatar avatar-sm');
                img.src = message.user.avatarUrl;
                img.alt = '';
                item.appendChild(img);
            } else {
                var initial = el('span', 'avatar avatar-sm', message.user.name.charAt(0).toUpperCase());
                initial.setAttribute('aria-hidden', 'true');
                item.appendChild(initial);
            }
        }

        var bubble = el('div', 'chat-bubble');
        var meta = el('p', 'chat-meta');
        var author = el('a', '', message.isMine ? t('you', 'You') : message.user.name);
        author.href = '/users/' + message.user.id;
        var time = el('time', '', relativeTime(message.createdAt));
        time.setAttribute('datetime', message.createdAt);
        meta.appendChild(author);
        meta.appendChild(time);
        if (message.isHidden) {
            meta.appendChild(el('span', 'badge badge-danger', t('hidden', 'Hidden')));
        }
        bubble.appendChild(meta);

        // textContent + CSS "white-space: pre-line" keeps line breaks without ever parsing HTML.
        bubble.appendChild(el('p', 'chat-body chat-body-plain', message.body));

        if (message.isMine) {
            var deleteForm = el('form', 'chat-delete');
            deleteForm.method = 'POST';
            deleteForm.action = room.dataset.deleteUrl.replace('__ID__', String(message.id));
            var tokenInput = el('input');
            tokenInput.type = 'hidden';
            tokenInput.name = '_token';
            tokenInput.value = csrfToken;
            var methodInput = el('input');
            methodInput.type = 'hidden';
            methodInput.name = '_method';
            methodInput.value = 'DELETE';
            var button = el('button', 'btn btn-ghost btn-sm', t('delete', 'Delete'));
            button.type = 'submit';
            button.setAttribute('aria-label', t('deleteYourMessage', 'Delete your message'));
            deleteForm.appendChild(tokenInput);
            deleteForm.appendChild(methodInput);
            deleteForm.appendChild(button);
            bubble.appendChild(deleteForm);
        }

        item.appendChild(bubble);
        return item;
    }

    function appendMessages(messages, announce) {
        var added = 0;
        messages.forEach(function (message) {
            if (document.getElementById('message-' + message.id)) {
                return; // already on the page (for example our own message)
            }
            list.appendChild(buildMessage(message));
            lastId = Math.max(lastId, message.id);
            added++;
        });

        if (added > 0) {
            var emptyNote = room.querySelector('[data-empty-note]');
            if (emptyNote) {
                emptyNote.remove();
            }
            list.lastElementChild.scrollIntoView({ block: 'nearest' });
            if (announce) {
                liveRegion.textContent = added === 1
                    ? t('oneNewMessage', '1 new message')
                    : t('newMessages', ':count new messages').replace(':count', String(added));
            }
        }
    }

    function poll() {
        return fetch(room.dataset.pollUrl + '?after=' + lastId, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Polling failed with ' + response.status);
                }
                return response.json();
            })
            .then(function (data) {
                appendMessages(data.messages || [], true);
            })
            .catch(function () {
                /* Network hiccup or 429: try again on the next tick. */
            });
    }

    function schedule() {
        clearTimeout(timer);
        if (!polling || document.visibilityState !== 'visible') {
            return; // paused while the tab is hidden
        }
        if (Date.now() - lastActivity > STOP_AFTER_IDLE_MS) {
            return; // stopped after 10 minutes without activity; resumes on focus
        }
        timer = setTimeout(function () {
            poll().then(schedule);
        }, POLL_EVERY_MS);
    }

    function markActive() {
        var wasIdle = Date.now() - lastActivity > STOP_AFTER_IDLE_MS;
        lastActivity = Date.now();
        if (wasIdle) {
            schedule();
        }
    }

    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
            lastActivity = Date.now();
            if (polling) {
                poll().then(schedule);
            }
        } else {
            clearTimeout(timer);
        }
    });
    window.addEventListener('focus', markActive);
    document.addEventListener('keydown', markActive);
    document.addEventListener('pointerdown', markActive);

    if (form && textarea) {
        var updateCounter = function () {
            counter.textContent = textarea.value.length + ' / ' + MAX_LENGTH;
        };
        textarea.addEventListener('input', updateCounter);
        updateCounter();

        // Enter sends, Shift+Enter makes a new line (UI-2).
        textarea.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
                event.preventDefault();
                form.requestSubmit();
            }
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var body = textarea.value.trim();
            if (body === '') {
                return;
            }
            formError.hidden = true;

            fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ body: body }),
            })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { status: response.status, data: data };
                    });
                })
                .then(function (result) {
                    if (result.status === 201) {
                        textarea.value = '';
                        updateCounter();
                        appendMessages([result.data.message], false);
                        return;
                    }
                    var text = (result.data.errors && result.data.errors.body && result.data.errors.body[0])
                        || result.data.message
                        || t('couldNotSend', 'Your message could not be sent.');
                    if (result.status === 429) {
                        text = t('tooFast', 'You are sending messages too fast. Please wait a moment.');
                    }
                    formError.textContent = text;
                    formError.hidden = false;
                })
                .catch(function () {
                    formError.textContent = t('checkConnection', 'Your message could not be sent. Check your connection.');
                    formError.hidden = false;
                });
        });
    }

    if (list.lastElementChild) {
        list.lastElementChild.scrollIntoView({ block: 'nearest' });
    }
    schedule();
})();
