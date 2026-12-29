/* ==========================================================================
   SAE (Sistem Aplikasi Edukasi) — Progressive Web App Service Worker
   Version: 1.6.0 - Full Offline / Self-Hosted Assets
   Scope: /
   PENTING: naikkan CACHE_NAME setiap deploy yang mengubah aset di
   PRECACHE_ASSETS. Tanpa itu perangkat lama tetap menyajikan berkas basi.
   ========================================================================== */

const CACHE_NAME = "sae-pwa-v1.9.16";
const OFFLINE_URL = "/offline";

// Aset inti yang di-precache saat instalasi service worker
// Seluruh font & ikon kini LOKAL — tidak memerlukan koneksi internet
const PRECACHE_ASSETS = [
    OFFLINE_URL,
    "/css/fonts.css",
    "/css/sae.css",
    // Dashboard CSS dipecah dari dashboard.css (urutan = cascade, lihat
    // resources/views/partials/dashboard-css.blade.php)
    "/css/dashboard-shell.css",
    "/css/dashboard-header.css",
    "/css/dashboard-mobile-nav.css",
    "/css/dashboard-datatable.css",
    "/css/dashboard-mobile-responsive.css",
    "/css/dashboard-responsive-profile.css",
    "/css/dashboard-forms.css",
    "/css/dashboard-tabs-modals.css",
    "/css/dashboard-cards-actions.css",
    "/css/dashboard-mobile-tables.css",
    "/css/dashboard-mobile-hardening.css",
    "/css/dashboard-minimal.css",
    "/css/dashboard-peserta-didik.css",
    "/css/presensi.css",
    // Kartu pelajar CSS dipecah dari kartu-pelajar.css (urutan = cascade,
    // lihat resources/views/partials/kartu-pelajar-css.blade.php)
    "/css/kartu-pelajar-card.css",
    "/css/kartu-pelajar-viewer.css",
    "/css/kartu-pelajar-verifikasi.css",
    "/css/kartu-pelajar-dashboard.css",
    "/css/formulir-public.css",
    "/fonts/plus-jakarta-sans/plus-jakarta-sans-latin.woff2",
    "/fonts/plus-jakarta-sans/plus-jakarta-sans-latin-ext.woff2",
    "/fonts/plus-jakarta-sans/plus-jakarta-sans-vietnamese.woff2",
    "/fonts/plus-jakarta-sans/plus-jakarta-sans-cyrillic-ext.woff2",
    "/js/sae.js",
    "/js/pwa.js",
    "/js/dashboard.js",
    "/js/mobile-ui.js",
    "/js/table-scroll-hint.js",
    "/js/peserta-didik.js",
    "/js/presensi-scan.js",
    "/vendor/jsqr/jsqr.min.js",
    "/vendor/fontawesome/css/all.min.css",
    // Webfont ikon FontAwesome WAJIB di-precache: tanpa ini, mode offline
    // (atau buka pertama tanpa jaringan) kehilangan glyph → ikon jadi kotak (tofu).
    "/vendor/fontawesome/webfonts/fa-solid-900.woff2",
    "/vendor/fontawesome/webfonts/fa-regular-400.woff2",
    "/vendor/fontawesome/webfonts/fa-brands-400.woff2",
    "/vendor/sweetalert2/sweetalert2.all.min.js",
    "/vendor/chartjs/chart.umd.min.js",
    "/img/logo-icon.png",
    "/img/banner/banner-sekolah.svg",
    "/img/banner/banner-id-card.svg",
    "/img/banner/banner-informasi.svg",
    "/img/icons/sae-icon-192x192.png",
    "/img/icons/sae-icon-512x512.png",
    "/img/icons/icon-192x192.png",
    "/img/icons/icon-512x512.png",
];

// Alamat URL yang WAJIB Network-Only (TIDAK BOLEH di-cache demi keamanan & keakuratan data)
const NETWORK_ONLY_PATTERNS = [
    /^\/api\//i,
    /^\/manifest/i,
    /^\/login/i,
    /^\/logout/i,
    /^\/auth\//i,
    /^\/presensi\/scan\/process/i,
    /^\/presensi\/scan\/unlock/i,
    /^\/presensi\/scan\/lock/i,
    /^\/receive-data/i,
    /^\/install/i,
    // Pratinjau berkas siswa: URL tetap sama saat siswa mengganti berkas
    // (baris DB tetap, `id` tak berubah). Tanpa bypass, stale-while-revalidate
    // menyajikan PDF LAMA dari cache walau server sudah punya berkas baru.
    /^\/dashboard\/berkas\/preview\//i,
    /\/berkas\/preview\//i,
];

// 1. Install Event: Cache Core Shell
self.addEventListener("install", (event) => {
    event.waitUntil(
        caches
            .open(CACHE_NAME)
            .then(async (cache) => {
                // Gunakan addAll dengan toleransi kegagalan parsial jika beberapa vendor asset belum ada
                for (const asset of PRECACHE_ASSETS) {
                    try {
                        // cache:"reload" → bypass cache HTTP. Tanpa ini, 404 lama
                        // (mis. saat vhost sempat menolak /vendor/*) bisa tersimpan
                        // berjam-jam di perangkat dan precache ikut gagal → tofu.
                        await cache.add(new Request(asset, { cache: "reload" }));
                    } catch (err) {
                        console.warn(
                            "[SAE-PWA] Failed to precache:",
                            asset,
                            err,
                        );
                    }
                }
            })
            .then(() => self.skipWaiting()),
    );
});

// 2. Activate Event: Clean up old caches
self.addEventListener("activate", (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) => {
                return Promise.all(
                    keys.map((key) => {
                        if (key !== CACHE_NAME) {
                            return caches.delete(key);
                        }
                    }),
                );
            })
            .then(() => self.clients.claim()),
    );
});

// 3. Helper: Periksa apakah request harus di-bypass
// Sejak v1.2.0: TIDAK ADA aset eksternal — seluruh font & icon sudah lokal
function shouldBypassCache(request) {
    if (request.method !== "GET") return true;

    const url = new URL(request.url);
    // Hanya tangani request dari origin yang sama
    // Abaikan request ke domain luar (tidak relevan lagi setelah self-hosted)
    if (url.origin !== self.location.origin) {
        return true;
    }

    // Cek pattern Network-Only
    return NETWORK_ONLY_PATTERNS.some((pattern) => pattern.test(url.pathname));
}

// 4. Fetch Event: Intelligent Strategy
self.addEventListener("fetch", (event) => {
    const request = event.request;

    // Abaikan jika bukan GET atau masuk kriteria bypass
    if (shouldBypassCache(request)) {
        return;
    }

    const isHtmlNavigation =
        request.mode === "navigate" ||
        (request.headers.get("accept") &&
            request.headers.get("accept").includes("text/html"));

    if (isHtmlNavigation) {
        // Strategi: Network-First dengan Offline Fallback
        event.respondWith(
            fetch(request)
                .then((networkResponse) => {
                    // Update cache jika response valid
                    if (networkResponse && networkResponse.status === 200) {
                        const responseClone = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(request, responseClone);
                        });
                    }
                    return networkResponse;
                })
                .catch(async () => {
                    // Coba ambil dari cache halaman yang bersangkutan
                    const cachedResponse = await caches.match(request);
                    if (cachedResponse) {
                        return cachedResponse;
                    }
                    // Jika tidak ada di cache, tampilkan halaman offline terstandarisasi SAE
                    const offlinePage = await caches.match(OFFLINE_URL);
                    return (
                        offlinePage ||
                        new Response(
                            "<h1>Offline</h1><p>Anda sedang tidak terhubung ke internet. Silakan periksa koneksi Anda.</p>",
                            {
                                headers: {
                                    "Content-Type": "text/html; charset=utf-8",
                                },
                            },
                        )
                    );
                }),
        );
        return;
    }

    // Untuk aset statis (CSS, JS, Gambar, Web Fonts): Stale-While-Revalidate
    event.respondWith(
        caches.match(request).then((cachedResponse) => {
            // Font: paksa ambil dari jaringan, bypass cache HTTP. Cache HTTP bisa
            // menyimpan 404 lama (mis. vhost sempat menolak /vendor/*) selama
            // berjam-jam → ikon tetap kotak walau origin sudah benar.
            const netRequest =
                request.destination === "font"
                    ? new Request(request, { cache: "reload" })
                    : request;
            const fetchPromise = fetch(netRequest)
                .then((networkResponse) => {
                    if (
                        networkResponse &&
                        networkResponse.status === 200 &&
                        networkResponse.type === "basic"
                    ) {
                        const responseClone = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(request, responseClone);
                        });
                    }
                    return networkResponse;
                })
                .catch(() => {
                    // Ignore background fetch error if offline
                });

            return cachedResponse || fetchPromise;
        }),
    );
});

// 5. Message Event: Skip waiting saat tombol update ditekan
self.addEventListener("message", (event) => {
    if (event.data && event.data.type === "SKIP_WAITING") {
        self.skipWaiting();
    }
});

// 6. Push Event: Menerima Pesan Web Push dari Server (Presensi Siswa, E-Izin Wali Kelas, Broadcast Sekolah)
self.addEventListener("push", (event) => {
    let data = {};
    if (event.data) {
        try {
            data = event.data.json();
        } catch (e) {
            data = { title: "SAE Notifikasi", body: event.data.text() };
        }
    } else {
        data = {
            title: "SAE Notifikasi",
            body: "Ada informasi dan pembaruan terbaru dari sekolah.",
        };
    }

    const title = data.title || "SAE - Sistem Aplikasi Edukasi";
    const options = {
        body: data.body || "",
        icon: data.icon || "/img/icons/icon-192x192.png",
        badge: data.badge || "/img/icons/icon-96x96.png",
        image: data.image || undefined,
        tag: data.tag || "sae-push-" + Date.now(),
        renotify: data.renotify !== false,
        vibrate: data.vibrate || [200, 100, 200],
        data: data.data || { url: "/" },
        actions: data.actions || [
            { action: "open", title: "Buka Aplikasi" },
            { action: "close", title: "Tutup" },
        ],
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

// 7. Notification Click Event: Navigasi Cerdas saat Notifikasi Diketuk
self.addEventListener("notificationclick", (event) => {
    event.notification.close();

    if (event.action === "close") {
        return;
    }

    const targetUrl =
        event.notification.data && event.notification.data.url
            ? event.notification.data.url
            : "/";

    event.waitUntil(
        clients
            .matchAll({ type: "window", includeUncontrolled: true })
            .then((clientList) => {
                // Jika ada jendela atau tab SAE yang sedang terbuka, fokuskan dan arahkan
                for (const client of clientList) {
                    if (
                        client.url.includes(self.location.origin) &&
                        "focus" in client
                    ) {
                        if ("navigate" in client && targetUrl !== "/") {
                            client.navigate(targetUrl);
                        }
                        return client.focus();
                    }
                }
                // Jika tidak ada jendela yang terbuka, buka jendela/tab baru
                if (clients.openWindow) {
                    return clients.openWindow(targetUrl);
                }
            }),
    );
});

// 8. Notification Close Event
self.addEventListener("notificationclose", (event) => {
    // Hook aman untuk analitik atau pembersihan data
});
