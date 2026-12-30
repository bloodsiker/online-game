/* Admin UI: фильтр меню, быстрый переход (Ctrl+K), кнопка «наверх». */
(function () {
    'use strict';

    var normalize = function (value) {
        return String(value || '').toLowerCase().replace(/ё/g, 'е').trim();
    };

    var isTypingTarget = function (el) {
        if (!el) return false;
        var tag = el.tagName;
        return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || el.isContentEditable;
    };

    /* ---------- Фильтр меню ---------- */
    function initMenuFilter() {
        var input = document.getElementById('adm-nav-filter');
        if (!input) return;

        var groups = Array.prototype.slice.call(document.querySelectorAll('[data-nav-group]'));
        var empty = document.getElementById('adm-nav-empty');

        input.addEventListener('input', function () {
            var query = normalize(input.value);
            var anyVisible = false;

            groups.forEach(function (group) {
                var visibleInGroup = 0;

                group.querySelectorAll('[data-nav-item]').forEach(function (item) {
                    var match = query === '' || normalize(item.getAttribute('data-search')).indexOf(query) !== -1;
                    item.hidden = !match;
                    if (match) visibleInGroup++;

                    if (item.classList.contains('nav-parent')) {
                        item.classList.toggle('adm-nav-forced-open', query !== '' && match);
                    }
                });

                group.hidden = visibleInGroup === 0;
                if (visibleInGroup > 0) anyVisible = true;
            });

            if (empty) empty.hidden = anyVisible;
        });

        input.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                input.value = '';
                input.dispatchEvent(new Event('input'));
                input.blur();
            }

            if (event.key === 'Enter') {
                var first = document.querySelector('[data-nav-item]:not([hidden]) a[href]:not([href="#"]), [data-nav-item]:not([hidden]) .nav-children a[href]');
                if (first) window.location.href = first.href;
            }
        });
    }

    /* ---------- Быстрый переход ---------- */
    function initPalette() {
        var root = document.getElementById('adm-palette');
        var input = document.getElementById('adm-palette-input');
        var list = document.getElementById('adm-palette-list');
        var dataNode = document.getElementById('adm-palette-data');
        if (!root || !input || !list || !dataNode) return;

        var entries = [];
        try {
            entries = JSON.parse(dataNode.textContent || '[]');
        } catch (e) {
            entries = [];
        }

        entries.forEach(function (entry) {
            entry._label = normalize(entry.label);
            entry._haystack = normalize(entry.label + ' ' + entry.hint + ' ' + entry.keywords);
        });

        var results = [];
        var selected = 0;
        var lastFocus = null;

        var score = function (entry, words) {
            var total = 0;
            for (var i = 0; i < words.length; i++) {
                var pos = entry._haystack.indexOf(words[i]);
                if (pos === -1) return -1;
                total += entry._label.indexOf(words[i]) === 0 ? 0 : (entry._label.indexOf(words[i]) !== -1 ? 1 : 3);
            }
            return total;
        };

        var render = function () {
            var words = normalize(input.value).split(/\s+/).filter(Boolean);

            if (words.length === 0) {
                results = entries.filter(function (entry) { return entry.icon !== 'bx-plus'; });
            } else {
                results = entries
                    .map(function (entry) { return { entry: entry, score: score(entry, words) }; })
                    .filter(function (row) { return row.score >= 0; })
                    .sort(function (a, b) { return a.score - b.score; })
                    .map(function (row) { return row.entry; });
            }

            if (selected >= results.length) selected = 0;

            list.innerHTML = '';

            if (results.length === 0) {
                var none = document.createElement('li');
                none.className = 'adm-palette__empty';
                none.textContent = 'Ничего не найдено';
                list.appendChild(none);
                return;
            }

            results.forEach(function (entry, index) {
                var li = document.createElement('li');
                li.className = 'adm-palette__item' + (index === selected ? ' is-selected' : '');
                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', index === selected ? 'true' : 'false');

                var link = document.createElement('a');
                link.href = entry.url;

                var icon = document.createElement('i');
                icon.className = 'bx ' + entry.icon;
                icon.setAttribute('aria-hidden', 'true');

                var label = document.createElement('span');
                label.className = 'adm-palette__label';
                label.textContent = entry.label;

                var hint = document.createElement('span');
                hint.className = 'adm-palette__hint';
                hint.textContent = entry.hint;

                link.appendChild(icon);
                link.appendChild(label);
                link.appendChild(hint);
                li.appendChild(link);

                li.addEventListener('mousemove', function () {
                    if (selected === index) return;
                    selected = index;
                    highlight();
                });

                list.appendChild(li);
            });
        };

        var highlight = function () {
            Array.prototype.forEach.call(list.children, function (li, index) {
                li.classList.toggle('is-selected', index === selected);
                li.setAttribute('aria-selected', index === selected ? 'true' : 'false');
            });
            var current = list.children[selected];
            if (current) current.scrollIntoView({ block: 'nearest' });
        };

        var open = function () {
            lastFocus = document.activeElement;
            root.hidden = false;
            document.documentElement.classList.add('adm-palette-open');
            input.value = '';
            selected = 0;
            render();
            input.focus();
        };

        var close = function () {
            root.hidden = true;
            document.documentElement.classList.remove('adm-palette-open');
            if (lastFocus && lastFocus.focus) lastFocus.focus();
        };

        input.addEventListener('input', function () {
            selected = 0;
            render();
        });

        input.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (results.length === 0) return;
                selected = (selected + (event.key === 'ArrowDown' ? 1 : -1) + results.length) % results.length;
                highlight();
            } else if (event.key === 'Enter') {
                event.preventDefault();
                var entry = results[selected];
                if (!entry) return;
                if (event.ctrlKey || event.metaKey) {
                    window.open(entry.url, '_blank');
                } else {
                    window.location.href = entry.url;
                }
            } else if (event.key === 'Escape') {
                event.preventDefault();
                close();
            }
        });

        document.querySelectorAll('[data-adm-palette-open]').forEach(function (button) {
            button.addEventListener('click', open);
        });
        document.querySelectorAll('[data-adm-palette-close]').forEach(function (el) {
            el.addEventListener('click', close);
        });

        document.addEventListener('keydown', function (event) {
            var key = (event.key || '').toLowerCase();
            var isPaletteShortcut = (event.ctrlKey || event.metaKey) && (key === 'k' || key === 'л');

            if (isPaletteShortcut) {
                event.preventDefault();
                if (root.hidden) { open(); } else { close(); }
                return;
            }

            if (key === '/' && root.hidden && !isTypingTarget(document.activeElement)) {
                event.preventDefault();
                open();
            }
        });
    }

    /* ---------- Наверх ---------- */
    function initToTop() {
        var button = document.getElementById('adm-to-top');
        if (!button) return;

        var update = function () {
            button.hidden = window.scrollY < 600;
        };

        window.addEventListener('scroll', update, { passive: true });
        button.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
        update();
    }

    var boot = function () {
        initMenuFilter();
        initPalette();
        initToTop();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
