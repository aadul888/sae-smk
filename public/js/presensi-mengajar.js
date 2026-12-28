/**
 * Modul JavaScript: Presensi Mengajar (SAE Standardized)
 * Menggunakan SweetAlert2 dan event delegation terpisah dari Blade.
 */
document.addEventListener("DOMContentLoaded", () => {
    const csrfToken =
        document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute("content") || "";

    // Modal elements
    const modalForm = document.getElementById("modalFormPresensi");
    const modalDetail = document.getElementById("modalDetailPresensi");
    const btnOpenCreate = document.getElementById("btnOpenCreateModal");
    const formPresensi = document.getElementById("formPresensiMengajar");
    const modalTitle = document.getElementById("modalPresensiTitle");
    const presensiId = document.getElementById("presensiId");
    const wrapGuruPengganti = document.getElementById("wrapGuruPengganti");
    const wrapWaktuKbm = document.getElementById("wrapWaktuKbm");
    const textWaktuKbm = document.getElementById("textWaktuKbm");
    const badgeHariJadwal = document.getElementById("badgeHariJadwal");
    const labelDurasiJp = document.getElementById("labelDurasiJp");

    // Form inputs
    const selectJadwalKbm = document.getElementById("selectJadwalKbm");
    const inputJadwalKbmId = document.getElementById("inputJadwalKbmId");
    const inputPtkId = document.getElementById("inputPtkId");
    const selectPtkId = document.getElementById("selectPtkId");
    const inputRombel = document.getElementById("inputRombonganBelajarId");
    const inputMapel = document.getElementById("inputNamaMataPelajaran");
    const inputPembelajaranId = document.getElementById("inputPembelajaranId");
    const inputMataPelajaranId = document.getElementById(
        "inputMataPelajaranId",
    );
    const inputTanggal = document.getElementById("inputTanggal");
    const inputJamKeMulai = document.getElementById("inputJamKeMulai");
    const inputJamKeSelesai = document.getElementById("inputJamKeSelesai");
    const inputJamMasuk = document.getElementById("inputJamMasuk");
    const inputJamKeluar = document.getElementById("inputJamKeluar");
    const inputHari = document.getElementById("inputHari");
    const inputGuruPengganti = document.getElementById(
        "inputNamaGuruPengganti",
    );
    const inputKeterangan = document.getElementById("inputKeterangan");
    const btnSavePresensi = document.getElementById("btnSavePresensi");
    const pmGeoStatus = document.getElementById("pmGeoStatus");
    const pmGeoStatusText = pmGeoStatus?.querySelector("span");

    // Konfigurasi verifikasi GPS presensi mengajar guru (anti fake GPS).
    const geoConfig = {
        lat: parseFloat(formPresensi?.dataset.geoLat || ""),
        lon: parseFloat(formPresensi?.dataset.geoLon || ""),
        radius: parseFloat(formPresensi?.dataset.geoRadius || "100") || 100,
        isGuru: formPresensi?.dataset.isGuru === "1",
    };
    const MAX_GEO_FIXES = 8;
    let geoFixes = [];
    let geoSampleTimer = null;
    let geoSampling = false;
    let geoSession = 0;

    const geoMaxAccuracy = () =>
        Math.max(15, Math.min(100, (geoConfig.radius > 0 ? geoConfig.radius : 100) * 0.5));

    const localTodayYmd = () => {
        const d = new Date();
        return (
            d.getFullYear() +
            "-" +
            String(d.getMonth() + 1).padStart(2, "0") +
            "-" +
            String(d.getDate()).padStart(2, "0")
        );
    };

    const haversineMeters = (lat1, lon1, lat2, lon2) => {
        const rad = (v) => (v * Math.PI) / 180;
        const dLat = rad(lat2 - lat1);
        const dLon = rad(lon2 - lon1);
        const a =
            Math.sin(dLat / 2) ** 2 +
            Math.cos(rad(lat1)) * Math.cos(rad(lat2)) * Math.sin(dLon / 2) ** 2;
        return 6371000 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    };

    const setGeoStatus = (message, state = "info") => {
        if (!pmGeoStatus) return;
        const palette = {
            info: ["rgba(99,102,241,0.08)", "rgba(99,102,241,0.3)", "var(--text-color)"],
            ok: ["rgba(16,185,129,0.1)", "rgba(16,185,129,0.35)", "var(--success, #10b981)"],
            warning: ["rgba(245,158,11,0.12)", "rgba(245,158,11,0.35)", "#d97706"],
            error: ["rgba(239,68,68,0.12)", "rgba(239,68,68,0.35)", "#ef4444"],
        };
        const [bg, border, color] = palette[state] || palette.info;
        pmGeoStatus.style.display = "block";
        pmGeoStatus.style.background = bg;
        pmGeoStatus.style.borderColor = border;
        pmGeoStatus.style.color = color;
        if (pmGeoStatusText) pmGeoStatusText.textContent = message;
    };

    const recordGeoFix = (pos) => {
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
    };

    const handleGeoPosition = (pos) => {
        const fix = recordGeoFix(pos);
        if (!fix) return;
        const akurasi = Math.round(fix.accuracy);
        if (!Number.isFinite(fix.accuracy) || fix.accuracy < 0.5 || fix.accuracy > geoMaxAccuracy()) {
            setGeoStatus(`Akurasi GPS rendah (±${akurasi} m). Pindah ke area terbuka.`, "warning");
            return;
        }
        if (!isNaN(geoConfig.lat) && !isNaN(geoConfig.lon) && geoConfig.radius > 0) {
            const jarak = haversineMeters(fix.lat, fix.lon, geoConfig.lat, geoConfig.lon);
            if (jarak > geoConfig.radius) {
                setGeoStatus(`Di luar radius sekolah (${Math.round(jarak)} m, maks ${geoConfig.radius} m).`, "warning");
                return;
            }
            setGeoStatus(`GPS terdeteksi (±${akurasi} m, ${Math.round(jarak)} m dari sekolah).`, "ok");
            return;
        }
        setGeoStatus(`GPS terdeteksi (±${akurasi} m).`, "ok");
    };

    const stopGeoModalSampling = () => {
        geoSession++;
        if (geoSampleTimer) {
            clearInterval(geoSampleTimer);
            geoSampleTimer = null;
        }
        geoSampling = false;
        if (pmGeoStatus) pmGeoStatus.style.display = "none";
    };

    const startGeoModalSampling = () => {
        stopGeoModalSampling();
        geoFixes = [];
        if (!geoConfig.isGuru) return;
        if (!navigator.geolocation) {
            setGeoStatus("Browser tidak mendukung geolokasi.", "error");
            return;
        }
        setGeoStatus("Mendeteksi lokasi GPS...", "info");
        const session = ++geoSession;
        const grab = () => {
            if (geoSampling || session !== geoSession) return;
            geoSampling = true;
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    geoSampling = false;
                    if (session === geoSession) handleGeoPosition(pos);
                },
                (err) => {
                    geoSampling = false;
                    if (session !== geoSession) return;
                    if (err && err.code === 1) {
                        setGeoStatus("Izin lokasi ditolak. Aktifkan GPS & izin lokasi pada browser.", "error");
                    } else if (!geoFixes.length) {
                        setGeoStatus("Menunggu sinyal GPS...", "warning");
                    }
                },
                { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
            );
        };
        grab();
        geoSampleTimer = setInterval(grab, 900);
    };

    async function collectGeoPayload() {
        if (!navigator.geolocation) {
            return { ok: false, message: "Browser tidak mendukung geolokasi." };
        }
        if (!geoSampleTimer && !geoSampling) startGeoModalSampling();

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
            return {
                ok: false,
                message: "Lokasi GPS belum stabil. Izinkan akses lokasi lalu tunggu deteksi GPS dan coba lagi.",
            };
        }
        if (!Number.isFinite(latest.accuracy) || latest.accuracy < 0.5 || latest.accuracy > geoMaxAccuracy()) {
            const akurasi = Number.isFinite(latest.accuracy) ? Math.round(latest.accuracy) : 0;
            return {
                ok: false,
                message: `Akurasi GPS rendah (±${akurasi} m). Pindah ke area terbuka lalu coba lagi.`,
            };
        }
        if (!isNaN(geoConfig.lat) && !isNaN(geoConfig.lon) && geoConfig.radius > 0) {
            const jarak = haversineMeters(latest.lat, latest.lon, geoConfig.lat, geoConfig.lon);
            if (jarak > geoConfig.radius) {
                return {
                    ok: false,
                    message: `Anda berada di luar radius sekolah (${Math.round(jarak)} m, batas maks ${geoConfig.radius} m).`,
                };
            }
        }

        return {
            ok: true,
            lat: latest.lat,
            lon: latest.lon,
            accuracy: latest.accuracy,
            samples: geoFixes.slice(-MAX_GEO_FIXES).map((f) => ({
                lat: f.lat,
                lon: f.lon,
                accuracy: f.accuracy,
                ts: f.ts,
            })),
        };
    }

    const getIndoDayName = (dateStr) => {
        if (!dateStr) return "";
        const parts = dateStr.split("-");
        if (parts.length !== 3) return "";
        const d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
        const days = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
        return days[d.getDay()] || "";
    };

    // Filter & Search elements
    const liveSearchInput = document.getElementById("liveSearchInput");
    const clearSearchBtn = document.querySelector(".clear-search");
    const filterTanggalMulai = document.getElementById("filterTanggalMulai");
    const filterTanggalSelesai = document.getElementById(
        "filterTanggalSelesai",
    );
    const filterRombel = document.getElementById("filterRombel");
    const filterStatus = document.getElementById("filterStatus");
    const filterPtk = document.getElementById("filterPtk");
    const perPageSelect = document.getElementById("perPageSelect");
    const btnResetFilter = document.getElementById("btnResetFilter");
    const tableDataContainer = document.getElementById("tableDataContainer");

    let currentSort = "tanggal";
    let currentSortDir = "desc";
    let previousBodyOverflow = "";

    const lockPageScroll = () => {
        previousBodyOverflow = document.body.style.overflow || "";
        document.body.style.overflow = "hidden";
    };

    const unlockPageScroll = () => {
        if (
            modalForm?.style.display === "flex" ||
            modalDetail?.style.display === "flex"
        )
            return;
        document.body.style.overflow = previousBodyOverflow;
    };

    // Toast helper SweetAlert2
    const showToast = (message, type = "success") => {
        if (typeof Swal !== "undefined") {
            Swal.fire({
                toast: true,
                position: "top-end",
                icon: type === "danger" ? "error" : type,
                title: message,
                showConfirmButton: false,
                timer: 3000,
            });
        }
    };

    // Banner helper waktu KBM
    const applyWaktuKbm = (waktuRange, hari, durasiJp) => {
        if (wrapWaktuKbm && textWaktuKbm) {
            if (waktuRange) {
                textWaktuKbm.textContent = `${waktuRange} (${durasiJp || 1} JP)`;
                if (badgeHariJadwal)
                    badgeHariJadwal.textContent = hari || "Jadwal";
                wrapWaktuKbm.style.display = "flex";
            } else {
                wrapWaktuKbm.style.display = "none";
            }
        }
        if (labelDurasiJp && durasiJp) {
            labelDurasiJp.textContent = `${durasiJp} JP`;
            labelDurasiJp.style.display = "inline";
        }
    };

    const resetWaktuKbm = () => {
        if (wrapWaktuKbm) wrapWaktuKbm.style.display = "none";
        if (labelDurasiJp) {
            labelDurasiJp.textContent = "- JP";
            labelDurasiJp.style.display = "none";
        }
    };

    // Toggle wrap guru pengganti dan update active class pada segmented pill item
    const checkStatusRadio = () => {
        const checkedRadio = document.querySelector(
            'input[name="status"]:checked',
        );
        const checkedVal = checkedRadio?.value || "H";

        document.querySelectorAll(".status-pill-item").forEach((item) => {
            const input = item.querySelector('input[type="radio"]');
            if (input && input.checked) {
                item.classList.add("active");
            } else {
                item.classList.remove("active");
            }
        });

        if (wrapGuruPengganti) {
            wrapGuruPengganti.style.display =
                checkedVal === "D" ? "block" : "none";
        }
    };

    document.querySelectorAll('input[name="status"]').forEach((radio) => {
        radio.addEventListener("change", checkStatusRadio);
    });

    if (selectPtkId && inputPtkId) {
        selectPtkId.addEventListener("change", () => {
            inputPtkId.value = selectPtkId.value;
        });
    }

    // Handle auto-fill dari select jadwal KBM
    if (selectJadwalKbm) {
        selectJadwalKbm.addEventListener("change", () => {
            const opt = selectJadwalKbm.selectedOptions[0];
            if (!opt || !opt.value) {
                if (inputJadwalKbmId) inputJadwalKbmId.value = "";
                resetWaktuKbm();
                return;
            }

            if (inputJadwalKbmId) inputJadwalKbmId.value = opt.value;
            if (inputRombel && opt.dataset.rombelId)
                inputRombel.value = opt.dataset.rombelId;
            if (inputMapel && opt.dataset.mapel)
                inputMapel.value = opt.dataset.mapel;
            if (inputPembelajaranId)
                inputPembelajaranId.value = opt.dataset.pembelajaranId || "";
            if (inputMataPelajaranId)
                inputMataPelajaranId.value = opt.dataset.mapelId || "";
            if (opt.dataset.ptkId) {
                if (inputPtkId) inputPtkId.value = opt.dataset.ptkId;
                if (selectPtkId) selectPtkId.value = opt.dataset.ptkId;
            }
            if (inputJamKeMulai && opt.dataset.jamMulai)
                inputJamKeMulai.value = opt.dataset.jamMulai;
            if (inputJamKeSelesai && opt.dataset.jamSelesai)
                inputJamKeSelesai.value = opt.dataset.jamSelesai;
            if (inputHari && opt.dataset.hari)
                inputHari.value = opt.dataset.hari;

            // Jam masuk & selesai otomatis dari jadwal
            if (inputJamMasuk && opt.dataset.jamMasuk) {
                inputJamMasuk.value = opt.dataset.jamMasuk;
            }
            if (inputJamKeluar && opt.dataset.jamKeluar) {
                inputJamKeluar.value = opt.dataset.jamKeluar;
            }

            applyWaktuKbm(
                opt.dataset.jamWaktu,
                opt.dataset.hari,
                opt.dataset.durasiJp,
            );
        });
    }

    // Buka Modal Create Baru
    const openCreateModal = () => {
        if (formPresensi) formPresensi.reset();
        if (presensiId) presensiId.value = "";
        if (inputJadwalKbmId) inputJadwalKbmId.value = "";
        if (inputPembelajaranId) inputPembelajaranId.value = "";
        if (inputMataPelajaranId) inputMataPelajaranId.value = "";
        if (selectJadwalKbm) selectJadwalKbm.value = "";
        if (selectPtkId) selectPtkId.value = "";
        resetWaktuKbm();

        // Reset radio ke Hadir (H)
        const radioH = document.querySelector(
            'input[name="status"][value="H"]',
        );
        if (radioH) radioH.checked = true;
        checkStatusRadio();

        // Set waktu sekarang
        const now = new Date();
        const hours = String(now.getHours()).padStart(2, "0");
        const minutes = String(now.getMinutes()).padStart(2, "0");
        if (inputJamMasuk) inputJamMasuk.value = `${hours}:${minutes}`;
        if (inputJamKeluar) inputJamKeluar.value = "";

        if (inputHari && inputTanggal) {
            inputHari.value = getIndoDayName(inputTanggal.value);
        }

        if (modalTitle) {
            modalTitle.innerHTML =
                '<i class="fas fa-calendar-check text-primary"></i> Catat Presensi Mengajar';
        }
        if (modalForm) {
            modalForm.style.display = "flex";
            lockPageScroll();
            modalForm
                .querySelector(".modal-body-scroll")
                ?.scrollTo({ top: 0 });
        }

        if (inputTanggal && inputTanggal.value) {
            checkKalenderDate(inputTanggal.value);
        }
        startGeoModalSampling();
    };

    const infoKalenderBox = document.getElementById(
        "infoKalenderTanggalPresensi",
    );
    const checkKalenderDate = async (dateVal) => {
        if (!infoKalenderBox || !dateVal) return;
        try {
            const res = await fetch(
                `/dashboard/presensi-mengajar/cek-kalender?tanggal=${encodeURIComponent(dateVal)}`,
                {
                    headers: { Accept: "application/json" },
                },
            );
            if (!res.ok) return;
            const data = await res.json();
            if (data.is_libur) {
                infoKalenderBox.style.display = "block";
                infoKalenderBox.style.background = "rgba(239, 68, 68, 0.12)";
                infoKalenderBox.style.border =
                    "1px solid rgba(239, 68, 68, 0.3)";
                infoKalenderBox.style.color = "#ef4444";
                infoKalenderBox.innerHTML = `<i class="fas fa-exclamation-triangle me-1"></i> <strong>Perhatian:</strong> Tanggal <b>${data.tanggal}</b> adalah <strong>${data.nama_agenda || "Hari Libur"}</strong> di Kalender Pendidikan (${data.keterangan || "KBM Reguler Diliburkan"}).`;
            } else if (data.nama_agenda) {
                infoKalenderBox.style.display = "block";
                infoKalenderBox.style.background = "rgba(99, 102, 241, 0.12)";
                infoKalenderBox.style.border =
                    "1px solid rgba(99, 102, 241, 0.3)";
                infoKalenderBox.style.color = "var(--primary)";
                infoKalenderBox.innerHTML = `<i class="fas fa-flag me-1"></i> <strong>Agenda Kalender:</strong> ${data.nama_agenda}${data.keterangan ? " &mdash; " + data.keterangan : ""}`;
            } else {
                infoKalenderBox.style.display = "none";
            }
        } catch (e) {
            infoKalenderBox.style.display = "none";
        }
    };

    if (inputTanggal) {
        inputTanggal.addEventListener("change", (e) => {
            if (inputHari) {
                inputHari.value = getIndoDayName(e.target.value);
            }
            checkKalenderDate(e.target.value);
        });
    }

    if (btnOpenCreate) {
        btnOpenCreate.addEventListener("click", openCreateModal);
    }

    // Quick Check-in Hari Ini (Klik tombol Presensi pada Kartu Jadwal)
    document.querySelectorAll(".btn-quick-checkin").forEach((btn) => {
        btn.addEventListener("click", () => {
            openCreateModal();
            const d = btn.dataset;
            if (inputJadwalKbmId) inputJadwalKbmId.value = d.jadwalId || "";
            if (selectJadwalKbm && d.jadwalId)
                selectJadwalKbm.value = d.jadwalId;
            if (inputRombel && d.rombelId) inputRombel.value = d.rombelId;
            if (inputMapel && d.mapel) inputMapel.value = d.mapel;
            if (inputPembelajaranId)
                inputPembelajaranId.value = d.pembelajaranId || "";
            if (inputMataPelajaranId)
                inputMataPelajaranId.value = d.mapelId || "";
            if (d.ptkId) {
                if (inputPtkId) inputPtkId.value = d.ptkId;
                if (selectPtkId) selectPtkId.value = d.ptkId;
            }
            if (inputJamKeMulai && d.jamMulai)
                inputJamKeMulai.value = d.jamMulai;
            if (inputJamKeSelesai && d.jamSelesai)
                inputJamKeSelesai.value = d.jamSelesai;
            if (inputHari && d.hari)
                inputHari.value = d.hari;

            // Jam masuk & selesai otomatis dari jadwal KBM
            if (inputJamMasuk && d.jamMasuk) {
                inputJamMasuk.value = d.jamMasuk;
            }
            if (inputJamKeluar && d.jamKeluar) {
                inputJamKeluar.value = d.jamKeluar;
            }

            applyWaktuKbm(d.jamWaktu, d.hari, d.durasiJp);
        });
    });

    // Tutup Modals
    const closeModals = () => {
        if (modalForm) modalForm.style.display = "none";
        if (modalDetail) modalDetail.style.display = "none";
        stopGeoModalSampling();
        unlockPageScroll();
    };

    document
        .querySelectorAll(".btn-close-modal, .btn-close-detail")
        .forEach((btn) => {
            btn.addEventListener("click", closeModals);
        });

    [modalForm, modalDetail].forEach((modal) => {
        if (modal) {
            modal.addEventListener("click", (e) => {
                if (e.target === modal) closeModals();
            });
        }
    });

    // 1. Inisialisasi Tab Switching (Jadwal Hari Ini vs Riwayat Presensi Mengajar)
    const tabButtons = document.querySelectorAll(".pm-tab-btn");
    const tabPanes = document.querySelectorAll(".pm-tab-pane");
    const mobileTrigger = document.getElementById("pmMobileDropdownTrigger");
    const mobileMenu = document.getElementById("pmMobileDropdownMenu");
    const mobileLabel = document.getElementById("pmMobileDropdownLabel");

    const switchTab = (tabName) => {
        tabButtons.forEach((btn) => {
            if (btn.dataset.tab === tabName) {
                btn.classList.add("btn-primary");
                btn.classList.remove("btn-outline");
                btn.classList.add("active");
            } else {
                btn.classList.remove("btn-primary");
                btn.classList.add("btn-outline");
                btn.classList.remove("active");
            }
        });

        tabPanes.forEach((pane) => {
            pane.style.display = "none";
        });

        const targetPane = document.getElementById(
            tabName === "riwayat" ? "tabPaneRiwayat" : "tabPaneJadwal",
        );
        if (targetPane) {
            targetPane.style.display = "block";
        }

        if (mobileLabel) {
            mobileLabel.textContent =
                tabName === "riwayat"
                    ? "Riwayat Presensi Mengajar"
                    : "Jadwal Hari Ini";
        }

        if (mobileMenu) {
            mobileMenu.classList.remove("show");
        }

        const url = new URL(window.location.href);
        url.searchParams.set("tab", tabName);
        window.history.replaceState({}, "", url.toString());
    };

    tabButtons.forEach((btn) => {
        btn.addEventListener("click", () => {
            const tabName = btn.dataset.tab;
            if (tabName) switchTab(tabName);
        });
    });

    if (mobileTrigger && mobileMenu) {
        mobileTrigger.addEventListener("click", (e) => {
            e.stopPropagation();
            mobileMenu.classList.toggle("show");
        });
        document.addEventListener("click", (e) => {
            if (
                !mobileTrigger.contains(e.target) &&
                !mobileMenu.contains(e.target)
            ) {
                mobileMenu.classList.remove("show");
            }
        });
    }

    // 2. Filter & Live Search Mengacu ke Datatable Global SAE
    function applyPresensiMengajarFilter(overrideParams = {}) {
        const url = new URL(window.location.href);

        const qVal = liveSearchInput?.value?.trim() || "";
        if (qVal) url.searchParams.set("q", qVal);
        else url.searchParams.delete("q");

        if (filterTanggalMulai?.value)
            url.searchParams.set("tanggal_mulai", filterTanggalMulai.value);
        else url.searchParams.delete("tanggal_mulai");

        if (filterTanggalSelesai?.value)
            url.searchParams.set("tanggal_selesai", filterTanggalSelesai.value);
        else url.searchParams.delete("tanggal_selesai");

        if (filterRombel?.value) {
            url.searchParams.set("rombongan_belajar_id", filterRombel.value);
            url.searchParams.set("rombel", filterRombel.value);
        } else {
            url.searchParams.delete("rombongan_belajar_id");
            url.searchParams.delete("rombel");
        }

        if (filterStatus?.value) url.searchParams.set("status", filterStatus.value);
        else url.searchParams.delete("status");

        if (filterPtk?.value) {
            url.searchParams.set("filter_ptk_id", filterPtk.value);
            url.searchParams.set("ptk_id", filterPtk.value);
        } else {
            url.searchParams.delete("filter_ptk_id");
            url.searchParams.delete("ptk_id");
        }

        const curPp = perPageSelect?.value || "15";
        url.searchParams.set("per_page", curPp);
        url.searchParams.set("perPage", curPp);

        url.searchParams.set("tab", "riwayat");

        Object.keys(overrideParams).forEach((k) => {
            const v = overrideParams[k];
            if (v !== null && v !== undefined && v !== "") {
                url.searchParams.set(k, v);
            } else {
                url.searchParams.delete(k);
            }
        });

        if (!("page" in overrideParams)) {
            url.searchParams.set("page", "1");
        }

        if (typeof window.refreshLiveTable === "function") {
            window.refreshLiveTable(url.toString());
        } else {
            window.location.href = url.toString();
        }
    }

    // Sambungkan ke handler sortable-th bawaan dashboard.js
    window.applyDatatableFilter = applyPresensiMengajarFilter;

    // Live Search with Debounce
    let searchTimeout = null;
    if (liveSearchInput) {
        liveSearchInput.addEventListener("input", () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                applyPresensiMengajarFilter();
            }, 350);
        });
    }

    if (clearSearchBtn) {
        clearSearchBtn.addEventListener("click", () => {
            if (liveSearchInput) liveSearchInput.value = "";
            applyPresensiMengajarFilter();
        });
    }

    // Filter Change Listeners
    [
        filterTanggalMulai,
        filterTanggalSelesai,
        filterRombel,
        filterStatus,
        filterPtk,
        perPageSelect,
    ].forEach((el) => {
        if (el) {
            el.addEventListener("change", () => {
                applyPresensiMengajarFilter();
            });
        }
    });

    if (btnResetFilter) {
        btnResetFilter.addEventListener("click", (e) => {
            e.preventDefault();
            if (liveSearchInput) liveSearchInput.value = "";
            if (filterTanggalMulai) filterTanggalMulai.value = "";
            if (filterTanggalSelesai) filterTanggalSelesai.value = "";
            if (filterRombel) filterRombel.value = "";
            if (filterStatus) filterStatus.value = "";
            if (filterPtk) filterPtk.value = "";
            if (perPageSelect) perPageSelect.value = "15";
            applyPresensiMengajarFilter({
                sort: "tanggal",
                sort_dir: "desc",
            });
        });
    }

    // Submit Form Simpan / Update Presensi Mengajar
    if (formPresensi) {
        formPresensi.addEventListener("submit", async (e) => {
            e.preventDefault();

            const isEdit = presensiId && presensiId.value !== "";
            const url = isEdit
                ? `/dashboard/presensi-mengajar/${presensiId.value}`
                : "/dashboard/presensi-mengajar";
            const method = isEdit ? "PUT" : "POST";

            const formData = new FormData(formPresensi);
            const payload = {};
            formData.forEach((val, key) => {
                payload[key] = val;
            });

            // Sanitasi jam masuk & jam keluar
            if (payload.jam_masuk) {
                payload.jam_masuk = payload.jam_masuk.replace(".", ":");
            }
            if (payload.jam_keluar) {
                payload.jam_keluar = payload.jam_keluar.replace(".", ":");
            }

            // Pastikan hari terisi dari inputTanggal jika kosong
            if (!payload.hari && inputTanggal && inputTanggal.value) {
                payload.hari = getIndoDayName(inputTanggal.value);
            }

            if (btnSavePresensi) {
                btnSavePresensi.disabled = true;
                btnSavePresensi.innerHTML =
                    '<i class="fas fa-spinner fa-spin me-1"></i> Menyimpan...';
            }

            // Guru yang mencatat Hadir saat jam mengajar wajib verifikasi GPS (tanpa selfie).
            const needsGeo =
                !isEdit &&
                geoConfig.isGuru &&
                String(payload.status || "").toUpperCase() === "H" &&
                String(payload.tanggal || "") === localTodayYmd();

            if (needsGeo) {
                const geo = await collectGeoPayload();
                if (!geo.ok) {
                    if (btnSavePresensi) {
                        btnSavePresensi.disabled = false;
                        btnSavePresensi.innerHTML = '<i class="fas fa-check me-1"></i> Simpan';
                    }
                    if (typeof Swal !== "undefined") {
                        Swal.fire({
                            icon: "warning",
                            title: "Verifikasi Lokasi Gagal",
                            text: geo.message,
                        });
                    }
                    return;
                }
                payload.latitude = geo.lat;
                payload.longitude = geo.lon;
                payload.accuracy = geo.accuracy;
                payload.geo_samples = geo.samples;
            }

            fetch(url, {
                method: method,
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    Accept: "application/json",
                },
                body: JSON.stringify(payload),
            })
                .then(async (res) => {
                    const data = await res.json().catch(() => ({}));

                    if (btnSavePresensi) {
                        btnSavePresensi.disabled = false;
                        btnSavePresensi.innerHTML =
                            '<i class="fas fa-check me-1"></i> Simpan';
                    }

                    if (res.ok && data.status === "success") {
                        closeModals();
                        if (typeof Swal !== "undefined") {
                            Swal.fire({
                                icon: "success",
                                title: "Berhasil!",
                                text: data.message,
                                timer: 2000,
                                showConfirmButton: false,
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            window.location.reload();
                        }
                    } else {
                        let errMsg = data.message || "Gagal menyimpan presensi.";
                        if (data.errors && typeof data.errors === "object") {
                            const errVals = Object.values(data.errors);
                            if (errVals.length > 0 && Array.isArray(errVals[0]) && errVals[0].length > 0) {
                                errMsg = errVals[0][0];
                            }
                        }
                        {
                            Swal.fire({
                                icon: "error",
                                title: "Gagal Menyimpan",
                                text: errMsg,
                            });
                        }
                    }
                })
                .catch((err) => {
                    console.error("Error submit presensi:", err);
                    if (btnSavePresensi) {
                        btnSavePresensi.disabled = false;
                        btnSavePresensi.innerHTML =
                            '<i class="fas fa-check me-1"></i> Simpan';
                    }
                    if (typeof Swal !== "undefined") {
                        Swal.fire({
                            icon: "error",
                            title: "Kesalahan Sistem",
                            text: err.message || "Terjadi kesalahan saat memproses data presensi.",
                        });
                    }
                });
        });
    }

    // Event Delegation: Tombol Edit Row
    document.addEventListener("click", (e) => {
        const editBtn = e.target.closest(".btn-edit-row");
        if (!editBtn) return;

        const id = editBtn.dataset.id;
        if (!id) return;

        fetch(`/dashboard/presensi-mengajar/${id}`, {
            headers: {
                "X-Requested-With": "XMLHttpRequest",
                Accept: "application/json",
            },
        })
            .then((res) => res.json())
            .then((res) => {
                if (res.status !== "success") {
                    showToast(res.message || "Gagal mengambil data", "error");
                    return;
                }

                const d = res.data;
                if (presensiId) presensiId.value = d.id;
                if (inputJadwalKbmId)
                    inputJadwalKbmId.value = d.jadwal_kbm_id || "";
                if (selectJadwalKbm)
                    selectJadwalKbm.value = d.jadwal_kbm_id || "";
                if (d.ptk_id) {
                    if (inputPtkId) inputPtkId.value = d.ptk_id;
                    if (selectPtkId) selectPtkId.value = d.ptk_id;
                }
                if (inputRombel) inputRombel.value = d.rombongan_belajar_id;
                if (inputMapel) inputMapel.value = d.nama_mata_pelajaran;
                if (inputTanggal) inputTanggal.value = d.tanggal;
                if (inputJamKeMulai) inputJamKeMulai.value = d.jam_ke_mulai;
                if (inputJamKeSelesai)
                    inputJamKeSelesai.value = d.jam_ke_selesai;
                if (inputJamMasuk)
                    inputJamMasuk.value = d.jam_masuk
                        ? d.jam_masuk.substring(0, 5)
                        : "";
                if (inputJamKeluar)
                    inputJamKeluar.value = d.jam_keluar
                        ? d.jam_keluar.substring(0, 5)
                        : "";
                if (inputGuruPengganti)
                    inputGuruPengganti.value = d.nama_guru_pengganti ?? "";
                if (inputKeterangan) inputKeterangan.value = d.keterangan ?? "";

                if (d.jam_masuk && d.jam_keluar) {
                    applyWaktuKbm(
                        `${d.jam_masuk.substring(0, 5)} - ${d.jam_keluar.substring(0, 5)}`,
                        d.hari,
                        d.total_jp,
                    );
                } else {
                    resetWaktuKbm();
                }

                // Set radio status
                const statusRadio = document.querySelector(
                    `input[name="status"][value="${d.status}"]`,
                );
                if (statusRadio) statusRadio.checked = true;
                checkStatusRadio();

                if (modalTitle) {
                    modalTitle.innerHTML = `<i class="fas fa-pen-to-square text-warning"></i> Edit Presensi: ${d.nama_mata_pelajaran}`;
                }

                if (modalForm) {
                    modalForm.style.display = "flex";
                    lockPageScroll();
                    modalForm
                        .querySelector(".modal-card-responsive")
                        ?.scrollTo({ top: 0 });
                }
            })
            .catch((err) => {
                console.error("Error fetching detail for edit:", err);
                showToast("Gagal mengambil data presensi.", "error");
            });
    });

    // Event Delegation: Tombol Detail Row
    document.addEventListener("click", (e) => {
        const detailBtn = e.target.closest(".btn-detail-row");
        if (!detailBtn) return;

        const id = detailBtn.dataset.id;
        if (!id) return;

        fetch(`/dashboard/presensi-mengajar/${id}`, {
            headers: {
                "X-Requested-With": "XMLHttpRequest",
                Accept: "application/json",
            },
        })
            .then((res) => res.json())
            .then((res) => {
                if (res.status !== "success") return;
                const d = res.data;
                const container = document.getElementById(
                    "detailPresensiContent",
                );
                if (!container) return;

                container.innerHTML = `
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                    <span style="color: var(--text-muted); font-size: 0.8rem;">Tanggal KBM</span>
                    <strong style="color: var(--text-color); font-size: 0.9rem;">${d.hari}, ${d.tanggal_formatted}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                    <span style="color: var(--text-muted); font-size: 0.8rem;">Kelas / Rombel</span>
                    <strong style="color: var(--text-color); font-size: 0.9rem;">${d.nama_rombel}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                    <span style="color: var(--text-muted); font-size: 0.8rem;">Mata Pelajaran</span>
                    <strong style="color: var(--text-color); font-size: 0.9rem;">${d.nama_mata_pelajaran}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                    <span style="color: var(--text-muted); font-size: 0.8rem;">Jam KBM</span>
                    <strong style="color: var(--text-color); font-size: 0.9rem;">Jam ke-${d.jam_ke_mulai} s.d ${d.jam_ke_selesai} (${d.total_jp} JP)</strong>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                    <span style="color: var(--text-muted); font-size: 0.8rem;">Status Kehadiran</span>
                    <div>${d.status_badge}</div>
                </div>
                ${
                    d.status === "D" && d.nama_guru_pengganti
                        ? `
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                        <span style="color: var(--text-muted); font-size: 0.8rem;">Guru Pengganti</span>
                        <strong style="color: #ef4444;">${d.nama_guru_pengganti}</strong>
                    </div>
                `
                        : ""
                }
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                    <span style="color: var(--text-muted); font-size: 0.8rem;">Waktu Presensi</span>
                    <span style="color: var(--text-color); font-size: 0.86rem;">Masuk: <strong>${d.jam_masuk ? d.jam_masuk.substring(0, 5) : "-"}</strong> | Selesai: <strong>${d.jam_keluar ? d.jam_keluar.substring(0, 5) : "-"}</strong></span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                    <span style="color: var(--text-muted); font-size: 0.8rem;">Kehadiran Siswa</span>
                    <span style="color: var(--text-color); font-size: 0.86rem;">Hadir: <strong style="color: #10b981;">${d.jumlah_siswa_hadir ?? "-"}</strong> | Absen: <strong style="color: #ef4444;">${d.jumlah_siswa_tidak_hadir ?? "-"}</strong></span>
                </div>
                ${
                    d.keterangan
                        ? `
                    <div style="margin-top: 4px; padding: 8px 12px; background: var(--bg-hover); border-radius: 8px;">
                        <span style="color: var(--text-muted); font-size: 0.76rem; display: block; margin-bottom: 2px;">Keterangan / Catatan:</span>
                        <div style="color: var(--text-color); font-size: 0.84rem;">${d.keterangan}</div>
                    </div>
                `
                        : ""
                }
                ${
                    d.agenda
                        ? `
                    <div style="margin-top: 6px; padding: 10px 12px; background: rgba(99,102,241,0.06); border: 1px solid rgba(99,102,241,0.2); border-radius: 8px;">
                        <span style="color: var(--primary); font-size: 0.78rem; font-weight: 700; display: block; margin-bottom: 2px;">
                            <i class="fas fa-book-open me-1"></i> Terhubung ke Jurnal KBM (Pertemuan ${d.agenda.pertemuan_ke}):
                        </span>
                        <div style="font-weight: 600; color: var(--text-color); font-size: 0.84rem;">${d.agenda.materi_pokok}</div>
                    </div>
                `
                        : ""
                }
            `;

                if (modalDetail) {
                    modalDetail.style.display = "flex";
                    lockPageScroll();
                    modalDetail
                        .querySelector(".modal-card-responsive")
                        ?.scrollTo({ top: 0 });
                }
            });
    });

    // Event Delegation: Tombol Delete Row (SweetAlert2)
    document.addEventListener("click", (e) => {
        const delBtn = e.target.closest(".btn-delete-row");
        if (!delBtn) return;

        const id = delBtn.dataset.id;
        const name = delBtn.dataset.name || "Data";
        if (!id) return;

        if (typeof Swal !== "undefined") {
            window.SAE.confirm(`Apakah Anda yakin ingin menghapus presensi mengajar <strong>${name}</strong>? Data jurnal yang terhubung akan dilepaskan relasinya.`, "Hapus Catatan Presensi?", 'warning', "Ya, Hapus Data", "Batal").then((result) => {
                if (result) {
                    fetch(`/dashboard/presensi-mengajar/${id}`, {
                        method: "DELETE",
                        headers: {
                            "X-CSRF-TOKEN": csrfToken,
                            Accept: "application/json",
                        },
                    })
                        .then((res) => res.json())
                        .then((data) => {
                            if (data.status === "success") {
                                Swal.fire({
                                    icon: "success",
                                    title: "Terhapus!",
                                    text: data.message,
                                    timer: 1500,
                                    showConfirmButton: false,
                                });
                                window.refreshLiveTable();
                            } else {
                                Swal.fire({
                                    icon: "error",
                                    title: "Gagal",
                                    text:
                                        data.message ||
                                        "Tidak dapat menghapus data.",
                                });
                            }
                        })
                        .catch(() => {
                            window.SAE.alert("Terjadi kesalahan sistem saat menghapus data.", "Kesalahan", 'error');
                        });
                }
            });
        }
    });
});
