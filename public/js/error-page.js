/**
 * SAE - Halaman error (419, 500): sinkron tema + aksi tombol.
 */
(function () {
    try {
        // Tema otomatis mengikuti waktu (sama dengan public/js/theme-init.js):
        // terang 06.00–17.59, gelap 18.00–05.59. Pilihan manual dihormati.
        var stored = localStorage.getItem('sae_theme');
        var theme;
        if (stored === 'light' || stored === 'dark') {
            theme = stored;
        } else {
            var hour = new Date().getHours();
            theme = hour >= 6 && hour < 18 ? 'light' : 'dark';
        }
        if (theme === 'light') document.documentElement.setAttribute('data-theme', 'light');
        else document.documentElement.removeAttribute('data-theme');
    } catch (e) {}

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-err-action]');
        if (!btn) return;

        var action = btn.getAttribute('data-err-action');
        if (action === 'reload') {
            window.location.reload();
        } else if (action === 'back') {
            var fallback = btn.getAttribute('data-fallback');
            if (window.history.length > 1 && document.referrer && document.referrer.indexOf(window.location.origin) === 0 && document.referrer !== window.location.href) {
                history.back();
            } else if (fallback) {
                window.location.href = fallback;
            } else {
                history.back();
            }
        } else if (action === 'back-refresh') {
            // Muat ulang halaman asal lewat GET agar token CSRF baru terbentuk.
            var fallback = btn.getAttribute('data-fallback') || '/';
            var ref = document.referrer;
            if (ref && ref.indexOf(window.location.origin) === 0 && ref !== window.location.href) {
                window.location.href = ref;
            } else {
                window.location.href = fallback;
            }
        }
    });
})();
