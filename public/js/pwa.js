/**
 * ==========================================================================
 * SAE (Sistem Aplikasi Edukasi) — Progressive Web App Client Controller
 * File: public/js/pwa.js
 * ==========================================================================
 */

(function () {
    'use strict';

    let deferredPrompt = null;
    let newWorkerWaiting = null;

    // Deteksi apakah sedang berjalan dalam mode Standalone PWA
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || 
                         window.navigator.standalone === true;

    if (isStandalone) {
        document.documentElement.classList.add('pwa-standalone');
        localStorage.setItem('sae_pwa_is_installed', 'true');
    }

    // Helper: Periksa apakah aplikasi sudah terpasang
    function isAppAlreadyInstalled() {
        if (isStandalone) {
            return true;
        }
        // Jika browser menangkap deferredPrompt, ini bukti bahwa aplikasi BELUM terpasang di perangkat
        if (deferredPrompt) {
            return false;
        }
        return localStorage.getItem('sae_pwa_is_installed') === 'true';
    }

    // Helper untuk memilih icon (Standar 1-Jenis Universal: Latar Putih dengan Logo SAE Berwarna)
    function getPwaIconUrl(size = 96) {
        return `/img/icons/sae-icon-${size}x${size}.png?v=8`;
    }

    // 1. Sinkronisasi Warna Theme-Color & Ikon PWA Standar Universal
    function syncThemeColor() {
        // Warna theme-color mengikuti tema aktif (diatur public/js/theme-init.js).
        // Fallback ke putih hanya bila theme-init.js tidak tersedia.
        const metaThemeColor = document.getElementById('pwaThemeColorMeta');
        if (metaThemeColor && !window.__SAE_THEME__) {
            metaThemeColor.setAttribute('content', '#FFFFFF');
        }

        const manifestLink = document.getElementById('pwaManifestLink');
        if (manifestLink) {
            manifestLink.setAttribute('href', '/manifest.json?v=8');
        }

        const appleIcon = document.getElementById('pwaAppleTouchIcon');
        if (appleIcon) {
            appleIcon.setAttribute('href', '/img/icons/sae-apple-touch-icon.png?v=8');
        }

        const bannerIcon = document.querySelector('.sae-pwa-banner-icon');
        if (bannerIcon) {
            bannerIcon.src = getPwaIconUrl(96);
        }
    }

    // Sinkronisasi awal aset PWA
    syncThemeColor();

    // Tampilkan versi PWA yang BENAR-BENAR terpasang di perangkat ini + mode pakai.
    // Versi dibaca dari nama cache service worker aktif (sae-pwa-vX.Y.Z), bukan dari
    // server — jadi berguna mendiagnosis kegagalan: terlihat perangkat memakai versi
    // PWA yang mana. Bila kosong, elemen dibiarkan (footer tetap rapi).
    function syncPwaVersionBadge() {
        const els = document.querySelectorAll('[data-pwa-version]');
        if (!els.length) return;

        const mode = isStandalone ? 'Terpasang' : 'Browser';
        const render = (ver) => {
            // `ver` sudah memuat awalan "v" (dari nama cache sae-pwa-vX.Y.Z).
            els.forEach((el) => {
                el.textContent =
                    el.dataset.pwaVersion === 'short'
                        ? ver
                        : `${ver} \u2022 ${mode}`;
                el.title = `Versi PWA (service worker): ${ver}\nMode pakai: ${mode}`;
            });
        };

        if (!('caches' in window)) {
            render('\u2014');
            return;
        }

        caches
            .keys()
            .then((keys) => {
                const key = keys
                    .filter((k) => k.indexOf('sae-pwa-') === 0)
                    .sort()
                    .pop();
                render(key ? key.replace('sae-pwa-', '') : '\u2014');
            })
            .catch(() => render('\u2014'));
    }

    document.addEventListener('DOMContentLoaded', syncPwaVersionBadge);
    if (document.readyState !== 'loading') syncPwaVersionBadge();

    // 2. Registrasi Service Worker & Deteksi Pembaruan
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            const swPath = (window.__SAE_PWA__ && window.__SAE_PWA__.swUrl) || '/sw.js';
            const swScope = (window.__SAE_PWA__ && window.__SAE_PWA__.scope) || '/';

            // Catatan: nilai `window.__SAE_PWA__.swUrl` disuntik dari blade dengan
            // query `?v=<mtime sw.js>` (lihat layouts). Query itu penting karena
            // Cloudflare meng-cache per URL lengkap — '/sw.js' polos bisa tersangkut
            // versi lama sampai purge manual. Bila injeksi tak ada, fallback '/sw.js'.
            // `updateViaCache: 'none'` melengkapi: sw.js tak pernah dari cache HTTP.
            navigator.serviceWorker.register(swPath, { scope: swScope, updateViaCache: 'none' })
                .then((registration) => {
                    // Cek jika sudah ada worker yang waiting
                    if (registration.waiting) {
                        newWorkerWaiting = registration.waiting;
                        showUpdateNotification();
                    }

                    // Deteksi jika ada update baru yang sedang diunduh
                    registration.addEventListener('updatefound', () => {
                        const installingWorker = registration.installing;
                        if (!installingWorker) return;

                        installingWorker.addEventListener('statechange', () => {
                            if (installingWorker.state === 'installed' && navigator.serviceWorker.controller) {
                                newWorkerWaiting = installingWorker;
                                showUpdateNotification();
                            }
                        });
                    });

                    // PWA desktop/mobile bisa terbuka berhari-hari tanpa navigasi, sehingga
                    // browser tidak pernah memeriksa sw.js baru. Paksa cek berkala + saat
                    // aplikasi kembali tampil (visibilitychange) / jaringan pulih (online).
                    //
                    // `registration.update()` saja tidak cukup: URL sw.js memakai query
                    // ?v=<mtime>, jadi CDN bisa menyajikan versi lama untuk URL itu. Probe
                    // di bawah memakai URL unik + no-store agar selalu sampai origin, lalu
                    // membandingkan CACHE_NAME dengan cache yang benar-benar aktif.
                    const probeUpdate = async () => {
                        // Tanpa controller aktif (kunjungan pertama / SW belum siap),
                        // cache belum terbentuk — probe hanya akan memicu reload palsu.
                        if (!navigator.serviceWorker.controller) return;

                        try {
                            const res = await fetch('/sw.js?probe=' + Date.now(), { cache: 'no-store' });
                            if (!res.ok) return;

                            const match = (await res.text()).match(/CACHE_NAME\s*=\s*["']([^"']+)["']/);
                            if (!match) return;

                            const version = match[1];
                            if ((await caches.keys()).includes(version)) return;
                            if (sessionStorage.getItem('sae_pwa_probe') === version) return;

                            sessionStorage.setItem('sae_pwa_probe', version);
                            // Tandai: halaman ini sudah di-reload oleh probe, jadi
                            // controllerchange setelah SW baru aktif tidak perlu reload lagi.
                            sessionStorage.setItem('sae_pwa_skip_reload', '1');
                            window.location.reload();
                        } catch (_) {
                            // Jaringan bermasalah / SW belum siap — coba lagi di siklus berikutnya.
                        }
                    };

                    const checkUpdate = () => {
                        registration.update().catch(() => {});
                        probeUpdate();
                    };

                    probeUpdate();
                    setInterval(checkUpdate, 30 * 60 * 1000);
                    document.addEventListener('visibilitychange', () => {
                        if (document.visibilityState === 'visible') checkUpdate();
                    });
                    window.addEventListener('online', checkUpdate);
                })
                .catch((err) => {
                    console.warn('[SAE-PWA] ServiceWorker registration failed:', err);
                });

            // Reload otomatis saat controller berganti (setelah SKIP_WAITING)
            let refreshing = false;
            navigator.serviceWorker.addEventListener('controllerchange', () => {
                if (sessionStorage.getItem('sae_pwa_skip_reload') === '1') {
                    sessionStorage.removeItem('sae_pwa_skip_reload');
                    return;
                }
                if (!refreshing) {
                    refreshing = true;
                    window.location.reload();
                }
            });
        });
    }

    // 3. Menampilkan Toast Notifikasi Pembaruan Aplikasi
    function showUpdateNotification() {
        if (document.getElementById('saePwaUpdateBanner')) return;

        const banner = document.createElement('div');
        const isMobileScreen = window.innerWidth <= 768;
        const bottomOffset = isMobileScreen 
            ? 'calc(80px + env(safe-area-inset-bottom, 12px))' 
            : 'max(24px, env(safe-area-inset-bottom, 24px))';
        const rightOffset = isMobileScreen ? '12px' : '24px';
        const leftOffset = isMobileScreen ? '12px' : 'auto';

        banner.style.cssText = `
            position: fixed;
            bottom: ${bottomOffset};
            right: ${rightOffset};
            left: ${leftOffset};
            z-index: 1000001;
            background: var(--bg-card, #131b2e);
            border: 1px solid var(--border-glow, rgba(79,110,247,0.4));
            box-shadow: 0 16px 36px rgba(0,0,0,0.5);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-radius: 14px;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            max-width: ${isMobileScreen ? 'none' : '380px'};
            animation: pwaSlideUp 0.3s ease;
        `;

        banner.innerHTML = `
            <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(79,110,247,0.15); color: var(--primary, #4f6ef7); display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;">
                <i class="fas fa-arrows-rotate"></i>
            </div>
            <div style="flex: 1; min-width: 0;">
                <div style="font-size: 0.88rem; font-weight: 700; color: var(--text-main, #f8fafc); margin-bottom: 2px;">
                    Pembaruan Tersedia
                </div>
                <div style="font-size: 0.76rem; color: var(--text-muted, #94a3b8); line-height: 1.3;">
                    Versi aplikasi baru siap digunakan.
                </div>
            </div>
            <button type="button" id="btnApplyPwaUpdate" style="background: var(--primary, #4f6ef7); color: #ffffff; border: none; border-radius: 8px; padding: 7px 12px; font-size: 0.8rem; font-weight: 600; cursor: pointer; white-space: nowrap; touch-action: manipulation;">
                Muat Ulang
            </button>
        `;

        banner.style.pointerEvents = 'auto';
        document.body.appendChild(banner);

        document.getElementById('btnApplyPwaUpdate')?.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();

            const btn = event.currentTarget;
            if (btn.dataset.loading === '1') return;
            btn.dataset.loading = '1';
            btn.disabled = true;
            btn.textContent = 'Memuat...';

            // Penanda probe yang tersisa bisa menelan controllerchange sehingga
            // klik terasa tidak bereaksi — bersihkan sebelum meminta reload.
            try {
                sessionStorage.removeItem('sae_pwa_skip_reload');
            } catch (e) {
                // abaikan
            }

            let reloaded = false;
            const reload = () => {
                if (reloaded) return;
                reloaded = true;
                window.location.reload();
            };

            if (newWorkerWaiting) {
                // Bila worker sudah obsolete / tak menjawab, reload tetap jalan.
                window.setTimeout(reload, 1500);
                try {
                    newWorkerWaiting.postMessage({ type: 'SKIP_WAITING' });
                } catch (e) {
                    reload();
                }
            } else {
                // Tak ada worker menunggu (mis. sudah aktif di tab lain): cukup reload.
                reload();
            }
        });
    }

    // 4. Penawaran Instalasi Aplikasi Halaman (In-Page Install Offer Banner)
    function showInstallPromptBanner() {
        // Jangan pernah tampilkan banner jika sedang di mode Standalone atau aplikasi sudah terpasang
        if (isStandalone || isAppAlreadyInstalled()) {
            const existingBanner = document.getElementById('saePwaInstallBanner');
            if (existingBanner) existingBanner.remove();
            return;
        }

        if (document.getElementById('saePwaInstallBanner')) return;

        // Cek apakah baru saja ditutup dalam 24 jam terakhir (versi 3)
        const dismissedAt = localStorage.getItem('sae_pwa_install_dismissed_v3');
        if (dismissedAt) {
            const diffHours = (Date.now() - parseInt(dismissedAt, 10)) / (1000 * 60 * 60);
            if (diffHours < 24) {
                return;
            }
        }

        const banner = document.createElement('div');
        banner.className = 'sae-pwa-banner';
        banner.id = 'saePwaInstallBanner';

        banner.innerHTML = `
            <div class="sae-pwa-banner-header">
                <img src="${getPwaIconUrl(96)}" class="sae-pwa-banner-icon" alt="SAE App Icon" onerror="this.src='/img/logo-icon.png'">
                <div class="sae-pwa-banner-info">
                    <div class="sae-pwa-banner-title">
                        <span>Pasang Aplikasi SAE</span>
                        <span class="sae-pwa-banner-badge">Resmi</span>
                    </div>
                    <div class="sae-pwa-banner-desc">
                        Akses lebih cepat, terminal presensi realtime, dan hemat kuota langsung di layar utama.
                    </div>
                </div>
                <button type="button" class="sae-pwa-banner-close" onclick="dismissPwaInstallPrompt()" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="sae-pwa-banner-actions">
                <button type="button" class="btn-pwa-action-dismiss" onclick="dismissPwaInstallPrompt()">
                    Nanti Saja
                </button>
                <button type="button" class="btn-pwa-action-install" onclick="installSaePwa()">
                    <i class="fas fa-download"></i> Pasang Sekarang
                </button>
            </div>
        `;

        document.body.appendChild(banner);
    }

    // Fungsi Global untuk Menutup Penawaran Instalasi
    window.dismissPwaInstallPrompt = function () {
        const banner = document.getElementById('saePwaInstallBanner');
        if (banner) {
            banner.style.opacity = '0';
            banner.style.transform = 'translateY(20px)';
            setTimeout(() => {
                banner.remove();
            }, 300);
        }
        localStorage.setItem('sae_pwa_install_dismissed_v3', Date.now().toString());
    };

    // Helper tunggal ter-debounce untuk notifikasi sukses instalasi (Mencegah notifikasi ganda)
    let hasNotifiedInstallSuccess = false;
    let installFallbackTimer = null;

    function notifyInstallSuccess() {
        if (installFallbackTimer) {
            clearTimeout(installFallbackTimer);
            installFallbackTimer = null;
        }

        if (hasNotifiedInstallSuccess) {
            return;
        }
        hasNotifiedInstallSuccess = true;
        setTimeout(() => {
            hasNotifiedInstallSuccess = false;
        }, 10000);

        localStorage.setItem('sae_pwa_is_installed', 'true');
        localStorage.setItem('sae_pwa_installed_at', Date.now().toString());

        // Bersihkan notifikasi proses sebelumnya agar tidak menumpuk ganda di layar
        if (window.SAE && typeof window.SAE.clearToasts === 'function') {
            window.SAE.clearToasts();
        }

        // Langsung hilangkan penawaran pasang aplikasi di halaman
        const banner = document.getElementById('saePwaInstallBanner');
        if (banner) banner.remove();
        updateInstallUI(false);

        if (window.Swal) {
            window.SAE.alert("SAE telah berhasil dipasang ke layar utama perangkat Anda.", "Aplikasi Terpasang!", 'success');
        }
    }

    // 5. Tangani Event Instalasi PWA (beforeinstallprompt)
    window.addEventListener('beforeinstallprompt', (e) => {
        // Mencegah mini-infobar default browser agar banner kustom SAE yang tampil rapi
        e.preventDefault();
        deferredPrompt = e;
        localStorage.removeItem('sae_pwa_is_installed');
        localStorage.removeItem('sae_pwa_installed_at');

        if (!isStandalone) {
            updateInstallUI(true);
            setTimeout(() => {
                showInstallPromptBanner();
            }, 800);
        }
    });

    // Fungsi Global untuk Memanggil Prompt Instalasi Native
    window.installSaePwa = async function () {
        const banner = document.getElementById('saePwaInstallBanner');
        const installBtn = banner ? banner.querySelector('.btn-pwa-action-install') : document.querySelector('.btn-pwa-install');
        const originalBtnHtml = installBtn ? installBtn.innerHTML : '';

        // Jika user sedang berada di dalam aplikasi terpasang (Standalone)
        if (isStandalone) {
            if (banner) banner.remove();
            updateInstallUI(false);
            if (window.Swal) {
                window.SAE.alert("SAE sudah aktif dalam mode layar utama perangkat Anda.", "Aplikasi Sudah Terpasang", 'info');
            }
            return;
        }

        // Tampilkan status visual loading pemasangan pada tombol
        if (installBtn) {
            installBtn.disabled = true;
            installBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memasang...';
        }

        // Tampilkan notifikasi awal: Memproses pemasangan (bukan tiba-tiba sukses)
        if (window.SAE && typeof window.SAE.toast === 'function') {
            window.SAE.toast('Memproses pemasangan aplikasi...', 'info', 2800);
        }

        const isSecure = window.isSecureContext || location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1';

        // Jika deferredPrompt belum ada tetapi konteks aman, beri waktu sejenak (polling hingga 2.5 detik)
        if (!deferredPrompt && isSecure) {
            let attempts = 0;
            while (!deferredPrompt && attempts < 5) {
                await new Promise((resolve) => setTimeout(resolve, 500));
                attempts++;
            }
        }

        // 1. Jika Native Prompt Tersedia (Chrome Android / Chromium Desktop)
        if (deferredPrompt) {
            try {
                deferredPrompt.prompt();
                const choiceResult = await deferredPrompt.userChoice;
                if (choiceResult.outcome === 'accepted') {
                    // Langsung hilangkan banner penawaran di halaman
                    if (banner) banner.remove();
                    updateInstallUI(false);

                    // Berikan notifikasi bahwa proses instalasi sedang berjalan di latar belakang OS
                    if (window.SAE && typeof window.SAE.toast === 'function') {
                        window.SAE.toast('Sedang memasang SAE ke layar utama perangkat...', 'info', 3500);
                    }

                    // Pasang timer fallback jika OS tidak memicu event appinstalled
                    if (installFallbackTimer) clearTimeout(installFallbackTimer);
                    installFallbackTimer = setTimeout(() => {
                        notifyInstallSuccess();
                    }, 4000);
                }
            } catch (err) {
                console.warn('[SAE-PWA] Error launching native prompt:', err);
            } finally {
                deferredPrompt = null;
                if (installBtn) {
                    installBtn.disabled = false;
                    installBtn.innerHTML = originalBtnHtml;
                }
            }
            return;
        }

        // Kembalikan tombol ke keadaan normal
        if (installBtn) {
            installBtn.disabled = false;
            installBtn.innerHTML = originalBtnHtml;
        }

        // 2. Jika Native Prompt Tidak Tersedia Langsung (misal: iOS Safari atau menu browser manual)
        // Hilangkan banner penawaran agar tidak menumpuk
        if (banner) banner.remove();

        const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
        let guideTitle = 'Pasang Aplikasi SAE';
        let guideHtml = '';

        if (isIOS) {
            guideTitle = 'Pasang di iPhone / iPad';
            guideHtml = `
                <div style="text-align: left; font-size: 0.88rem; line-height: 1.6; color: var(--text-main, #f8fafc);">
                    <p style="margin-bottom: 8px;">Langkah cepat di Safari iOS:</p>
                    <ol style="padding-left: 20px; margin-bottom: 10px;">
                        <li style="margin-bottom: 6px;">Ketuk ikon <strong>Bagikan (Share 📤)</strong> di bilah navigasi Safari.</li>
                        <li style="margin-bottom: 6px;">Pilih <strong>"Tambah ke Layar Utama" (Add to Home Screen)</strong>.</li>
                        <li>Ketuk <strong>Tambah</strong> di sudut kanan atas.</li>
                    </ol>
                </div>
            `;
        } else {
            guideTitle = 'Pasang ke Layar Utama';
            guideHtml = `
                <div style="text-align: left; font-size: 0.88rem; line-height: 1.6; color: var(--text-main, #f8fafc);">
                    <p style="margin-bottom: 10px; color: var(--text-main, #f8fafc);">
                        Untuk menyelesaikan pemasangan ke layar utama:
                    </p>
                    <div style="background: rgba(79, 110, 247, 0.1); border: 1px solid rgba(79, 110, 247, 0.25); border-radius: 10px; padding: 12px 14px; margin-bottom: 10px;">
                        <div style="margin-bottom: 6px;">1. Ketuk tombol menu <strong>titik tiga (⋮)</strong> di sudut kanan atas browser.</div>
                        <div>2. Pilih menu <strong>"Instal aplikasi"</strong> atau <strong>"Tambahkan ke Layar Utama"</strong>.</div>
                    </div>
                </div>
            `;
        }

        {
            Swal.fire({
                icon: 'info',
                title: guideTitle,
                html: guideHtml,
                imageUrl: getPwaIconUrl(96),
                imageWidth: 52,
                imageHeight: 52,
                imageAlt: 'SAE App Icon',
                confirmButtonText: '<i class="fas fa-check"></i> Saya Mengerti',
                confirmButtonColor: '#4f6ef7',
                background: 'var(--bg-card, #131b2e)',
                color: 'var(--text-main, #f8fafc)'
            });
        }
    };

    // Event saat aplikasi telah berhasil diinstal (baik via prompt native maupun menu browser!)
    window.addEventListener('appinstalled', () => {
        deferredPrompt = null;
        notifyInstallSuccess();
    });

    // Helper untuk mengaktifkan/menonaktifkan tombol instalasi di UI
    function updateInstallUI(available) {
        const isInstalled = isAppAlreadyInstalled();
        const installBtns = document.querySelectorAll('.btn-pwa-install, #btnPwaInstallNav');
        installBtns.forEach(btn => {
            if (available && !isInstalled && !isStandalone) {
                btn.style.display = 'inline-flex';
            } else {
                btn.style.display = 'none';
            }
        });
    }

    // Inisialisasi awal UI instalasi
    document.addEventListener('DOMContentLoaded', () => {
        if (isStandalone) {
            updateInstallUI(false);
            const banner = document.getElementById('saePwaInstallBanner');
            if (banner) banner.remove();
            return;
        }

        // Cek jika browser mendukung pemeriksaan aplikasi terkait yang sudah terpasang
        if ('getInstalledRelatedApps' in navigator) {
            navigator.getInstalledRelatedApps().then((relatedApps) => {
                if (relatedApps && relatedApps.length > 0) {
                    localStorage.setItem('sae_pwa_is_installed', 'true');
                    updateInstallUI(false);
                    const banner = document.getElementById('saePwaInstallBanner');
                    if (banner) banner.remove();
                } else {
                    // Jika relatedApps kosong, pastikan flag stale dibersihkan
                    localStorage.removeItem('sae_pwa_is_installed');
                }
            }).catch(() => {});
        }

        updateInstallUI(false);

        // Jika belum terinstal, rencanakan pemunculan penawaran instalasi
        if (!isAppAlreadyInstalled()) {
            const isSecure = window.isSecureContext || location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1';
            const delay = isSecure ? 3000 : 2500;
            setTimeout(() => {
                if (!isAppAlreadyInstalled()) {
                    showInstallPromptBanner();
                }
            }, delay);
        }
    });

    // Helper konversi Base64 VAPID Key untuk Web Push
    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    /**
     * ==========================================================================
     * 6. SAE Web Push & Local Notification API (Keamanan & Integritas Terpadu)
     * Siap untuk integrasi:
     * - Presensi Murid -> Orang Tua / Wali
     * - E-Izin Keluar-Masuk Sekolah -> Wali Kelas / Guru Piket
     * - Pengumuman & Siaran Broadcast Sekolah
     * ==========================================================================
     */
    window.SaeNotification = {
        // Cek apakah browser & OS mendukung Web Notification
        isSupported: function () {
            return ('Notification' in window) && ('serviceWorker' in navigator);
        },

        // Status izin saat ini: 'default', 'granted', 'denied', 'unsupported'
        getPermissionStatus: function () {
            if (!this.isSupported()) return 'unsupported';
            return Notification.permission;
        },

        // Meminta izin notifikasi secara aman
        requestPermission: async function () {
            if (!this.isSupported()) {
                return { status: 'unsupported', isGranted: false, message: 'Perangkat ini belum mendukung Web Notification.' };
            }
            try {
                const permission = await Notification.requestPermission();
                return { status: permission, isGranted: permission === 'granted' };
            } catch (err) {
                console.warn('[SAE-Notification] Gagal meminta izin notifikasi:', err);
                return { status: 'error', isGranted: false, error: err };
            }
        },

        // Menampilkan notifikasi lokal melalui Service Worker
        showLocal: async function (title, options = {}) {
            if (!this.isSupported()) return false;

            if (Notification.permission !== 'granted') {
                const req = await this.requestPermission();
                if (!req.isGranted) return false;
            }

            try {
                const reg = await navigator.serviceWorker.ready;
                const defaultIcon = getPwaIconUrl(192);
                const defaultBadge = getPwaIconUrl(96);

                const notificationOptions = {
                    body: options.body || '',
                    icon: options.icon || defaultIcon,
                    badge: options.badge || defaultBadge,
                    image: options.image || undefined,
                    tag: options.tag || 'sae-notify-' + Date.now(),
                    renotify: options.renotify !== false,
                    vibrate: options.vibrate || [200, 100, 200],
                    data: options.data || { url: '/' },
                    actions: options.actions || [
                        { action: 'open', title: 'Buka' },
                        { action: 'close', title: 'Tutup' }
                    ]
                };

                await reg.showNotification(title, notificationOptions);
                return true;
            } catch (err) {
                console.warn('[SAE-Notification] Gagal menampilkan notifikasi:', err);
                return false;
            }
        },

        // Mendaftarkan Subscription Push Token (VAPID) untuk backend Web Push
        subscribePush: async function (vapidPublicKey) {
            if (!this.isSupported()) return null;
            try {
                const reg = await navigator.serviceWorker.ready;
                let subscription = await reg.pushManager.getSubscription();

                if (!subscription && vapidPublicKey) {
                    const convertedVapidKey = urlBase64ToUint8Array(vapidPublicKey);
                    subscription = await reg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: convertedVapidKey
                    });
                }
                return subscription;
            } catch (err) {
                console.warn('[SAE-Notification] Gagal subscribe Web Push:', err);
                return null;
            }
        }
    };

    // Auto-prompt request izin notifikasi saat interaksi pertama pengguna di dashboard
    document.addEventListener('click', function requestNotifOnce() {
        if ('Notification' in window && Notification.permission === 'default' && window.SaeNotification) {
            window.SaeNotification.requestPermission();
        }
        document.removeEventListener('click', requestNotifOnce);
    }, { once: true });

})();
