/*
 * Actor connections (S4-24).
 *  - Two person pickers with suggestions (the S4-16 search route, people only).
 *  - "Find a connection": asks /connections/path and draws the chain with D3 (people as round photos, movies as posters).
 *  - "Explore": a force-directed network of one person's co-stars; a click shows the next person's co-stars (max 60 people).
 * All text comes from data-labels (translated in the view). Everything is added with textContent or attributes, never
 * innerHTML, so a name from TMDB can never run as markup. D3 v7 is public/js/vendor/d3.min.js (same origin, as the CSP needs).
 */
(() => {
    'use strict';

    const root = document.querySelector('[data-connections]');
    const d3 = window.d3;

    if (!root || !d3) {
        return;
    }

    const labels = JSON.parse(root.dataset.labels || '{}');
    const maxNodes = parseInt(root.dataset.maxNodes || '60', 10);
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const statusEl = root.querySelector('[data-status]');

    /** "Hello :name" + {name: 'x'} */
    const say = (key, vars = {}) => Object.entries(vars).reduce(
        (text, [name, value]) => text.split(':' + name).join(String(value)),
        labels[key] || '',
    );

    const announce = (text) => {
        statusEl.textContent = '';
        window.setTimeout(() => { statusEl.textContent = text; }, 30);
    };

    const el = (tag, attrs = {}, text = null) => {
        const node = document.createElement(tag);
        Object.entries(attrs).forEach(([name, value]) => node.setAttribute(name, value));
        if (text !== null) {
            node.textContent = text;
        }
        return node;
    };

    const getJson = async (url, signal) => {
        const response = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', signal });
        let body = null;
        try { body = await response.json(); } catch (e) { body = null; }
        return { status: response.status, ok: response.ok, body };
    };

    /** The sentence for a failed request. */
    const errorText = (result) => {
        if (result.status === 429) { return say('busy'); }
        if (result.status === 503) { return say('unavailable'); }
        const errors = result.body && result.body.errors;
        if (errors) { return Object.values(errors)[0][0]; }
        return (result.body && result.body.message) || say('failed');
    };

    // ------------------------------------------------------------------ pickers

    class Picker {
        constructor(box) {
            this.box = box;
            this.input = box.querySelector('[data-picker-input]');
            this.hidden = box.querySelector('[data-picker-value]');
            this.list = box.querySelector('[data-picker-list]');
            this.timer = null;
            this.controller = null;
            this.items = [];
            this.active = -1;

            this.input.addEventListener('input', () => this.onType());
            this.input.addEventListener('keydown', (event) => this.onKey(event));
            this.input.addEventListener('blur', () => window.setTimeout(() => this.close(), 150));
            this.list.addEventListener('mousedown', (event) => event.preventDefault());
        }

        get id() { return this.hidden.value ? parseInt(this.hidden.value, 10) : null; }

        set(person) {
            this.hidden.value = String(person.id);
            this.input.value = person.title;
            this.close();
        }

        onType() {
            this.hidden.value = '';
            window.clearTimeout(this.timer);
            const query = this.input.value.trim();

            if (query.length < 2) {
                this.close();
                return;
            }

            this.timer = window.setTimeout(() => this.search(query), 250);
        }

        async search(query) {
            if (this.controller) { this.controller.abort(); }
            this.controller = new AbortController();

            try {
                const url = root.dataset.suggestUrl + '?q=' + encodeURIComponent(query) + '&limit=8';
                const result = await getJson(url, this.controller.signal);

                if (!result.ok) {
                    this.render([], say('pickerFailed'));
                    return;
                }

                const people = (result.body.people || [])
                    .map((person) => ({ ...person, id: parseInt((person.url.match(/\/people\/(\d+)/) || [])[1], 10) }))
                    .filter((person) => Number.isInteger(person.id));

                this.render(people, people.length ? '' : say('noResults', { query }));
            } catch (error) {
                if (error.name !== 'AbortError') { this.render([], say('pickerFailed')); }
            }
        }

        render(people, note) {
            this.items = people;
            this.active = -1;
            this.list.replaceChildren();

            people.forEach((person, index) => {
                const option = el('div', { role: 'option', id: this.list.id + '-' + index, 'aria-selected': 'false', class: 'cx-option' });
                if (person.image) {
                    const img = el('img', { src: person.image, alt: '', width: '32', height: '32', loading: 'lazy' });
                    option.append(img);
                }
                const text = el('span', { class: 'cx-option-text' });
                text.append(el('span', { class: 'cx-option-title' }, person.title));
                if (person.subtitle) { text.append(el('span', { class: 'cx-option-sub' }, person.subtitle)); }
                option.append(text);
                option.addEventListener('click', () => this.choose(index));
                this.list.append(option);
            });

            if (note) {
                this.list.append(el('p', { class: 'cx-option-note' }, note));
            }

            this.open(people.length > 0 || Boolean(note));
        }

        open(isOpen) {
            this.list.hidden = !isOpen;
            this.input.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            if (!isOpen) { this.input.setAttribute('aria-activedescendant', ''); }
        }

        close() { this.open(false); }

        move(step) {
            if (!this.items.length) { return; }
            this.active = (this.active + step + this.items.length) % this.items.length;
            [...this.list.querySelectorAll('[role="option"]')].forEach((option, index) => {
                option.setAttribute('aria-selected', index === this.active ? 'true' : 'false');
            });
            const current = this.list.querySelector('[aria-selected="true"]');
            this.input.setAttribute('aria-activedescendant', current ? current.id : '');
            if (current) { current.scrollIntoView({ block: 'nearest' }); }
        }

        choose(index) {
            const person = this.items[index];
            if (person) {
                this.set(person);
                announce(say('selected', { name: person.title }));
            }
        }

        onKey(event) {
            if (event.key === 'ArrowDown') { event.preventDefault(); this.move(1); }
            else if (event.key === 'ArrowUp') { event.preventDefault(); this.move(-1); }
            else if (event.key === 'Escape') { this.close(); }
            else if (event.key === 'Enter' && this.active >= 0 && !this.list.hidden) {
                event.preventDefault();
                this.choose(this.active);
            }
        }
    }

    const pickers = {};
    root.querySelectorAll('[data-picker]').forEach((box) => { pickers[box.dataset.picker] = new Picker(box); });

    // ------------------------------------------------------------------ tabs

    const tabs = [...root.querySelectorAll('[data-tab]')];
    const panels = [...root.querySelectorAll('[data-panel]')];

    const showTab = (name) => {
        tabs.forEach((tab) => {
            const on = tab.dataset.tab === name;
            tab.setAttribute('aria-selected', on ? 'true' : 'false');
            tab.tabIndex = on ? 0 : -1;
            tab.classList.toggle('is-active', on);
        });
        panels.forEach((panel) => { panel.hidden = panel.dataset.panel !== name; });
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => showTab(tab.dataset.tab));
        tab.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') { return; }
            const next = tabs[(index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length];
            next.focus();
            showTab(next.dataset.tab);
        });
    });
    showTab('path');

    const setMessage = (selector, text) => {
        const node = root.querySelector(selector);
        node.textContent = text || '';
        node.hidden = !text;
        if (text) { announce(text); }
    };

    // ------------------------------------------------------------------ path graph

    const NODE_GAP = 130;
    const GRAPH_HEIGHT = 190;
    const PERSON_R = 34;
    const POSTER = { w: 62, h: 92 };

    const short = (text, max) => (text.length > max ? text.slice(0, max - 1) + '…' : text);

    const kind = (item) => (item.type === 'person' ? say('person') : say('movie'));

    const drawPath = (path) => {
        const host = root.querySelector('[data-path-graph]');
        host.replaceChildren();

        const width = Math.max(path.length * NODE_GAP, 300);
        const svg = d3.select(host).append('svg')
            .attr('viewBox', `0 0 ${width} ${GRAPH_HEIGHT}`)
            .attr('width', width)
            .attr('height', GRAPH_HEIGHT)
            .attr('role', 'group')
            .attr('aria-label', say('pathGraph'));

        const cy = 80;
        const xs = path.map((_, index) => index * NODE_GAP + NODE_GAP / 2);

        // Edges first, so the nodes sit on top. They draw one after the other.
        svg.append('g').attr('class', 'cx-edges').selectAll('line').data(path.slice(1)).join('line')
            .attr('class', 'cx-edge')
            .attr('x1', (_, i) => xs[i]).attr('y1', cy)
            .attr('x2', (_, i) => xs[i + 1]).attr('y2', cy)
            .each(function (_, i) {
                const length = NODE_GAP;
                if (reduceMotion) { return; }
                d3.select(this).attr('stroke-dasharray', length).attr('stroke-dashoffset', length)
                    .transition().delay(i * 260).duration(260).ease(d3.easeLinear).attr('stroke-dashoffset', 0);
            });

        const nodes = svg.append('g').selectAll('a').data(path).join('a')
            .attr('class', (d) => 'cx-node cx-node-' + d.type)
            .attr('href', (d) => d.url)
            .attr('aria-label', (d) => kind(d) + ': ' + d.title)
            .attr('transform', (_, i) => `translate(${xs[i]},${cy})`);

        nodes.append('title').text((d) => d.title);

        nodes.each(function (d, i) {
            const node = d3.select(this);
            if (!reduceMotion) { node.attr('opacity', 0).transition().delay(i * 260).duration(300).attr('opacity', 1); }

            if (d.type === 'person') {
                const clip = 'cx-clip-' + i;
                node.append('clipPath').attr('id', clip).append('circle').attr('r', PERSON_R);
                node.append('circle').attr('class', 'cx-shape').attr('r', PERSON_R);
                if (d.image) {
                    node.append('image').attr('href', d.image).attr('x', -PERSON_R).attr('y', -PERSON_R)
                        .attr('width', PERSON_R * 2).attr('height', PERSON_R * 2).attr('clip-path', `url(#${clip})`)
                        .attr('preserveAspectRatio', 'xMidYMid slice');
                } else {
                    node.append('text').attr('class', 'cx-initial').attr('text-anchor', 'middle').attr('dy', '0.35em').text(d.title.charAt(0));
                }
            } else {
                const clip = 'cx-clip-' + i;
                node.append('clipPath').attr('id', clip).append('rect')
                    .attr('x', -POSTER.w / 2).attr('y', -POSTER.h / 2).attr('width', POSTER.w).attr('height', POSTER.h).attr('rx', 6);
                node.append('rect').attr('class', 'cx-shape')
                    .attr('x', -POSTER.w / 2).attr('y', -POSTER.h / 2).attr('width', POSTER.w).attr('height', POSTER.h).attr('rx', 6);
                if (d.image) {
                    node.append('image').attr('href', d.image).attr('x', -POSTER.w / 2).attr('y', -POSTER.h / 2)
                        .attr('width', POSTER.w).attr('height', POSTER.h).attr('clip-path', `url(#${clip})`)
                        .attr('preserveAspectRatio', 'xMidYMid slice');
                }
            }

            node.append('text').attr('class', 'cx-label').attr('text-anchor', 'middle')
                .attr('y', (d.type === 'person' ? PERSON_R : POSTER.h / 2) + 20).text(short(d.title, 18));
        });
    };

    const fillList = (path) => {
        const list = root.querySelector('[data-path-list]');
        list.replaceChildren();

        path.forEach((item) => {
            const row = el('li', { class: 'cx-list-item cx-list-' + item.type });
            if (item.image) { row.append(el('img', { src: item.image, alt: '', width: '40', height: item.type === 'person' ? '40' : '60', loading: 'lazy' })); }
            const text = el('span');
            text.append(el('span', { class: 'cx-list-kind' }, kind(item)));
            text.append(el('a', { href: item.url }, item.title));
            row.append(text);
            list.append(row);
        });
    };

    const pathForm = root.querySelector('[data-path-form]');
    let pathRequest = null;

    // data-page-url is already a full address (route() in the view).
    const shareUrl = (from, to) => root.dataset.pageUrl + '?from=' + from + '&to=' + to;

    const runPath = async (from, to) => {
        const result = root.querySelector('[data-path-result]');
        result.hidden = true;
        setMessage('[data-path-message]', say('working'));

        if (pathRequest) { pathRequest.abort(); }
        pathRequest = new AbortController();

        try {
            const response = await getJson(root.dataset.pathUrl + '?from=' + from + '&to=' + to, pathRequest.signal);

            if (!response.ok) {
                setMessage('[data-path-message]', errorText(response));
                return;
            }

            const data = response.body;
            pickers.from.set(data.from);
            pickers.to.set(data.to);
            const here = new URL(shareUrl(from, to));
            window.history.replaceState(null, '', here.pathname + here.search);

            if (!data.found) {
                setMessage('[data-path-message]', data.message || say('failed'));
                return;
            }

            setMessage('[data-path-message]', '');
            root.querySelector('[data-degrees]').textContent = say(data.degrees === 1 ? 'degreesOne' : 'degreesMany', { count: data.degrees });
            drawPath(data.path);
            fillList(data.path);
            result.hidden = false;
            result.dataset.from = String(from);
            result.dataset.to = String(to);
            announce(say('connected', { from: data.from.title, to: data.to.title }) + ' ' + say(data.degrees === 1 ? 'degreesOne' : 'degreesMany', { count: data.degrees }));
        } catch (error) {
            if (error.name !== 'AbortError') { setMessage('[data-path-message]', say('failed')); }
        }
    };

    pathForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const from = pickers.from.id;
        const to = pickers.to.id;

        if (!from || !to) { setMessage('[data-path-message]', say('pickBoth')); return; }
        if (from === to) { setMessage('[data-path-message]', say('pickDifferent')); return; }

        runPath(from, to);
    });

    root.querySelector('[data-share]').addEventListener('click', async () => {
        const result = root.querySelector('[data-path-result]');
        const link = shareUrl(result.dataset.from, result.dataset.to);

        try {
            await navigator.clipboard.writeText(link);
            announce(say('linkCopied'));
            setMessage('[data-path-message]', say('linkCopied'));
        } catch (error) {
            setMessage('[data-path-message]', say('copyFailed'));
        }
    });

    // ------------------------------------------------------------------ explore graph

    const exploreForm = root.querySelector('[data-explore-form]');
    const exploreHost = root.querySelector('[data-explore-graph]');
    const detailEl = root.querySelector('[data-explore-detail]');
    const countEl = root.querySelector('[data-explore-count]');

    const state = { nodes: [], links: [], sim: null, selected: null, busy: false };

    const exploreUrl = (id) => root.dataset.exploreUrl.replace(/0$/, String(id));

    const addNode = (person, near) => {
        let node = state.nodes.find((candidate) => candidate.id === person.id);
        if (node) { return node; }
        if (state.nodes.length >= maxNodes) { return null; }
        node = {
            id: person.id, title: person.title, image: person.image, url: person.url, expanded: false,
            shared: person.shared || [], count: person.count || 0, sharedWith: near ? near.title : '',
        };
        if (near) { node.x = near.x + (Math.random() - 0.5) * 40; node.y = near.y + (Math.random() - 0.5) * 40; }
        state.nodes.push(node);
        return node;
    };

    const addLink = (source, target) => {
        if (!state.links.some((link) => (link.source.id ?? link.source) === source.id && (link.target.id ?? link.target) === target.id)) {
            state.links.push({ source: source.id, target: target.id });
        }
    };

    const updateCount = (capped) => {
        countEl.textContent = say('peopleShown', { count: state.nodes.length }) + (capped ? ' · ' + say('maxPeople', { count: maxNodes }) : '');
        countEl.hidden = false;
    };

    const showDetail = (node) => {
        state.selected = node;
        detailEl.replaceChildren();
        detailEl.append(el('h3', {}, node.title));

        const actions = el('p', { class: 'cx-detail-actions' });
        actions.append(el('a', { class: 'btn btn-secondary', href: node.url }, say('openPage')));
        if (!node.expanded) {
            const more = el('button', { class: 'btn btn-primary', type: 'button' }, say('showCostars'));
            more.addEventListener('click', () => expand(node));
            actions.append(more);
        }
        detailEl.append(actions);

        if (node.shared.length && node.sharedWith) {
            detailEl.append(el('h4', {}, say('sharedWith', { name: node.sharedWith })));
            const list = el('ul', { class: 'cx-shared' });
            node.shared.forEach((movie) => {
                const item = el('li');
                item.append(el('a', { href: movie.url }, movie.title));
                list.append(item);
            });
            detailEl.append(list);
        }
    };

    const draw = () => {
        const width = Math.max(exploreHost.clientWidth, 320);
        const height = Math.min(Math.max(width * 0.7, 380), 560);

        // Redrawing replaces the nodes, so remember whether the keyboard was on one of them.
        const hadFocus = exploreHost.contains(document.activeElement);

        d3.select(exploreHost).selectAll('*').remove();
        if (state.sim) { state.sim.stop(); }

        const svg = d3.select(exploreHost).append('svg')
            .attr('viewBox', `0 0 ${width} ${height}`).attr('width', '100%').attr('height', height)
            .attr('role', 'group').attr('aria-label', say('exploreGraph'));

        // Links hold ids until the simulation turns them into node objects; rebuild them from ids every time.
        const links = state.links.map((link) => ({ source: link.source.id ?? link.source, target: link.target.id ?? link.target }));
        state.links = links;

        const link = svg.append('g').selectAll('line').data(links).join('line').attr('class', 'cx-edge');

        const node = svg.append('g').selectAll('g').data(state.nodes, (d) => d.id).join('g')
            .attr('class', (d, i) => 'cx-node cx-node-person' + (i === 0 ? ' is-center' : '') + (d === state.selected ? ' is-selected' : ''))
            .attr('tabindex', 0).attr('role', 'button')
            .attr('aria-label', (d) => d.title + (d.count ? ', ' + say(d.count === 1 ? 'sharedOne' : 'sharedMany', { count: d.count }) : ''))
            .on('click', (event, d) => pick(d))
            .on('keydown', (event, d) => {
                if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); pick(d); }
            });

        node.append('title').text((d) => d.title);

        const radius = (d, i) => (i === 0 ? 32 : 24);

        node.each(function (d, i) {
            const g = d3.select(this);
            const r = radius(d, i);
            g.append('clipPath').attr('id', 'cx-ex-' + d.id).append('circle').attr('r', r);
            g.append('circle').attr('class', 'cx-shape').attr('r', r);
            if (d.image) {
                g.append('image').attr('href', d.image).attr('x', -r).attr('y', -r).attr('width', r * 2).attr('height', r * 2)
                    .attr('clip-path', `url(#cx-ex-${d.id})`).attr('preserveAspectRatio', 'xMidYMid slice');
            } else {
                g.append('text').attr('class', 'cx-initial').attr('text-anchor', 'middle').attr('dy', '0.35em').text(d.title.charAt(0));
            }
            g.append('text').attr('class', 'cx-label').attr('text-anchor', 'middle').attr('y', r + 16).text(short(d.title, 16));
        });

        node.call(d3.drag()
            .on('start', (event, d) => { if (!event.active) { state.sim.alphaTarget(0.25).restart(); } d.fx = d.x; d.fy = d.y; })
            .on('drag', (event, d) => { d.fx = event.x; d.fy = event.y; })
            .on('end', (event, d) => { if (!event.active) { state.sim.alphaTarget(0); } d.fx = null; d.fy = null; }));

        state.sim = d3.forceSimulation(state.nodes)
            .force('link', d3.forceLink(links).id((d) => d.id).distance(120))
            .force('charge', d3.forceManyBody().strength(-320))
            .force('center', d3.forceCenter(width / 2, height / 2))
            .force('collide', d3.forceCollide(44))
            .force('x', d3.forceX(width / 2).strength(0.04))
            .force('y', d3.forceY(height / 2).strength(0.06));

        const place = () => {
            state.nodes.forEach((d) => {
                d.x = Math.max(40, Math.min(width - 40, d.x));
                d.y = Math.max(40, Math.min(height - 50, d.y));
            });
            link.attr('x1', (d) => d.source.x).attr('y1', (d) => d.source.y).attr('x2', (d) => d.target.x).attr('y2', (d) => d.target.y);
            node.attr('transform', (d) => `translate(${d.x},${d.y})`);
        };

        if (reduceMotion) {
            state.sim.stop();
            state.sim.tick(300);
            place();
        } else {
            state.sim.on('tick', place);
        }

        if (hadFocus && state.selected) {
            const again = node.filter((d) => d.id === state.selected.id).node();
            if (again) { again.focus(); }
        }
    };

    /** A click or Enter on a person: show their details and, the first time, add their co-stars. */
    const pick = (node) => {
        showDetail(node);
        announce(say('selected', { name: node.title }));
        draw();
        if (!node.expanded) { expand(node); }
    };

    const expand = async (node) => {
        if (state.busy || node.expanded) { return; }
        state.busy = true;
        setMessage('[data-explore-message]', say('exploring'));

        try {
            const response = await getJson(exploreUrl(node.id));

            if (!response.ok) {
                setMessage('[data-explore-message]', errorText(response));
                return;
            }

            setMessage('[data-explore-message]', '');
            node.expanded = true;
            let capped = false;

            response.body.nodes.forEach((person) => {
                const added = addNode(person, node);
                if (added) { addLink(node, added); } else { capped = true; }
            });

            if (!response.body.nodes.length) { setMessage('[data-explore-message]', say('noCostars')); }

            updateCount(capped || state.nodes.length >= maxNodes);
            showDetail(state.selected && state.selected.id === node.id ? node : (state.selected || node));
            draw();
        } catch (error) {
            setMessage('[data-explore-message]', say('failed'));
        } finally {
            state.busy = false;
        }
    };

    const startExplore = async (id) => {
        setMessage('[data-explore-message]', say('exploring'));
        state.nodes = [];
        state.links = [];
        state.selected = null;

        const response = await getJson(exploreUrl(id));

        if (!response.ok) {
            setMessage('[data-explore-message]', errorText(response));
            return;
        }

        setMessage('[data-explore-message]', '');
        const center = addNode(response.body.center);
        center.expanded = true;
        response.body.nodes.forEach((person) => { addLink(center, addNode(person, center)); });

        pickers.explore.set(response.body.center);
        root.querySelector('[data-explore-result]').hidden = false;
        updateCount(false);
        showDetail(center);
        draw();
        if (!response.body.nodes.length) { setMessage('[data-explore-message]', say('noCostars')); }
    };

    exploreForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const id = pickers.explore.id;

        if (!id) { setMessage('[data-explore-message]', say('pickOne')); return; }

        startExplore(id).catch(() => setMessage('[data-explore-message]', say('failed')));
    });

    // ------------------------------------------------------------------ a shared link or "See connections" on a person page

    const fromId = parseInt(root.dataset.from, 10);
    const toId = parseInt(root.dataset.to, 10);

    // Names the server already looked up for a shared link or the "See connections" button on a person page.
    if (fromId && root.dataset.fromName) { pickers.from.set({ id: fromId, title: root.dataset.fromName }); }
    if (toId && root.dataset.toName) { pickers.to.set({ id: toId, title: root.dataset.toName }); }

    if (fromId && toId && fromId !== toId) {
        runPath(fromId, toId);
    } else if (fromId && !toId) {
        pickers.to.input.focus();
    }
})();
