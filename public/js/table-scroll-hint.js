/**
 * table-scroll-hint.js
 * ---------------------------------------------------------------------------
 * Petunjuk "Geser tabel" sebagai pil mengambang di layar (<= 768px) saat ada
 * tabel yang lebih lebar dari layar ponsel. Sebelumnya petunjuk ditempel di
 * bawah tabel sehingga baru terlihat setelah pengguna menggulir jauh ke bawah;
 * sekarang selalu terlihat selama tabel ada di layar.
 *
 * Petunjuk tetap tampil sampai pengguna benar-benar menggeser tabel ke kanan
 * (scrollLeft > 24) atau sudah mencapai kolom terakhir, lalu muncul lagi bila
 * pengguna kembali ke posisi paling kiri.
 *
 * Aman: tidak mengubah <table>; pil diletakkan langsung di <body> agar tidak
 * terpotong overflow/backdrop-filter card.
 */
(function () {
    'use strict';

    var MOBILE_QUERY = '(max-width: 768px)';
    var HINT_CLASS = 'sae-scroll-hint';
    var TEXT = 'Geser tabel';
    var MIN_SCROLL_LEFT = 24;
    var pending = false;
    var pill = null;
    var scrollers = [];
    var bound = [];

    function isMobile() {
        return window.matchMedia(MOBILE_QUERY).matches;
    }

    function findScroller(table) {
        var el = table.parentElement;

        while (el && el !== document.body) {
            var ox = window.getComputedStyle(el).overflowX;

            if (ox === 'auto' || ox === 'scroll') {
                return el;
            }

            el = el.parentElement;
        }

        return null;
    }

    function canScroll(el) {
        return el.scrollWidth > el.clientWidth + 8;
    }

    function inViewport(el) {
        var rect = el.getBoundingClientRect();

        return rect.width > 0 &&
            rect.height > 0 &&
            rect.bottom > 120 &&
            rect.top < window.innerHeight - 120;
    }

    function ensurePill() {
        if (pill) {
            return pill;
        }

        pill = document.createElement('div');
        pill.className = HINT_CLASS + ' is-hidden';
        pill.setAttribute('aria-hidden', 'true');
        pill.textContent = TEXT;
        document.body.appendChild(pill);

        return pill;
    }

    function refresh() {
        var show = false;

        if (isMobile()) {
            for (var i = 0; i < scrollers.length; i++) {
                var scroller = scrollers[i];

                if (!document.documentElement.contains(scroller)) {
                    continue;
                }

                if (!canScroll(scroller)) {
                    continue;
                }

                // Sudah pernah digeser atau sudah di ujung: sembunyikan.
                if (scroller.scrollLeft >= MIN_SCROLL_LEFT) {
                    continue;
                }

                if (scroller.scrollLeft + scroller.clientWidth >= scroller.scrollWidth - 8) {
                    continue;
                }

                if (!inViewport(scroller)) {
                    continue;
                }

                show = true;
                break;
            }
        }

        if (show) {
            ensurePill().classList.remove('is-hidden');
        } else if (pill) {
            pill.classList.add('is-hidden');
        }
    }

    function bind(scroller) {
        if (bound.indexOf(scroller) !== -1) {
            return;
        }

        bound.push(scroller);
        scroller.addEventListener('scroll', schedule, { passive: true });
    }

    function apply() {
        if (!isMobile()) {
            scrollers = [];
            refresh();
            return;
        }

        var tables = document.querySelectorAll('.dash-main table');
        var next = [];

        for (var i = 0; i < tables.length; i++) {
            var scroller = findScroller(tables[i]);

            if (!scroller || !canScroll(scroller)) {
                continue;
            }

            if (next.indexOf(scroller) === -1) {
                next.push(scroller);
                bind(scroller);
            }
        }

        scrollers = next;
        refresh();
    }

    function schedule() {
        if (pending) {
            return;
        }

        pending = true;
        window.requestAnimationFrame(function () {
            pending = false;
            apply();
        });
    }

    function refreshSoon() {
        if (pending) {
            return;
        }

        pending = true;
        window.requestAnimationFrame(function () {
            pending = false;
            refresh();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', schedule);
    } else {
        schedule();
    }

    window.addEventListener('resize', schedule, { passive: true });
    window.addEventListener('orientationchange', schedule, { passive: true });
    window.addEventListener('scroll', refreshSoon, { passive: true });

    // Datatable diisi ulang via AJAX (cari/filter/pagination): ukur ulang.
    if (window.MutationObserver) {
        new MutationObserver(function () {
            // Hindari loop: mutasi yang kita buat sendiri sudah dijaga `pending`.
            schedule();
        }).observe(document.body, { childList: true, subtree: true });
    }
})();
