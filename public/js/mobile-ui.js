/**
 * mobile-ui.js
 * ---------------------------------------------------------------------------
 * Penye-derhanaan UI ponsel (<= 768px) tanpa mengubah perilaku desktop:
 *
 * 1. Aksi tabel: bila satu baris punya >1 tombol ikon, tombol-tombol itu
 *    dikumpulkan ke satu tombol "..." (44px). Saat ditekan, muncul bottom
 *    sheet berisi IKON + LABEL teks tiap aksi, sehingga pengguna awam tidak
 *    perlu menebak arti ikon. Tombol asli tetap di DOM (tersembunyi lewat
 *    CSS) dan diklik secara programatik, jadi handler/atribut lama tetap jalan.
 *
 * 2. Toolbar datatable: grup filter (select, tanggal, tombol reset) dilipat
 *    ke satu tombol "Filter" berbadge jumlah filter aktif. Kolom pencarian
 *    tetap terlihat. Bila ada filter aktif, panel otomatis terbuka.
 *
 * Aman untuk AJAX: MutationObserver memindai ulang node baru; setiap node
 * ditandai atribut data-sae-* agar tidak diproses dua kali.
 */
(function () {
    'use strict';

    var MOBILE_QUERY = '(max-width: 768px)';
    var ACTION_SELECTOR = 'button, a[href], input[type="submit"], input[type="button"], [role="button"], [onclick]';
    var pending = false;
    var activeSheet = null;
    var sheetKeyHandler = null;
    var lastFocus = null;

    function isMobile() {
        return window.matchMedia(MOBILE_QUERY).matches;
    }

    function cleanText(value) {
        return (value || '').replace(/\s+/g, ' ').trim();
    }

    /* ---------------------------------------------------------------------
     * 1. Aksi tabel -> bottom sheet berlabel
     * ------------------------------------------------------------------- */

    function actionLabel(el) {
        var label = cleanText(el.getAttribute('title')) || cleanText(el.getAttribute('aria-label'));

        if (!label) {
            label = cleanText(el.textContent);
        }

        return label || 'Aksi';
    }

    function actionItems(container) {
        var nodes = container.querySelectorAll(ACTION_SELECTOR);
        var items = [];
        var seen = [];

        for (var i = 0; i < nodes.length; i++) {
            var el = nodes[i];

            if (el.closest('.sae-more-trigger') || el.closest('[data-sae-sheet]')) {
                continue;
            }

            if (el.disabled || el.hidden || el.getAttribute('aria-hidden') === 'true') {
                continue;
            }

            // Jangan andalkan getComputedStyle: elemen asli memang disembunyikan
            // CSS setelah dikompakkan. Cukup lewati yang disembunyikan inline.
            if (el.style && el.style.display === 'none') {
                continue;
            }

            if (el.classList.contains('d-none')) {
                continue;
            }

            if (seen.indexOf(el) === -1) {
                seen.push(el);
                items.push(el);
            }
        }

        return items;
    }

    function closeSheet() {
        if (!activeSheet) {
            return;
        }

        if (activeSheet.parentNode) {
            activeSheet.parentNode.removeChild(activeSheet);
        }

        activeSheet = null;
        document.body.classList.remove('sae-sheet-open');

        if (sheetKeyHandler) {
            document.removeEventListener('keydown', sheetKeyHandler);
            sheetKeyHandler = null;
        }

        if (lastFocus && typeof lastFocus.focus === 'function') {
            lastFocus.focus();
        }

        lastFocus = null;
    }

    function openSheet(container, trigger) {
        var items = actionItems(container);

        if (!items.length) {
            return;
        }

        closeSheet();
        lastFocus = trigger;

        var backdrop = document.createElement('div');
        backdrop.className = 'sae-action-sheet-backdrop';
        backdrop.setAttribute('data-sae-sheet', '1');

        var panel = document.createElement('div');
        panel.className = 'sae-action-sheet';
        panel.setAttribute('role', 'dialog');
        panel.setAttribute('aria-modal', 'true');
        panel.setAttribute('aria-label', 'Daftar aksi');

        var head = document.createElement('div');
        head.className = 'sae-action-sheet-head';

        var title = document.createElement('span');
        title.className = 'sae-action-sheet-title';
        title.textContent = 'Aksi';

        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'sae-action-sheet-close';
        closeBtn.setAttribute('aria-label', 'Tutup daftar aksi');
        closeBtn.innerHTML = '<i class="fas fa-times" aria-hidden="true"></i>';
        closeBtn.addEventListener('click', closeSheet);

        head.appendChild(title);
        head.appendChild(closeBtn);

        var list = document.createElement('div');
        list.className = 'sae-action-sheet-list';

        items.forEach(function (original) {
            var item = document.createElement('button');
            item.type = 'button';
            item.className = 'sae-action-sheet-item';

            var iconWrap = document.createElement('span');
            iconWrap.className = 'sae-action-sheet-icon';

            var sourceIcon = original.querySelector('i, svg');

            if (sourceIcon) {
                var icon = sourceIcon.cloneNode(true);
                icon.setAttribute('aria-hidden', 'true');
                iconWrap.appendChild(icon);
            } else {
                iconWrap.innerHTML = '<i class="fas fa-circle-dot" aria-hidden="true"></i>';
            }

            var label = document.createElement('span');
            label.className = 'sae-action-sheet-label';
            label.textContent = actionLabel(original);

            var arrow = document.createElement('i');
            arrow.className = 'fas fa-chevron-right sae-action-sheet-arrow';
            arrow.setAttribute('aria-hidden', 'true');

            item.appendChild(iconWrap);
            item.appendChild(label);
            item.appendChild(arrow);

            item.addEventListener('click', function (event) {
                event.preventDefault();
                closeSheet();

                if (!original.disabled) {
                    original.click();
                }
            });

            list.appendChild(item);
        });

        panel.appendChild(head);
        panel.appendChild(list);
        backdrop.appendChild(panel);

        backdrop.addEventListener('click', function (event) {
            if (event.target === backdrop) {
                closeSheet();
            }
        });

        sheetKeyHandler = function (event) {
            var focusables = panel.querySelectorAll('button, a[href]');
            var first = focusables[0];
            var last = focusables[focusables.length - 1];

            if (event.key === 'Escape') {
                closeSheet();
                return;
            }

            if (event.key !== 'Tab' || !first || !last) {
                return;
            }

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        };

        document.addEventListener('keydown', sheetKeyHandler);
        document.body.appendChild(backdrop);
        document.body.classList.add('sae-sheet-open');
        activeSheet = backdrop;

        var firstItem = list.querySelector('.sae-action-sheet-item');

        if (firstItem) {
            firstItem.focus();
        }
    }

    function enhanceActions(container) {
        if (container.getAttribute('data-sae-actions') !== null) {
            return;
        }

        container.setAttribute('data-sae-actions', '1');

        var count = actionItems(container).length;

        // Satu aksi: biarkan tombol asli langsung terlihat (tidak perlu sheet).
        if (count <= 1) {
            return;
        }

        var trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'sae-more-trigger';
        trigger.setAttribute('aria-haspopup', 'dialog');
        trigger.setAttribute('aria-label', 'Buka daftar aksi baris ini (' + count + ' aksi)');
        trigger.setAttribute('title', 'Aksi lainnya');
        trigger.innerHTML = '<i class="fas fa-ellipsis-h" aria-hidden="true"></i>' +
            '<span class="sae-more-badge" aria-hidden="true">' + count + '</span>';

        trigger.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            openSheet(container, trigger);
        });

        container.classList.add('sae-actions-compact');
        container.appendChild(trigger);
    }

    /* ---------------------------------------------------------------------
     * 2. Toolbar: lipat filter ke tombol "Filter"
     * ------------------------------------------------------------------- */

    function activeFilterCount(filterGroup) {
        var selects = filterGroup.querySelectorAll('.toolbar-filter-select');
        var count = 0;

        for (var i = 0; i < selects.length; i++) {
            if (selects[i].selectedIndex > 0 && selects[i].value !== '') {
                count++;
            }
        }

        return count;
    }

    function enhanceToolbar(toolbar) {
        if (toolbar.getAttribute('data-sae-toolbar') !== null) {
            return;
        }

        toolbar.setAttribute('data-sae-toolbar', '1');

        var search = toolbar.querySelector('.live-search-wrap');

        if (!search) {
            return;
        }

        var wrapper = search.parentElement;
        var filterGroup = search.previousElementSibling;

        if (!wrapper || !filterGroup || filterGroup === toolbar) {
            return;
        }

        if (!filterGroup.querySelector('select, input, button, a.btn')) {
            return;
        }

        toolbar.classList.add('sae-toolbar-enhanced');
        wrapper.classList.add('sae-toolbar-row');
        filterGroup.classList.add('sae-toolbar-filters');

        var toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'sae-toolbar-toggle';
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Filter dan tampilan');
        toggle.innerHTML = '<i class="fas fa-filter" aria-hidden="true"></i>' +
            '<span class="sae-toolbar-toggle-label">Filter</span>' +
            '<span class="sae-toolbar-badge" aria-hidden="true" hidden></span>';

        var badge = toggle.querySelector('.sae-toolbar-badge');

        function updateBadge() {
            var count = activeFilterCount(filterGroup);

            badge.textContent = count > 0 ? String(count) : '';
            badge.hidden = count <= 0;
        }

        function setOpen(open) {
            toolbar.classList.toggle('is-filters-collapsed', !open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        toggle.addEventListener('click', function () {
            setOpen(toolbar.classList.contains('is-filters-collapsed'));
        });

        filterGroup.addEventListener('change', updateBadge);

        wrapper.insertBefore(toggle, filterGroup);

        updateBadge();
        setOpen(activeFilterCount(filterGroup) > 0);
    }

    /* ---------------------------------------------------------------------
     * Scan & observer (aman untuk konten AJAX)
     * ------------------------------------------------------------------- */

    function scan() {
        if (!isMobile()) {
            closeSheet();
            return;
        }

        var actions = document.querySelectorAll('.table-actions');

        for (var i = 0; i < actions.length; i++) {
            enhanceActions(actions[i]);
        }

        var toolbars = document.querySelectorAll('.datatable-toolbar');

        for (var j = 0; j < toolbars.length; j++) {
            enhanceToolbar(toolbars[j]);
        }
    }

    function schedule() {
        if (pending) {
            return;
        }

        pending = true;
        window.requestAnimationFrame(function () {
            pending = false;
            scan();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', schedule);
    } else {
        schedule();
    }

    window.addEventListener('resize', schedule, { passive: true });
    window.addEventListener('orientationchange', schedule, { passive: true });

    if (window.MutationObserver) {
        new MutationObserver(schedule).observe(document.body, {
            childList: true,
            subtree: true,
        });
    }
})();
