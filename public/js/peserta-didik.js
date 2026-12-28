/**
 * Script Interaksi Dashboard Peserta Didik SAE
 * Standar: Vanilla JS terpisah, SweetAlert2 notification, Mobile Responsive
 */
document.addEventListener('DOMContentLoaded', function () {
    const btnCopyNisn = document.querySelector('.btn-copy-nisn');
    if (btnCopyNisn) {
        let lastCopyTime = 0;

        const copyNisnHandler = function (e) {
            const now = Date.now();
            if (now - lastCopyTime < 500) return; // Cegah double trigger touch + click
            lastCopyTime = now;

            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }

            const nisn = this.getAttribute('data-nisn') || this.querySelector('.nisn-text')?.textContent?.trim();
            if (!nisn) return;

            const onSuccess = () => {
                // 1. Feedback visual pada elemen tombol
                const icon = this.querySelector('i');
                const origClass = icon ? icon.className : '';
                if (icon) icon.className = 'fas fa-check text-success';
                this.style.borderColor = '#10b981';
                this.style.background = 'rgba(16, 185, 129, 0.2)';
                this.style.color = '#10b981';

                setTimeout(() => {
                    if (icon) icon.className = origClass;
                    this.style.borderColor = 'rgba(6,182,212,0.45)';
                    this.style.background = 'rgba(6,182,212,0.12)';
                    this.style.color = '#38bdf8';
                }, 1500);

                // 2. SweetAlert2 Toast
                if (typeof Swal !== 'undefined') {
                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2000,
                        timerProgressBar: true,
                        background: '#0f172a',
                        color: '#f8fafc',
                        didOpen: (toast) => {
                            toast.style.border = '1px solid rgba(6,182,212,0.4)';
                            toast.style.boxShadow = '0 8px 24px rgba(0,0,0,0.5)';
                        }
                    });
                    Toast.fire({
                        icon: 'success',
                        title: `NISN ${nisn} berhasil disalin!`
                    });
                }
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(nisn).then(onSuccess).catch(() => {
                    fallbackCopyText(nisn, onSuccess);
                });
            } else {
                fallbackCopyText(nisn, onSuccess);
            }
        };

        btnCopyNisn.addEventListener('click', copyNisnHandler);
        btnCopyNisn.addEventListener('touchend', copyNisnHandler);
    }

    function fallbackCopyText(text, cb) {
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'fixed';
        textArea.style.left = '-999999px';
        textArea.style.top = '-999999px';
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
            document.execCommand('copy');
            if (cb) cb();
        } catch (err) {
            console.error('Fallback copy NISN gagal:', err);
        }
        document.body.removeChild(textArea);
    }
});

/**
 * SAE - Dashboard Peserta Didik: tombol presensi mandiri (5 kondisi warna)
 * + modal kamera selfie. Memakai endpoint presensi mandiri yang sama.
 */
document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('pdPresensi');
    if (!root) return;

    // Notifikasi presensi sekali tampil (global toast di atas), tidak diulang saat reload/pindah halaman.
    try {
        const pendingToast = sessionStorage.getItem('saePresensiToast');
        if (pendingToast) {
            sessionStorage.removeItem('saePresensiToast');
            const t = JSON.parse(pendingToast);
            if (window.SAE && typeof window.SAE.toast === 'function') {
                window.SAE.toast(t.message || 'Kehadiran berhasil dicatat.', t.type || 'success', 3500);
            }
        }
    } catch (e) {}

    const cfg = {
        aktif: root.dataset.aktif === '1',
        libur: root.dataset.libur === '1',
        alasanLibur: root.dataset.alasanLibur || 'Hari ini bukan hari aktif belajar.',
        canSubmit: root.dataset.canSubmit === '1',
        requireCamera: root.dataset.requireCamera === '1',
        requireLocation: root.dataset.requireLocation === '1',
        lat: parseFloat(root.dataset.lat),
        lon: parseFloat(root.dataset.lon),
        radius: parseFloat(root.dataset.radius || '0'),
        jamMasukMulai: root.dataset.jamMasukMulai || '06:00',
        jamMasukSelesai: root.dataset.jamMasukSelesai || '07:15',
        jamPulangMulai: root.dataset.jamPulangMulai || '14:30',
        toleransi: parseInt(root.dataset.toleransi || '0', 10) || 0,
        sudahMasuk: root.dataset.sudahMasuk || '',
        sudahPulang: root.dataset.sudahPulang || '',
        storeUrl: root.dataset.storeUrl || '',
        batasTerlambatMenit: 15,
    };

    const needLocation = cfg.requireLocation || (!isNaN(cfg.lat) && !isNaN(cfg.lon) && cfg.radius > 0);
    const btn = document.getElementById('pdPresensiBtn');
    const stateEl = document.getElementById('pdPresensiState');
    const hintEl = document.getElementById('pdPresensiHint');
    const clockEl = document.getElementById('pdPresensiClock');
    const dateEl = document.getElementById('pdPresensiDate');
    const modalClockEl = document.getElementById('pdPresensiModalClock');
    const modalDateEl = document.getElementById('pdPresensiModalDate');

    const modal = document.getElementById('pdPresensiModal');
    const modalTitle = document.getElementById('pdPresensiModalTitle');
    const modalClose = document.getElementById('pdPresensiClose');
    const modalAlert = document.getElementById('pdPresensiAlert');
    const modalLokasi = document.getElementById('pdPresensiLokasi');
    const video = document.getElementById('pdPresensiVideo');
    const preview = document.getElementById('pdPresensiPreview');
    const placeholder = document.getElementById('pdPresensiPlaceholder');
    const btnAmbil = document.getElementById('pdPresensiAmbil');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let permCamera = 'granted';
    let permLocation = 'granted';
    let position = null;
    let lokasiDistance = null;
    let lokasiState = needLocation ? 'pending' : 'ok';
    let lokasiText = needLocation ? 'Mendeteksi lokasi...' : 'Lokasi tidak diwajibkan.';
    let geoWatchId = null;
    let geoWatchPending = false;
    let geoFixes = [];
    let geoSampleTimer = null;
    let geoSampling = false;
    let geoSession = 0;
    const MAX_GEO_FIXES = 8;
    let stream = null;
    let snapshotBase64 = '';
    let modalAction = 'masuk';
    let busy = false;
    let uiState = { state: 'gray', action: null, openable: false, label: '', hint: '' };

    function toMinutes(hhmm) {
        const parts = String(hhmm || '0:0').split(':');
        return (parseInt(parts[0], 10) || 0) * 60 + (parseInt(parts[1], 10) || 0);
    }

    function geoMaxAccuracy() {
        const radius = cfg.radius > 0 ? cfg.radius : 100;
        return Math.max(15, Math.min(100, radius * 0.5));
    }

    function recordGeoFix(pos) {
        if (!pos || !pos.coords) return null;
        const now = Date.now();
        const last = geoFixes[geoFixes.length - 1];
        if (last && now - last.ts < 300) return last;

        const fix = {
            lat: Number(pos.coords.latitude),
            lon: Number(pos.coords.longitude),
            accuracy: Number(pos.coords.accuracy),
            ts: now,
        };
        if (!Number.isFinite(fix.lat) || !Number.isFinite(fix.lon) || !Number.isFinite(fix.accuracy)) {
            return last || null;
        }
        geoFixes.push(fix);
        if (geoFixes.length > MAX_GEO_FIXES) geoFixes.shift();
        return fix;
    }

    function haversine(lat1, lon1, lat2, lon2) {
        const R = 6371000;
        const rad = (d) => (d * Math.PI) / 180;
        const dLat = rad(lat2 - lat1);
        const dLon = rad(lon2 - lon1);
        const a =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(rad(lat1)) * Math.cos(rad(lat2)) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
        return 2 * R * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function showModalAlert(type, html) {
        if (!modalAlert) return;
        const palette = {
            error: ['rgba(239,68,68,0.12)', 'var(--danger-solid, #b91c1c)'],
            warning: ['rgba(245,158,11,0.12)', 'var(--warning-solid, #b45309)'],
            success: ['rgba(16,185,129,0.12)', 'var(--success-solid, #047857)'],
            info: ['rgba(59,130,246,0.12)', 'var(--primary-solid, #1d4ed8)'],
        };
        const [bg, fg] = palette[type] || palette.info;
        modalAlert.style.display = 'block';
        modalAlert.style.background = bg;
        modalAlert.style.color = fg;
        modalAlert.innerHTML = html;
    }

    function hideModalAlert() {
        if (modalAlert) modalAlert.style.display = 'none';
    }

    function updateModalLocation() {
        if (!modalLokasi) return;
        modalLokasi.textContent = lokasiText;
        modalLokasi.style.color =
            lokasiState === 'outside' || lokasiState === 'denied' ? '#b91c1c' : '#475569';
    }

    function formatTanggal(date) {
        try {
            return new Intl.DateTimeFormat('id-ID', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            }).format(date);
        } catch (err) {
            const hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            const bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            return hari[date.getDay()] + ', ' + date.getDate() + ' ' + bulan[date.getMonth()] + ' ' + date.getFullYear();
        }
    }

    function updateClock() {
        const now = new Date();
        const time =
            String(now.getHours()).padStart(2, '0') +
            ':' +
            String(now.getMinutes()).padStart(2, '0') +
            ':' +
            String(now.getSeconds()).padStart(2, '0');
        const date = formatTanggal(now);
        if (clockEl) clockEl.textContent = time;
        if (dateEl) dateEl.textContent = date;
        if (modalClockEl) modalClockEl.textContent = time;
        if (modalDateEl) modalDateEl.textContent = date;
    }

    function evaluate() {
        const now = new Date();
        const nowMin = now.getHours() * 60 + now.getMinutes();

        let base = {
            state: 'gray',
            action: null,
            code: 'idle',
            label: 'Belum Saatnya Presensi',
            hint: 'Presensi masuk dibuka pukul ' + cfg.jamMasukMulai + '.',
        };

        if (!cfg.aktif) {
            base = { state: 'gray', action: null, code: 'off', label: 'Presensi Nonaktif', hint: 'Presensi sedang dinonaktifkan sekolah.' };
        } else if (cfg.libur) {
            base = { state: 'gray', action: null, code: 'libur', label: 'Hari Libur', hint: cfg.alasanLibur };
        } else if (cfg.sudahPulang) {
            base = {
                state: 'gray',
                action: null,
                code: 'done',
                label: 'Presensi Selesai',
                hint: 'Presensi pulang tercatat pukul ' + cfg.sudahPulang + '.',
            };
        } else if (nowMin >= toMinutes(cfg.jamPulangMulai)) {
            base = {
                state: 'blue',
                action: 'pulang',
                code: 'pulang',
                label: 'Waktunya Presensi Pulang',
                hint: 'Klik lonceng untuk presensi pulang.',
            };
        } else if (cfg.sudahMasuk) {
            base = {
                state: 'gray',
                action: null,
                code: 'waiting',
                label: 'Sudah Presensi Masuk',
                hint: 'Presensi masuk ' + cfg.sudahMasuk + '. Pulang dibuka pukul ' + cfg.jamPulangMulai + '.',
            };
        } else if (nowMin < toMinutes(cfg.jamMasukMulai)) {
            base = {
                state: 'gray',
                action: null,
                code: 'early',
                label: 'Belum Saatnya Presensi',
                hint: 'Presensi masuk dibuka pukul ' + cfg.jamMasukMulai + '.',
            };
        } else {
            const lateStart = toMinutes(cfg.jamMasukSelesai) + cfg.toleransi;
            const late = nowMin - lateStart;
            if (late <= 0) {
                base = { state: 'green', action: 'masuk', code: 'ready', label: 'Siap Presensi Masuk', hint: 'Klik lonceng untuk presensi sekarang.' };
            } else if (late <= cfg.batasTerlambatMenit) {
                base = { state: 'yellow', action: 'masuk', code: 'late', label: 'Terlambat ' + late + ' Menit', hint: 'Klik lonceng untuk presensi masuk.' };
            } else {
                base = { state: 'red', action: 'masuk', code: 'late', label: 'Terlambat ' + late + ' Menit', hint: 'Klik lonceng untuk presensi masuk.' };
            }
        }

        let result = {
            state: base.state,
            action: base.action,
            openable: !!base.action,
            label: base.label,
            hint: base.hint,
        };

        if (base.action) {
            if (!cfg.canSubmit) {
                result = {
                    state: 'gray',
                    action: base.action,
                    openable: false,
                    label: 'Mode Pratinjau',
                    hint: 'Login sebagai peserta didik untuk melakukan presensi.',
                };
            } else if (cfg.requireCamera && permCamera === 'denied') {
                result = {
                    state: 'gray',
                    action: base.action,
                    openable: false,
                    label: 'Izin Kamera Ditolak',
                    hint: 'Aktifkan izin kamera browser/PWA lalu muat ulang halaman.',
                };
            } else if (cfg.requireCamera && permCamera === 'prompt') {
                result = {
                    state: 'gray',
                    action: base.action,
                    openable: true,
                    label: 'Izin Kamera Diperlukan',
                    hint: 'Klik lonceng lalu izinkan akses kamera.',
                };
            } else if (needLocation && (permLocation === 'denied' || lokasiState === 'denied')) {
                result = {
                    state: 'gray',
                    action: base.action,
                    openable: false,
                    label: 'Izin Lokasi Ditolak',
                    hint: 'Aktifkan izin lokasi browser/PWA lalu muat ulang halaman.',
                };
            } else if (needLocation && permLocation === 'prompt' && !position) {
                result = {
                    state: 'gray',
                    action: base.action,
                    openable: true,
                    label: 'Izin Lokasi Diperlukan',
                    hint: 'Klik lonceng lalu izinkan akses lokasi.',
                };
            } else if (needLocation && lokasiState === 'pending') {
                result = {
                    state: 'gray',
                    action: base.action,
                    openable: true,
                    label: 'Mendeteksi Lokasi...',
                    hint: 'Memastikan Anda berada dalam radius sekolah.',
                };
            } else if (needLocation && lokasiState === 'outside') {
                const jarak = lokasiDistance !== null ? Math.round(lokasiDistance) + ' m' : '-';
                result = {
                    state: 'gray',
                    action: base.action,
                    openable: false,
                    label: 'Di Luar Jangkauan Sekolah',
                    hint: 'Jarak ' + jarak + ' dari sekolah (maksimal ' + cfg.radius + ' m).',
                };
            }
        }

        uiState = result;
        root.dataset.state = result.state;
        if (stateEl) stateEl.textContent = result.label;
        if (hintEl) hintEl.textContent = result.hint;
        if (btn) btn.setAttribute('aria-label', result.label + '. ' + result.hint);
        updateModalLocation();
    }

    function queryPermission(name, onChange) {
        return new Promise((resolve) => {
            if (!navigator.permissions || !navigator.permissions.query) {
                resolve('granted');
                return;
            }
            navigator.permissions
                .query({ name })
                .then((status) => {
                    status.onchange = () => onChange(status.state);
                    resolve(status.state);
                })
                .catch(() => resolve('granted'));
        });
    }

    function onPosition(pos) {
        position = pos;
        recordGeoFix(pos);
        const lat = pos.coords.latitude;
        const lon = pos.coords.longitude;
        const akurasi = Math.round(pos.coords.accuracy || 0);
        let info = `GPS: ${lat.toFixed(6)}, ${lon.toFixed(6)} (±${akurasi} m)`;
        if (!isNaN(cfg.lat) && !isNaN(cfg.lon) && cfg.radius > 0) {
            const jarak = haversine(lat, lon, cfg.lat, cfg.lon);
            lokasiDistance = jarak;
            lokasiState = jarak <= cfg.radius ? 'ok' : 'outside';
            info += ` · Jarak ke sekolah ${Math.round(jarak)} m`;
        } else {
            lokasiState = 'ok';
        }
        lokasiText = info;
        render();
    }

    function onGeoError(err) {
        position = null;
        lokasiState = 'denied';
        const pesan = err && err.message ? err.message : 'izin ditolak';
        lokasiText = needLocation
            ? `Lokasi tidak dapat diakses (${pesan}). Aktifkan GPS & izin lokasi.`
            : 'Lokasi tidak tersedia (tidak wajib).';
        if (!needLocation) lokasiState = 'ok';
        render();
    }

    function startLocationWatch() {
        if (!needLocation || geoWatchId !== null || geoWatchPending) return;
        if (!navigator.geolocation) {
            lokasiState = 'denied';
            lokasiText = 'Browser tidak mendukung geolokasi.';
            render();
            return;
        }
        geoWatchPending = true;
        geoWatchId = navigator.geolocation.watchPosition(
            (pos) => {
                geoWatchPending = false;
                onPosition(pos);
            },
            (err) => {
                geoWatchPending = false;
                onGeoError(err);
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
        );
    }

    function startModalGeoSampling() {
        stopModalGeoSampling();
        geoFixes = [];
        if (!needLocation || !navigator.geolocation) return;

        const session = ++geoSession;
        const grab = () => {
            if (geoSampling || session !== geoSession) return;
            geoSampling = true;
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    geoSampling = false;
                    if (session === geoSession) onPosition(pos);
                },
                () => {
                    geoSampling = false;
                },
                { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
            );
        };
        grab();
        geoSampleTimer = setInterval(grab, 900);
    }

    function stopModalGeoSampling() {
        geoSession++;
        if (geoSampleTimer) {
            clearInterval(geoSampleTimer);
            geoSampleTimer = null;
        }
        geoSampling = false;
    }

    function stopCamera() {
        if (stream) {
            stream.getTracks().forEach((t) => t.stop());
            stream = null;
        }
        if (video) video.srcObject = null;
    }

    async function mulaiKamera() {
        hideModalAlert();
        snapshotBase64 = '';
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showModalAlert('warning', '<i class="fas fa-camera me-1"></i> Browser tidak mendukung kamera. Gunakan browser terbaru melalui HTTPS.');
            return;
        }
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } },
                audio: false,
            });
        } catch (err) {
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
            } catch (err2) {
                if (err2 && err2.name === 'NotAllowedError') {
                    permCamera = 'denied';
                    render();
                }
                placeholder.style.display = 'flex';
                btnAmbil.style.display = 'none';
                showModalAlert('warning', '<i class="fas fa-camera me-1"></i> Kamera tidak dapat diakses. Izinkan akses kamera pada browser lalu coba lagi.');
                return;
            }
        }
        if (!stream) return;
        permCamera = 'granted';
        render();
        video.srcObject = stream;
        video.style.display = 'block';
        preview.style.display = 'none';
        placeholder.style.display = 'none';
        btnAmbil.style.display = 'inline-flex';
        btnAmbil.disabled = false;
    }

    function openModal(action) {
        modalAction = action === 'pulang' ? 'pulang' : 'masuk';
        modalTitle.textContent = modalAction === 'pulang' ? 'Presensi Pulang' : 'Presensi Masuk';
        modal.hidden = false;
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        hideModalAlert();
        preview.style.display = 'none';
        video.style.display = 'none';
        placeholder.style.display = 'flex';
        btnAmbil.style.display = 'none';
        btnAmbil.disabled = false;
        btnAmbil.innerHTML = '<i class="fas fa-camera" aria-hidden="true"></i>';
        updateModalLocation();
        if (needLocation) {
            startLocationWatch();
            startModalGeoSampling();
        }
        mulaiKamera();
    }

    function closeModal() {
        if (!modal) return;
        stopCamera();
        stopModalGeoSampling();
        geoFixes = [];
        modal.classList.remove('is-open');
        modal.hidden = true;
        document.body.style.overflow = '';
        snapshotBase64 = '';
    }

    async function submitPresensi() {
        if (busy) return;
        hideModalAlert();

        let activeLat = position ? position.coords.latitude : null;
        let activeLon = position ? position.coords.longitude : null;
        let activeAccuracy = position && Number.isFinite(Number(position.coords.accuracy))
            ? Number(position.coords.accuracy)
            : null;

        if (needLocation) {
            if (lokasiState === 'denied' || permLocation === 'denied') {
                showModalAlert('warning', '<i class="fas fa-location-crosshairs me-1"></i> Lokasi GPS belum tersedia atau izin lokasi ditolak.');
                return;
            }
            if (!position) {
                showModalAlert('warning', '<i class="fas fa-location-crosshairs me-1"></i> Menunggu lokasi GPS. Coba lagi sebentar.');
                return;
            }

            // Server mewajibkan minimal 3 sampel lokasi segar (rentang >= 1,5 detik).
            const deadline = Date.now() + 6000;
            while (Date.now() < deadline) {
                const lastFix = geoFixes[geoFixes.length - 1];
                if (
                    geoFixes.length >= 3 &&
                    lastFix &&
                    lastFix.ts - geoFixes[0].ts >= 1500 &&
                    Date.now() - lastFix.ts <= 5000
                ) {
                    break;
                }
                await new Promise((resolve) => setTimeout(resolve, 250));
            }

            const latest = geoFixes[geoFixes.length - 1];
            if (
                geoFixes.length < 3 ||
                !latest ||
                latest.ts - geoFixes[0].ts < 1500 ||
                Date.now() - latest.ts > 5000
            ) {
                showModalAlert('warning', '<i class="fas fa-location-crosshairs me-1"></i> Lokasi GPS belum stabil. Tunggu deteksi GPS lalu coba lagi.');
                return;
            }
            if (!Number.isFinite(latest.accuracy) || latest.accuracy < 0.5 || latest.accuracy > geoMaxAccuracy()) {
                const akurasi = Number.isFinite(latest.accuracy) ? Math.round(latest.accuracy) : 0;
                showModalAlert('warning', '<i class="fas fa-location-crosshairs me-1"></i> Akurasi GPS rendah (±' + akurasi + ' m). Pindah ke area terbuka lalu coba lagi.');
                return;
            }
            if (!isNaN(cfg.lat) && !isNaN(cfg.lon) && cfg.radius > 0) {
                const jarak = haversine(latest.lat, latest.lon, cfg.lat, cfg.lon);
                if (jarak > cfg.radius) {
                    showModalAlert('warning', '<i class="fas fa-location-crosshairs me-1"></i> Anda berada di luar radius sekolah (' + cfg.radius + ' m).');
                    return;
                }
            }

            activeLat = latest.lat;
            activeLon = latest.lon;
            activeAccuracy = latest.accuracy;
        }
        if (cfg.requireCamera && !snapshotBase64) {
            showModalAlert('warning', '<i class="fas fa-camera me-1"></i> Ambil foto selfie terlebih dahulu.');
            return;
        }

        busy = true;
        btnAmbil.disabled = true;
        btnAmbil.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i>';

        try {
            const res = await fetch(cfg.storeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    latitude: activeLat,
                    longitude: activeLon,
                    accuracy: activeAccuracy,
                    snapshot: snapshotBase64,
                    mode: modalAction,
                    geo_samples: needLocation
                        ? geoFixes.slice(-MAX_GEO_FIXES).map((f) => ({
                              lat: f.lat,
                              lon: f.lon,
                              accuracy: f.accuracy,
                              ts: f.ts,
                          }))
                        : [],
                }),
            });
            const data = await res.json().catch(() => ({}));

            if (res.ok && (data.status === 'success' || data.is_duplicate)) {
                stopCamera();
                stopModalGeoSampling();
                // Tampilkan notifikasi global (toast atas) sekali saja setelah reload.
                try {
                    sessionStorage.setItem('saePresensiToast', JSON.stringify({
                        message: data.message || data.title || 'Kehadiran berhasil dicatat.',
                        type: data.is_duplicate ? 'info' : 'success',
                    }));
                } catch (e) {}
                window.location.reload();
                return;
            }

            let msg = data.message || 'Presensi gagal diproses.';
            if (data.errors) {
                const first = Object.values(data.errors)[0];
                if (Array.isArray(first) && first.length) msg = first[0];
            }
            const safeMsg = String(msg).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            showModalAlert('error', '<i class="fas fa-circle-exclamation me-1"></i> ' + safeMsg);
        } catch (err) {
            showModalAlert('error', '<i class="fas fa-circle-exclamation me-1"></i> Gagal terhubung ke server. Periksa koneksi internet Anda.');
        } finally {
            busy = false;
            btnAmbil.disabled = false;
            btnAmbil.innerHTML = '<i class="fas fa-camera" aria-hidden="true"></i>';
        }
    }

    btnAmbil.addEventListener('click', async function () {
        if (busy) return;
        if (!snapshotBase64) {
            if (!stream || video.readyState < 2) {
                mulaiKamera();
                return;
            }
            const w = video.videoWidth || 960;
            const h = video.videoHeight || 720;
            const box = video.parentElement ? video.parentElement.getBoundingClientRect() : null;
            const frameAspect = box && box.width > 0 && box.height > 0 ? box.width / box.height : w / h;

            // Potong sumber persis seperti object-fit: cover pada frame kamera
            // agar hasil jepretan sama dengan yang terlihat di layar.
            let sx = 0;
            let sy = 0;
            let sw = w;
            let sh = h;
            if (w / h > frameAspect) {
                sw = h * frameAspect;
                sx = (w - sw) / 2;
            } else {
                sh = w / frameAspect;
                sy = (h - sh) / 2;
            }

            const canvas = document.createElement('canvas');
            const maxW = 960;
            const scale = Math.min(1, maxW / sw);
            canvas.width = Math.max(1, Math.round(sw * scale));
            canvas.height = Math.max(1, Math.round(sh * scale));
            // Samakan hasil simpan dengan preview live (kanan tampil kanan):
            // flip horizontal pada canvas agar gambar tersimpan tidak terbalik.
            const ctx = canvas.getContext('2d');
            ctx.setTransform(-1, 0, 0, 1, canvas.width, 0);
            ctx.drawImage(video, sx, sy, sw, sh, 0, 0, canvas.width, canvas.height);
            snapshotBase64 = canvas.toDataURL('image/jpeg', 0.82);
            preview.src = snapshotBase64;
            preview.style.display = 'block';
            video.style.display = 'none';
            placeholder.style.display = 'none';
            stopCamera();
        }
        await submitPresensi();
    });

    function render() {
        evaluate();
    }

    btn.addEventListener('click', function () {
        if (uiState.openable && uiState.action) {
            openModal(uiState.action);
            return;
        }
        if (window.Swal) {
            Swal.fire({ icon: 'info', title: uiState.label, text: uiState.hint });
        }
    });

    modalClose.addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal();
    });
    window.addEventListener('beforeunload', stopCamera);
    window.addEventListener('beforeunload', stopModalGeoSampling);

    // Inisialisasi izin (kamera & lokasi) lalu pantau status secara berkala.
    queryPermission('camera', (s) => {
        permCamera = s;
        render();
    }).then((s) => {
        permCamera = s;
        render();
    });
    queryPermission('geolocation', (s) => {
        permLocation = s;
        if (s === 'granted' && needLocation) startLocationWatch();
        render();
    }).then((s) => {
        permLocation = s;
        if (s === 'granted' && needLocation) startLocationWatch();
        render();
    });

    updateClock();
    setInterval(updateClock, 1000);
    render();
    setInterval(render, 15000);
});
