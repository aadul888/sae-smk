/**
 * Badge "Baru" pada menu sidebar "Update Sistem".
 *
 * Sumber utama: cache server (UpdateService::cachedPendingUpdate) yang diisi
 * checkUpdate(). Bila cache kosong/stale, badge ini menembak
 * /dashboard/update/check maksimal sekali per 10 menit per browser; endpoint
 * itu sekaligus memperbarui cache server, jadi render sidebar berikutnya
 * sudah akurat tanpa git fetch.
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

    fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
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
