/**
 * Badge "Baru" pada menu sidebar "Update Sistem".
 *
 * Cek pembaruan butuh git fetch / GitHub API, jadi tidak boleh dijalankan di
 * setiap muat halaman: hasilnya disimpan di localStorage dan dicek ulang
 * maksimal sekali per jam per browser. Server tetap memakai jalur yang sama
 * dengan panel update (/dashboard/update/check).
 */
(function () {
    'use strict';

    const badge = document.getElementById('saeNavUpdateBadge');
    if (!badge) return;

    const url = badge.dataset.checkUrl;
    if (!url) return;

    const KEY = 'sae:update-badge-checked-at';
    const TTL = 60 * 60 * 1000; // 1 jam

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
            try {
                localStorage.setItem(KEY, String(Date.now()));
            } catch (e) {
                // abaikan: throttling bersifat opsional
            }
            if (json && json.data && json.data.updates_available) {
                badge.hidden = false;
            }
        })
        .catch(() => {
            // Offline / gagal cek: badge cukup tidak tampil.
        });
})();
