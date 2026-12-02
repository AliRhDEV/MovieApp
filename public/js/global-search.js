/*
 * Search box in the top bar (S4-16): suggestions after 2 characters, 250 ms after the last key.
 * Plain JavaScript, no framework. Old requests are cancelled with AbortController (NFR-3).
 * Follows the ARIA combobox pattern: role="combobox" input, listbox with options, aria-activedescendant.
 * Texts are written with textContent and createTextNode, never innerHTML, so a name can never run as HTML.
 * Without JavaScript the icon is a normal link to /search.
 */
(function () {
    'use strict';

    var root = document.querySelector('[data-global-search]');
    if (!root) {
        return;
    }

    var DEBOUNCE_MS = 250;
    var MIN_LENGTH = 2;
    var GROUPS = ['movies', 'people', 'members', 'lists', 'rooms'];

    var toggle = root.querySelector('[data-search-toggle]');
    var panel = root.querySelector('[data-search-panel]');
    var form = panel.querySelector('form');
    var input = panel.querySelector('input');
    var list = panel.querySelector('[role="listbox"]');
    var note = panel.querySelector('[data-search-note]');
    var status = panel.querySelector('[data-search-status]');
    var iconTemplate = panel.querySelector('[data-search-icons]');
    var suggestUrl = root.dataset.suggestUrl;
    var searchUrl = root.dataset.searchUrl;
    var labels = {};
    try {
        labels = JSON.parse(root.dataset.labels || '{}');
    } catch (e) {
        labels = {};
    }

    var timer = null;
    var controller = null;
    var options = [];
    var activeIndex = -1;
    var counter = 0;

    function text(key, query) {
        return String(labels[key] || '').replace(':query', query || '');
    }

    function icon(group) {
        var source = iconTemplate && iconTemplate.content.querySelector('[data-icon="' + group + '"]');
        return source ? source.cloneNode(true) : document.createElement('span');
    }

    function escapeRegExp(value) {
        return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    /** Writes the text into the element and wraps the matching part in <mark> (UI-1). */
    function writeMarked(element, value, query) {
        var parts = String(value).split(new RegExp('(' + escapeRegExp(query) + ')', 'i'));
        parts.forEach(function (part, index) {
            if (part === '') {
                return;
            }
            if (index % 2 === 1) {
                var mark = document.createElement('mark');
                mark.textContent = part;
                element.appendChild(mark);
            } else {
                element.appendChild(document.createTextNode(part));
            }
        });
    }

    function clearList() {
        list.textContent = '';
        list.hidden = true;
        options = [];
        setActive(-1);
        input.setAttribute('aria-expanded', 'false');
    }

    function setNote(message) {
        note.textContent = message || '';
        note.hidden = !message;
    }

    function setActive(index) {
        if (options[activeIndex]) {
            options[activeIndex].classList.remove('is-active');
            options[activeIndex].setAttribute('aria-selected', 'false');
        }
        activeIndex = index;
        if (options[index]) {
            options[index].classList.add('is-active');
            options[index].setAttribute('aria-selected', 'true');
            input.setAttribute('aria-activedescendant', options[index].id);
            options[index].scrollIntoView({ block: 'nearest' });
        } else {
            input.setAttribute('aria-activedescendant', '');
        }
    }

    function makeOption(item, group, query) {
        var link = document.createElement('a');
        link.className = 'search-row';
        link.href = item.url;
        link.setAttribute('role', 'option');
        link.setAttribute('aria-selected', 'false');
        link.id = 'global-search-option-' + (counter += 1);
        link.tabIndex = -1;

        var thumb;
        if (item.image) {
            thumb = document.createElement('img');
            thumb.className = 'search-thumb';
            thumb.alt = '';
            thumb.loading = 'lazy';
            thumb.width = 36;
            thumb.height = 54;
            thumb.src = item.image;
        } else {
            thumb = document.createElement('span');
            thumb.className = 'search-thumb search-thumb-icon';
            thumb.setAttribute('aria-hidden', 'true');
            thumb.appendChild(icon(group));
        }
        link.appendChild(thumb);

        var body = document.createElement('span');
        body.className = 'search-text';
        var title = document.createElement('span');
        title.className = 'search-title';
        writeMarked(title, item.title, query);
        body.appendChild(title);
        if (item.subtitle) {
            var sub = document.createElement('span');
            sub.className = 'search-sub';
            sub.textContent = item.subtitle;
            body.appendChild(sub);
        }
        link.appendChild(body);

        link.addEventListener('mousemove', function () {
            var index = options.indexOf(link);
            if (index !== activeIndex) {
                setActive(index);
            }
        });

        return link;
    }

    function render(data, query) {
        list.textContent = '';
        options = [];
        var total = 0;

        GROUPS.forEach(function (group) {
            var items = Array.isArray(data[group]) ? data[group] : [];
            if (items.length === 0) {
                return;
            }
            var wrapper = document.createElement('div');
            wrapper.setAttribute('role', 'group');
            wrapper.className = 'global-search-group';
            var heading = document.createElement('p');
            heading.className = 'global-search-heading';
            heading.id = 'global-search-group-' + group;
            heading.appendChild(icon(group));
            heading.appendChild(document.createTextNode(' ' + (labels[group] || group)));
            wrapper.setAttribute('aria-labelledby', heading.id);
            wrapper.appendChild(heading);
            items.forEach(function (item) {
                var option = makeOption(item, group, query);
                wrapper.appendChild(option);
                options.push(option);
                total += 1;
            });
            list.appendChild(wrapper);
        });

        setNote(data.unavailable ? text('unavailable') : (total === 0 ? text('noResults', query) : ''));

        if (total > 0) {
            // Last option: the full results page.
            var all = document.createElement('a');
            all.className = 'search-row search-all';
            all.href = searchUrl + '?q=' + encodeURIComponent(query);
            all.setAttribute('role', 'option');
            all.setAttribute('aria-selected', 'false');
            all.id = 'global-search-option-' + (counter += 1);
            all.tabIndex = -1;
            all.textContent = text('seeAll', query);
            list.appendChild(all);
            options.push(all);
        }

        list.hidden = options.length === 0;
        input.setAttribute('aria-expanded', options.length > 0 ? 'true' : 'false');
        setActive(-1);

        var key = total === 1 ? 'resultsOne' : 'resultsMany';
        status.textContent = total === 0 ? text('noResults', query) : text(key).replace(':count', String(total));
    }

    function search(query) {
        if (controller) {
            controller.abort();
        }
        controller = new AbortController();
        var current = controller;
        status.textContent = text('searching');

        fetch(suggestUrl + '?q=' + encodeURIComponent(query), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            signal: current.signal,
        }).then(function (response) {
            if (response.status === 429) {
                throw new Error('busy');
            }
            if (!response.ok) {
                throw new Error('failed');
            }
            return response.json();
        }).then(function (data) {
            if (input.value.trim() === query) {
                render(data, query);
            }
        }).catch(function (error) {
            if (error && error.name === 'AbortError') {
                return;
            }
            clearList();
            setNote(error && error.message === 'busy' ? text('busy') : text('failed'));
            status.textContent = note.textContent;
        });
    }

    function onInput() {
        window.clearTimeout(timer);
        var query = input.value.trim();
        if (query.length < MIN_LENGTH) {
            if (controller) {
                controller.abort();
            }
            clearList();
            setNote('');
            status.textContent = '';
            return;
        }
        timer = window.setTimeout(function () { search(query); }, DEBOUNCE_MS);
    }

    function open() {
        panel.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        input.focus();
        input.select();
    }

    function close(returnFocus) {
        window.clearTimeout(timer);
        if (controller) {
            controller.abort();
        }
        panel.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        clearList();
        setNote('');
        status.textContent = '';
        if (returnFocus) {
            toggle.focus();
        }
    }

    toggle.addEventListener('click', function (event) {
        event.preventDefault();
        if (panel.hidden) {
            open();
        } else {
            close(true);
        }
    });

    input.addEventListener('input', onInput);

    input.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            if (options.length === 0) {
                return;
            }
            event.preventDefault();
            var step = event.key === 'ArrowDown' ? 1 : -1;
            var next = activeIndex + step;
            if (next >= options.length) {
                next = 0;
            } else if (next < 0) {
                next = options.length - 1;
            }
            setActive(next);
        } else if (event.key === 'Enter') {
            if (options[activeIndex]) {
                event.preventDefault();
                window.location.href = options[activeIndex].href;
            } else if (input.value.trim().length < MIN_LENGTH) {
                event.preventDefault();
            }
        } else if (event.key === 'Escape') {
            event.preventDefault();
            close(true);
        }
    });

    form.addEventListener('submit', function (event) {
        if (input.value.trim().length < MIN_LENGTH) {
            event.preventDefault();
        }
    });

    document.addEventListener('click', function (event) {
        if (!panel.hidden && !root.contains(event.target)) {
            close(false);
        }
    });

    // "/" opens the search from anywhere, unless the person is typing.
    document.addEventListener('keydown', function (event) {
        if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) {
            return;
        }
        var target = event.target;
        var tag = target && target.tagName ? target.tagName.toLowerCase() : '';
        if (tag === 'input' || tag === 'textarea' || tag === 'select' || (target && target.isContentEditable)) {
            return;
        }
        event.preventDefault();
        open();
    });
}());
