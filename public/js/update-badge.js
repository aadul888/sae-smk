/**
 * Badge "Baru" pada menu sidebar "Update Sistem".
 *
 * Sumber utama: cache server (UpdateService::cachedPendingUpdate) yang diisi
 * checkUpdate(). Bila cache kosong/stale, badge ini menembak
 * /dashboard/update/check?fresh=1 maksimal sekali per 10 menit per browser;
 * fresh=1 memaksa cek jaringan (di-throttle server 5 menit) sehingga commit
 * baru langsung terdeteksi tanpa harus membuka halaman Update Sistem.
 */
(function () {
    'use strict';

    const badge = document.getElementById('saeNavUpdateBadge');
    if (!badge) return;

    // Server sudah menyatakan ada pembaruan - tidak perlu request.
    if (!badge.hidden) return;

    const url = badge.dataset.checkUrl;
    if (!url) return;

    const KEY = 'sae:update-badge-checked-at';
    const TTL = 10 * 60 * 1000; // 10 menit

    let last = 0;
    try {
        last = Number(localStorage.getItem(KEY) || 0);
    } catch (e) {
        // localStorage diblokir (mode privat) - tetap cek, tanpa throttle.
    }
    if (last && Date.now() - last < TTL) return;

    let freshUrl = url;
    try {
        const u = new URL(url, window.location.origin);
        u.searchParams.set('fresh', '1');
        freshUrl = u.toString();
    } catch (e) {
        freshUrl = url + (url.includes('?') ? '&' : '?') + 'fresh=1';
    }

    fetch(freshUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then((res) => (res.ok ? res.json() : null))
        .then((json) => {
            if (!json || !json.data) return; // 403/offline: simpan tidak ada, coba lain waktu
            try {
                localStorage.setItem(KEY, String(Date.now()));
            } catch (e) {
                // abaikan: throttling bersifat opsional
            }
            badge.hidden = !json.data.updates_available;
        })
        .catch(() => {
            // Offline / gagal cek: badge cukup tidak tampil.
        });
})();
