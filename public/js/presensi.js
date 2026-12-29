/**
 * SAE - Sistem Presensi Peserta Didik
 * Logic for Main Dashboard & RFID Management
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Tab Switching Logic & State Retention (Desktop & Mobile Dropdown)
    const tabButtons = document.querySelectorAll('.presensi-tab-btn');
    const tabDropdownItems = document.querySelectorAll('.presensi-dropdown-tab');
    const tabContents = document.querySelectorAll('.presensi-tab-pane');
    const dropdownLabel = document.getElementById('presensiTabDropdownLabel');
    const dropdownTrigger = document.getElementById('presensiTabDropdownTrigger');

    const tabMeta = {
        'log': { icon: 'fa-list-check', label: 'Log Presensi Hari Ini' },
        'rekap': { icon: 'fa-chart-column', label: 'Rekapitulasi & Laporan' },
        'rfid': { icon: 'fa-id-card', label: 'Manajemen Kartu RFID' },
        'izin': { icon: 'fa-envelope-open-text', label: 'Pengajuan E-Izin' },
        'pengaturan': { icon: 'fa-sliders', label: 'Pengaturan Jam & Jadwal' }
    };

    function switchTab(targetTab) {
        // Desktop tabs update
        tabButtons.forEach(b => {
            b.classList.remove('active', 'btn-primary');
            b.classList.add('btn-outline');
        });
        const activeBtn = document.querySelector(`.presensi-tab-btn[data-tab="${targetTab}"]`);
        if (activeBtn) {
            activeBtn.classList.add('active', 'btn-primary');
            activeBtn.classList.remove('btn-outline');
        }

        // Mobile dropdown items update
        tabDropdownItems.forEach(item => item.classList.remove('active'));
        const activeDropdownItem = document.querySelector(`.presensi-dropdown-tab[data-tab="${targetTab}"]`);
        if (activeDropdownItem) activeDropdownItem.classList.add('active');

        // Update mobile trigger label
        if (dropdownLabel && tabMeta[targetTab]) {
            const meta = tabMeta[targetTab];
            dropdownLabel.innerHTML = `<i class="fas ${meta.icon} text-primary me-2"></i><span>${meta.label}</span>`;
        }

        // Close dropdown
        const customDropdown = document.querySelector('.dash-custom-dropdown.open');
        if (customDropdown) {
            customDropdown.classList.remove('open');
            if (dropdownTrigger) dropdownTrigger.setAttribute('aria-expanded', 'false');
        }

        // Show target pane
        tabContents.forEach(pane => pane.style.display = 'none');
        const activePane = document.getElementById('tab-' + targetTab);
        if (activePane) activePane.style.display = 'block';

        // Update URL query param 'tab' and hash without full reload
        const url = new URL(window.location.href);
        url.searchParams.set('tab', targetTab);
        history.replaceState(null, null, url.toString());
    }

    tabButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const targetTab = this.getAttribute('data-tab');
            switchTab(targetTab);
        });
    });

    tabDropdownItems.forEach(item => {
        item.addEventListener('click', function (e) {
            e.preventDefault();
            const targetTab = this.getAttribute('data-tab');
            switchTab(targetTab);
        });
    });

    // Cek URL param 'tab' atau URL hash saat initial load
    const urlParams = new URLSearchParams(window.location.search);
    const tabFromParam = urlParams.get('tab');
    const tabFromHash = window.location.hash ? window.location.hash.substring(1) : null;
    const initialTab = tabFromParam || tabFromHash;
    if (initialTab && document.getElementById('tab-' + initialTab)) {
        switchTab(initialTab);
    }


    // --- AJAX Live Search & Filter for RFID Management (Table-only Refresh) ---
    const rfidTableContainer = document.getElementById('rfidTableContainer');
    const rfidSearchInput = document.getElementById('rfidSearchInput');
    const clearRfidSearch = document.getElementById('clearRfidSearch');
    const formFilterRfid = document.getElementById('formFilterRfid');
    const perPageRfidSelect = document.getElementById('perPageRfidSelect');
    const rfidStatusSelect = document.getElementById('rfidStatusSelect');
    const rfidRombelSelect = document.getElementById('rfidRombelSelect');
    let rfidSearchTimer = null;
    let rfidAbortController = null;

    function buildRfidUrl(customPage = null) {
        const url = new URL(formFilterRfid && formFilterRfid.action ? formFilterRfid.action : window.location.href);
        url.searchParams.set('tab', 'rfid');

        const kategori = formFilterRfid?.querySelector('[name="rfid_kategori"]')?.value || 'siswa';
        url.searchParams.set('rfid_kategori', kategori);

        const tanggal = formFilterRfid?.querySelector('[name="tanggal"]')?.value;
        if (tanggal) url.searchParams.set('tanggal', tanggal);

        const perPage = perPageRfidSelect ? perPageRfidSelect.value : (formFilterRfid?.querySelector('[name="perPageRfid"]')?.value || '15');
        url.searchParams.set('perPageRfid', perPage);

        const search = rfidSearchInput ? rfidSearchInput.value.trim() : '';
        if (search) {
            url.searchParams.set('rfid_search', search);
        } else {
            url.searchParams.delete('rfid_search');
        }

        const status = rfidStatusSelect ? rfidStatusSelect.value : (formFilterRfid?.querySelector('[name="rfid_status"]')?.value || '');
        if (status) {
            url.searchParams.set('rfid_status', status);
        } else {
            url.searchParams.delete('rfid_status');
        }

        const rombel = rfidRombelSelect ? rfidRombelSelect.value : (formFilterRfid?.querySelector('[name="rfid_rombel"]')?.value || '');
        if (rombel) {
            url.searchParams.set('rfid_rombel', rombel);
        } else {
            url.searchParams.delete('rfid_rombel');
        }

        if (customPage) {
            url.searchParams.set('rfid_page', customPage);
        } else {
            url.searchParams.delete('rfid_page');
        }

        return url.toString();
    }

    async function fetchRfidTable(targetUrl) {
        const container = document.getElementById('rfidTableContainer');
        if (!container) return;

        if (rfidAbortController) {
            rfidAbortController.abort();
        }
        rfidAbortController = new AbortController();

        container.classList.add('is-loading');

        try {
            const res = await fetch(targetUrl, {
                signal: rfidAbortController.signal,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html, application/xhtml+xml'
                }
            });

            if (!res.ok) throw new Error(`HTTP error ${res.status}`);

            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');

            const newTable = doc.getElementById('rfidTableContainer');
            if (newTable && container) {
                container.innerHTML = newTable.innerHTML;
            }

            // Sync Reset Button
            const newReset = doc.getElementById('rfidFilterResetWrap');
            const curReset = document.getElementById('rfidFilterResetWrap');
            if (newReset && curReset) {
                curReset.innerHTML = newReset.innerHTML;
            }

            // Update URL without page reload
            window.history.replaceState(null, '', targetUrl);
        } catch (err) {
            if (err.name !== 'AbortError') {
                console.error('RFID table fetch error:', err);
            }
        } finally {
            container.classList.remove('is-loading');
        }
    }

    function triggerRfidSearch() {
        const url = buildRfidUrl(1);
        fetchRfidTable(url);
    }

    if (formFilterRfid) {
        formFilterRfid.addEventListener('submit', function (e) {
            e.preventDefault();
            clearTimeout(rfidSearchTimer);
            triggerRfidSearch();
        });
    }

    if (perPageRfidSelect) {
        perPageRfidSelect.addEventListener('change', function () {
            const hiddenPerPage = document.getElementById('inputHiddenPerPageRfid');
            if (hiddenPerPage) hiddenPerPage.value = this.value;
            triggerRfidSearch();
        });
    }

    if (rfidStatusSelect) {
        rfidStatusSelect.addEventListener('change', function () {
            triggerRfidSearch();
        });
    }

    if (rfidRombelSelect) {
        rfidRombelSelect.addEventListener('change', function () {
            triggerRfidSearch();
        });
    }

    if (rfidSearchInput) {
        rfidSearchInput.addEventListener('input', function () {
            if (clearRfidSearch) {
                clearRfidSearch.classList.toggle('visible', this.value.trim().length > 0);
            }
            clearTimeout(rfidSearchTimer);
            rfidSearchTimer = setTimeout(() => {
                triggerRfidSearch();
            }, 350);
        });

        rfidSearchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(rfidSearchTimer);
                triggerRfidSearch();
            }
        });
    }

    if (clearRfidSearch && rfidSearchInput) {
        clearRfidSearch.addEventListener('click', function () {
            rfidSearchInput.value = '';
            clearRfidSearch.classList.remove('visible');
            triggerRfidSearch();
        });
    }

    // Intercept pagination clicks & reset button on RFID tab
    document.addEventListener('click', function (e) {
        const pageLink = e.target.closest('#rfidTableContainer .custom-pagination a.page-btn');
        if (pageLink && pageLink.href) {
            e.preventDefault();
            fetchRfidTable(pageLink.href);
            return;
        }

        const resetBtn = e.target.closest('#rfidFilterResetWrap a.btn-reset-rfid');
        if (resetBtn) {
            e.preventDefault();
            if (rfidSearchInput) rfidSearchInput.value = '';
            if (clearRfidSearch) clearRfidSearch.classList.remove('visible');
            if (rfidStatusSelect) rfidStatusSelect.value = '';
            if (rfidRombelSelect) rfidRombelSelect.value = '';
            triggerRfidSearch();
        }
    });

    const modalRfid = document.getElementById('modalAssignRfid');
    const formRfid = document.getElementById('formAssignRfid');
    const inputPdId = document.getElementById('rfidPdId');
    const inputTargetType = document.getElementById('rfidTargetType');
    const labelTarget = document.getElementById('rfidLabelTarget');
    const inputPdNama = document.getElementById('rfidPdNama');
    const inputPdNisn = document.getElementById('rfidPdNisn');
    const inputRfidUid = document.getElementById('rfidUidInput');
    const btnCloseRfidModal = document.getElementById('btnCloseRfidModal');
    const btnCancelRfidModal = document.getElementById('btnCancelRfidModal');

    // Event delegation untuk tombol pendaftaran RFID (mendukung refresh tabel live AJAX)
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-assign-rfid');
        if (!btn) return;

        const targetId = btn.getAttribute('data-id');
        const targetType = btn.getAttribute('data-type') || 'siswa';
        const nama = btn.getAttribute('data-nama');
        const nisn = btn.getAttribute('data-nisn');
        const currentRfid = btn.getAttribute('data-rfid') || '';

        if (inputPdId) inputPdId.value = targetId;
        if (inputTargetType) inputTargetType.value = targetType;
        if (labelTarget) {
            labelTarget.textContent = (targetType === 'gtk' ? 'Guru / Tenaga Kependidikan:' : 'Peserta Didik:');
        }
        if (inputPdNama) inputPdNama.textContent = nama;
        if (inputPdNisn) {
            inputPdNisn.textContent = (targetType === 'gtk' ? 'NIP/NUPTK: ' : 'NISN/NIPD: ') + nisn;
        }
        if (inputRfidUid) inputRfidUid.value = currentRfid;

        if (modalRfid) {
            modalRfid.style.display = 'flex';
            setTimeout(() => inputRfidUid.focus(), 150);
        }
    });

    function closeRfidModal() {
        if (modalRfid) modalRfid.style.display = 'none';
    }

    if (btnCloseRfidModal) btnCloseRfidModal.addEventListener('click', closeRfidModal);
    if (btnCancelRfidModal) btnCancelRfidModal.addEventListener('click', closeRfidModal);

    if (formRfid) {
        formRfid.addEventListener('submit', async function (e) {
            e.preventDefault();

            const targetId = inputPdId.value;
            const targetType = (inputTargetType ? inputTargetType.value : 'siswa') || 'siswa';
            const rfidUid = inputRfidUid.value.trim().toUpperCase();

            if (!rfidUid) {
                window.SAE.alert("Silakan tap kartu pada reader atau ketikkan UID kartu RFID.", "UID Kartu Kosong", 'warning');
                return;
            }

            try {
                Swal.fire({
                    title: 'Menyimpan...',
                    text: targetType === 'gtk' ? 'Mendaftarkan kartu RFID ke akun Guru / Tendik...' : 'Mendaftarkan kartu RFID ke peserta didik...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                const payload = {
                    rfid_uid: rfidUid
                };
                if (targetType === 'gtk') {
                    payload.pengguna_id = targetId;
                } else {
                    payload.peserta_didik_id = targetId;
                }

                const response = await fetch('/dashboard/presensi/rfid/assign', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                const res = await response.json();

                if (response.ok && res.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        closeRfidModal();
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Menyimpan',
                        text: res.message || 'Terjadi kesalahan sistem.'
                    });
                }
            } catch (err) {
                window.SAE.alert("Tidak dapat terhubung ke server.", "Kesalahan Jaringan", 'error');
            }
        });
    }

    // 3. Form Simpan Pengaturan Presensi
    const formPengaturan = document.getElementById('formPengaturanPresensi');
    if (formPengaturan) {
        // Toggle Pilih Semua / Hapus Semua Jurusan
        const btnSelectAllJurusan = document.getElementById('btnSelectAllJurusan');
        const btnDeselectAllJurusan = document.getElementById('btnDeselectAllJurusan');
        if (btnSelectAllJurusan) {
            btnSelectAllJurusan.addEventListener('click', () => {
                document.querySelectorAll('.chk-jurusan').forEach(chk => chk.checked = true);
            });
        }
        if (btnDeselectAllJurusan) {
            btnDeselectAllJurusan.addEventListener('click', () => {
                document.querySelectorAll('.chk-jurusan').forEach(chk => chk.checked = false);
            });
        }

        // Interaksi Pengaturan Radius & Koordinat GPS
        document.querySelectorAll('.btn-radius-chip').forEach(chip => {
            chip.addEventListener('click', function () {
                const r = this.getAttribute('data-radius');
                const inputR = document.getElementById('inputRadiusMeter');
                const labelR = document.getElementById('labelRadiusDisplay');
                if (inputR) inputR.value = r;
                if (labelR) labelR.textContent = `${r} Meter`;
            });
        });

        const inputRadius = document.getElementById('inputRadiusMeter');
        if (inputRadius) {
            inputRadius.addEventListener('input', function () {
                const labelR = document.getElementById('labelRadiusDisplay');
                if (labelR) labelR.textContent = `${this.value || 0} Meter`;
            });
        }

        function updateGoogleMapsLink() {
            const lat = document.getElementById('inputLatitude')?.value;
            const lon = document.getElementById('inputLongitude')?.value;
            const btnMaps = document.getElementById('btnOpenGoogleMaps');
            if (btnMaps && lat && lon) {
                btnMaps.href = `https://www.google.com/maps?q=${encodeURIComponent(lat)},${encodeURIComponent(lon)}`;
            }
        }
        document.getElementById('inputLatitude')?.addEventListener('input', updateGoogleMapsLink);
        document.getElementById('inputLongitude')?.addEventListener('input', updateGoogleMapsLink);

        // Gunakan Titik Dapodik Sekolah
        const btnResetDapodik = document.getElementById('btnResetToDapodikLocation');
        if (btnResetDapodik) {
            btnResetDapodik.addEventListener('click', function () {
                const labelDapodik = document.getElementById('labelDapodikCoord');
                const lat = labelDapodik?.getAttribute('data-lat');
                const lon = labelDapodik?.getAttribute('data-lon');
                if (lat && lon) {
                    const inLat = document.getElementById('inputLatitude');
                    const inLon = document.getElementById('inputLongitude');
                    if (inLat) inLat.value = lat;
                    if (inLon) inLon.value = lon;
                    updateGoogleMapsLink();
                    window.SAE.alert(`Lintang: ${lat}, Bujur: ${lon}`, "Titik Dapodik Diterapkan", 'info');
                } else {
                    Swal.fire('Informasi', 'Data koordinat sekolah di Dapodik belum terisi.', 'warning');
                }
            });
        }

        // Deteksi Lokasi GPS Saya
        const btnDetectGPS = document.getElementById('btnDetectMyLocation');
        if (btnDetectGPS) {
            btnDetectGPS.addEventListener('click', function () {
                if (!navigator.geolocation) {
                    Swal.fire('Tidak Didukung', 'Browser Anda tidak mendukung deteksi geolokasi GPS.', 'error');
                    return;
                }

                Swal.fire({
                    title: 'Mendeteksi Lokasi GPS...',
                    text: 'Harap izinkan akses lokasi pada browser Anda.',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        const lat = pos.coords.latitude.toFixed(8);
                        const lon = pos.coords.longitude.toFixed(8);
                        const inLat = document.getElementById('inputLatitude');
                        const inLon = document.getElementById('inputLongitude');
                        if (inLat) inLat.value = lat;
                        if (inLon) inLon.value = lon;
                        updateGoogleMapsLink();
                        window.SAE.alert(`GPS: ${lat}, ${lon} (Akurasi: ±${Math.round(pos.coords.accuracy)}m)`, "Lokasi Terdeteksi!", 'success');
                    },
                    (err) => {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Mendeteksi GPS',
                            text: err.message || 'Izin lokasi ditolak atau sinyal GPS tidak tersedia.'
                        });
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            });
        }

        // Interaksi Pengaturan Kode Akses Kiosk Publik
        const btnToggleShowCode = document.getElementById('btnToggleShowKodeAkses');
        const inputKodeAkses = document.getElementById('inputKodeAksesKiosk');
        const btnSaveCode = document.getElementById('btnSaveKodeAkses');
        const btnCopyCode = document.getElementById('btnCopyKodeAkses');
        const btnGenerateCode = document.getElementById('btnGenerateRandomCode');

        function copyKodeAksesToClipboard(code, silent = false) {
            if (!code) return;
            const successNotice = () => {
                if (!silent) {
                    window.SAE.alert("Kode \"${code}\" berhasil disalin ke clipboard.", "Kode Akses Disalin!", 'success');
                }
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(code).then(successNotice).catch(() => fallbackClipboard(code, successNotice));
            } else {
                fallbackClipboard(code, successNotice);
            }
        }

        function fallbackClipboard(text, callback) {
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
                if (callback) callback();
            } catch (err) {
                console.error('Fallback clipboard copy failed:', err);
            }
            document.body.removeChild(textArea);
        }

        async function saveKodeAksesAjax(code) {
            const cleanCode = (code || '').trim().toUpperCase().replace(/\s/g, '');
            if (!cleanCode || cleanCode.length < 3) {
                window.SAE.alert("Kode akses minimal terdiri dari 3 karakter.", "Kode Terlalu Pendek", 'warning');
                return;
            }

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            try {
                if (btnSaveCode) {
                    btnSaveCode.disabled = true;
                    btnSaveCode.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
                }
                if (btnGenerateCode) {
                    btnGenerateCode.disabled = true;
                    btnGenerateCode.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Acak...';
                }

                const resp = await fetch('/dashboard/presensi/pengaturan/kode-akses', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ kode_akses: cleanCode })
                });

                const data = await resp.json();

                if (!resp.ok || data.status !== 'success') {
                    throw new Error(data.message || 'Gagal menyimpan kode akses.');
                }

                // Update DOM state
                if (inputKodeAkses) {
                    inputKodeAkses.value = data.kode_akses;
                }

                // Tampilkan badge "Tersimpan Otomatis" di samping label
                const savedBadge = document.getElementById('kodeAksesSavedBadge');
                if (savedBadge) {
                    savedBadge.style.display = 'inline-flex';
                    savedBadge.innerHTML = '<i class="fas fa-circle-check me-1"></i> Tersimpan: ' + data.kode_akses;
                    setTimeout(() => {
                        savedBadge.style.display = 'none';
                    }, 4000);
                }

                // Salin otomatis ke clipboard tanpa double alert (silent = true)
                copyKodeAksesToClipboard(data.kode_akses, true);

                // Notifikasi sukses
                window.SAE.alert("Kode terminal berhasil diperbarui menjadi <b style=\"font-family: monospace; font-size: 1.25rem; color: #38bdf8; letter-spacing: 2px;\">${data.kode_akses}</b> dan telah tersimpan otomatis ke database.", "Kode Akses Otomatis Tersimpan!", 'success');
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Menyimpan Kode',
                    text: err.message || 'Terjadi kesalahan sistem saat memperbarui kode akses.'
                });
            } finally {
                if (btnSaveCode) {
                    btnSaveCode.disabled = false;
                    btnSaveCode.innerHTML = '<i class="fas fa-save"></i> Simpan';
                }
                if (btnGenerateCode) {
                    btnGenerateCode.disabled = false;
                    btnGenerateCode.innerHTML = '<i class="fas fa-dice"></i> Acak &amp; Simpan';
                }
            }
        }

        if (inputKodeAkses) {
            inputKodeAkses.addEventListener('input', function () {
                this.value = this.value.toUpperCase().replace(/\s/g, '');
            });
            inputKodeAkses.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    saveKodeAksesAjax(this.value);
                }
            });
        }

        if (btnSaveCode && inputKodeAkses) {
            btnSaveCode.addEventListener('click', function () {
                saveKodeAksesAjax(inputKodeAkses.value);
            });
        }

        if (btnToggleShowCode && inputKodeAkses) {
            btnToggleShowCode.addEventListener('click', function () {
                const isPass = inputKodeAkses.type === 'password';
                inputKodeAkses.type = isPass ? 'text' : 'password';
                this.innerHTML = isPass ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
            });
        }

        if (btnCopyCode && inputKodeAkses) {
            btnCopyCode.addEventListener('click', function () {
                const val = inputKodeAkses.value.trim().toUpperCase().replace(/\s/g, '');
                if (!val) {
                    window.SAE.alert("Silakan ketik atau acak kode akses terlebih dahulu.", "Kode Kosong", 'warning');
                    return;
                }
                copyKodeAksesToClipboard(val, false);
            });
        }

        if (btnGenerateCode && inputKodeAkses) {
            btnGenerateCode.addEventListener('click', function () {
                const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                let res = '';
                for (let i = 0; i < 6; i++) {
                    res += chars.charAt(Math.floor(Math.random() * chars.length));
                }
                inputKodeAkses.value = res;
                inputKodeAkses.type = 'text';
                if (btnToggleShowCode) btnToggleShowCode.innerHTML = '<i class="fas fa-eye-slash"></i>';

                // Otomatis tersimpan ke database & disalin ke clipboard dengan 1 alert tunggal
                saveKodeAksesAjax(res);
            });
        }

        const btnCopyKiosk = document.getElementById('btnCopyKioskUrl');
        if (btnCopyKiosk) {
            btnCopyKiosk.addEventListener('click', function () {
                const url = this.getAttribute('data-url');
                if (url) {
                    const notify = () => {
                        window.SAE.alert("URL terminal scanner berhasil disalin ke clipboard.", "Tautan Kiosk Disalin!", 'success');
                    };
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(url).then(notify).catch(() => fallbackClipboard(url, notify));
                    } else {
                        fallbackClipboard(url, notify);
                    }
                }
            });
        }

        formPengaturan.addEventListener('submit', async function (e) {
            e.preventDefault();

            const formData = new FormData(this);
            const dataObj = {};
            const hariAktif = [];
            const jurusanAktif = [];

            formData.forEach((val, key) => {
                if (key === 'hari_aktif[]') {
                    hariAktif.push(val);
                } else if (key === 'jurusan_aktif[]') {
                    jurusanAktif.push(val);
                } else {
                    dataObj[key] = val;
                }
            });
            dataObj['hari_aktif'] = hariAktif;
            dataObj['jurusan_aktif'] = jurusanAktif;
            dataObj['kode_akses'] = (inputKodeAkses ? inputKodeAkses.value : '').trim().toUpperCase().replace(/\s/g, '');
            dataObj['require_camera'] = document.getElementById('settingRequireCamera')?.checked ? 1 : 0;
            dataObj['allow_rfid'] = document.getElementById('settingAllowRfid')?.checked ? 1 : 0;
            dataObj['allow_qr'] = document.getElementById('settingAllowQr')?.checked ? 1 : 0;
            dataObj['allow_mandiri'] = document.getElementById('settingAllowMandiri')?.checked ? 1 : 0;
            dataObj['require_location'] = document.getElementById('settingRequireLocation')?.checked ? 1 : 0;
            dataObj['radius_meter'] = parseInt(document.getElementById('inputRadiusMeter')?.value || '100', 10);
            dataObj['latitude'] = document.getElementById('inputLatitude')?.value || null;
            dataObj['longitude'] = document.getElementById('inputLongitude')?.value || null;

            try {
                Swal.fire({
                    title: 'Menyimpan Pengaturan...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                const response = await fetch('/dashboard/presensi/pengaturan', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(dataObj)
                });

                const res = await response.json();

                if (response.ok && res.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Tersimpan!',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: res.message || 'Gagal menyimpan pengaturan.'
                    });
                }
            } catch (err) {
                window.SAE.alert("Tidak dapat menghubungi server.", "Error", 'error');
            }
        });
    }

    // 4. Modal Verifikasi Pengajuan Izin (Event Delegation agar tahan banting AJAX / Pindah Halaman)
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-verif-izin');
        if (!btn) return;
        e.preventDefault();

        const izinId = btn.getAttribute('data-id');
        const nama = btn.getAttribute('data-nama');
        const jenis = btn.getAttribute('data-jenis');
        const rentang = btn.getAttribute('data-rentang');
        const alasan = btn.getAttribute('data-alasan');

        Swal.fire({
            title: `Verifikasi ${jenis}`,
            html: `
                <div style="text-align: left; font-size: 0.9rem;">
                    <p><strong>Nama Peserta Didik:</strong> ${nama}</p>
                    <p><strong>Rentang Tanggal:</strong> ${rentang}</p>
                    <p><strong>Alasan:</strong> ${alasan}</p>
                    <hr style="border-color: var(--border-color); margin: 12px 0;">
                    <label style="display:block; margin-bottom: 6px; font-weight: 600;">Catatan Verifikator (Opsional):</label>
                    <input type="text" id="swalCatatanIzin" class="input" style="width: 100%;" placeholder="Catatan persetujuan/penolakan...">
                </div>
            `,
            showCancelButton: true,
            showDenyButton: true,
            confirmButtonText: '<i class="fas fa-check"></i> Setujui',
            denyButtonText: '<i class="fas fa-times"></i> Tolak',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#10b981',
            denyButtonColor: '#ef4444'
        }).then(async (result) => {
            if (result.isConfirmed || result.isDenied) {
                const statusVal = result.isConfirmed ? 'disetujui' : 'ditolak';
                const catatan = document.getElementById('swalCatatanIzin')?.value || '';

                try {
                    const res = await fetch(`/dashboard/presensi/izin/${izinId}/verifikasi`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ status: statusVal, catatan: catatan })
                    });
                    const data = await res.json();
                    if (res.ok) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => window.location.reload());
                    } else {
                        Swal.fire('Error', data.message || 'Gagal memproses izin.', 'error');
                    }
                } catch (e) {
                    Swal.fire('Error', 'Gagal memproses verifikasi izin.', 'error');
                }
            }
        });
    });

    // 5. Preview Foto Snapshot Presensi Modal (Event Delegation: Tahan Banting AJAX / Pindah Halaman)
    function closeFotoSnapshotModal() {
        const modalFoto = document.getElementById('modalFotoSnapshot');
        const imgFotoSnapshot = document.getElementById('imgFotoSnapshot');
        if (modalFoto) {
            modalFoto.style.display = 'none';
            document.body.style.overflow = '';
        }
        if (imgFotoSnapshot) {
            imgFotoSnapshot.src = '';
        }
    }

    document.addEventListener('click', function (e) {
        // Tombol Snapshot Foto Masuk / Pulang
        const btnSnapshot = e.target.closest('.btn-preview-snapshot');
        if (btnSnapshot) {
            e.preventDefault();
            const url = btnSnapshot.getAttribute('data-url');
            const title = btnSnapshot.getAttribute('data-title') || 'Foto Bukti Presensi';

            const modalFoto = document.getElementById('modalFotoSnapshot');
            const imgFotoSnapshot = document.getElementById('imgFotoSnapshot');
            const fotoSnapshotTitle = document.getElementById('fotoSnapshotTitle');

            if (imgFotoSnapshot && modalFoto && url) {
                // Cache-busting: tanpa ini browser bisa menampilkan gambar lama
                // sehingga semua snapshot terlihat sama.
                const bustUrl = url + (url.indexOf('?') === -1 ? '?' : '&') + 't=' + Date.now();
                imgFotoSnapshot.src = '';
                imgFotoSnapshot.src = bustUrl;
                if (fotoSnapshotTitle) fotoSnapshotTitle.textContent = title;
                modalFoto.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
            return;
        }

        // Klik Avatar Siswa di Tabel Log untuk Preview Foto Profil
        const avatar = e.target.closest('.cell-log-siswa .log-avatar');
        if (avatar && avatar.src && !avatar.src.includes('logo-dark')) {
            const modalFoto = document.getElementById('modalFotoSnapshot');
            const imgFotoSnapshot = document.getElementById('imgFotoSnapshot');
            const fotoSnapshotTitle = document.getElementById('fotoSnapshotTitle');
            if (imgFotoSnapshot && modalFoto) {
                const bustAvatar = avatar.src + (avatar.src.indexOf('?') === -1 ? '?' : '&') + 't=' + Date.now();
                imgFotoSnapshot.src = '';
                imgFotoSnapshot.src = bustAvatar;
                const nama = avatar.alt || 'Peserta Didik';
                if (fotoSnapshotTitle) fotoSnapshotTitle.textContent = 'Foto Profil — ' + nama;
                modalFoto.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
            return;
        }

        // Tombol Silang / Close Modal
        const btnClose = e.target.closest('#btnCloseFotoModal');
        if (btnClose) {
            e.preventDefault();
            closeFotoSnapshotModal();
            return;
        }

        // Klik di Luar Modal (Backdrop) untuk Menutup
        const modalFoto = document.getElementById('modalFotoSnapshot');
        if (modalFoto && e.target === modalFoto) {
            closeFotoSnapshotModal();
            return;
        }
    });

    // Menutup Modal Snapshot dengan Tombol Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const modalFoto = document.getElementById('modalFotoSnapshot');
            if (modalFoto && modalFoto.style.display !== 'none') {
                closeFotoSnapshotModal();
            }
        }
    });

    /* ==========================================================================
       SORT HEADER — Klik th.sortable-th untuk sort kolom server-side (Delegated)
       ========================================================================== */
    document.addEventListener('click', function (e) {
        const th = e.target.closest('#tab-log .sortable-th');
        if (!th) return;

        const sortField = th.getAttribute('data-sort');
        if (!sortField) return;

        const url = new URL(window.location.href);
        const currentSort = url.searchParams.get('sort') || 'jam_masuk';
        const currentDir = url.searchParams.get('sort_dir') || 'desc';

        let newDir = 'asc';
        if (currentSort === sortField && currentDir === 'asc') {
            newDir = 'desc';
        }

        url.searchParams.set('sort', sortField);
        url.searchParams.set('sort_dir', newDir);
        url.searchParams.delete('page'); // reset ke halaman pertama
        if (!url.searchParams.has('tab')) {
            url.searchParams.set('tab', 'log');
        }

        if (typeof window.refreshLiveTable === 'function') {
            window.refreshLiveTable(url.toString());
        } else {
            window.location.href = url.toString();
        }
    });
});
