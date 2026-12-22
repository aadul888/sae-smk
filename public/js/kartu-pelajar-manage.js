/**
 * SAE - Kartu Pelajar & Pengelolaan Pembayaran Frontend Logic
 * Mengelola catatan pembayaran, status cetak fisik RFID, serta pengiriman bukti otomatis via WhatsApp ber-QR Code.
 */

document.addEventListener("DOMContentLoaded", function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";

    // =========================================================================
    // 1. Live Search & Filter URL Handlers
    // =========================================================================
    let searchTimer = null;
    const searchInput = document.getElementById("searchKartuPelajar");
    const clearSearchBtn = document.getElementById("clearSearchKartuPelajar");

    function updateSearch(val) {
        const url = new URL(window.location.href);
        if (val) {
            url.searchParams.set("q", val);
        } else {
            url.searchParams.delete("q");
        }
        if (filterRombel && filterRombel.value) url.searchParams.set("rombel", filterRombel.value);
        if (filterStatusBayar && filterStatusBayar.value) url.searchParams.set("status_pembayaran", filterStatusBayar.value);
        if (filterStatusCetak && filterStatusCetak.value) url.searchParams.set("status_cetak", filterStatusCetak.value);
        if (filterReqStatus && filterReqStatus.value) url.searchParams.set("req_status", filterReqStatus.value);
        if (perPageSelect && perPageSelect.value) url.searchParams.set("perPage", perPageSelect.value);
        url.searchParams.delete("page");
        url.searchParams.delete("request_page");
        if (typeof window.refreshLiveTable === "function") {
            window.refreshLiveTable(url.toString());
        } else {
            window.location.href = url.toString();
        }
    }

    if (searchInput) {
        searchInput.addEventListener("input", function () {
            if (clearSearchBtn) {
                clearSearchBtn.classList.toggle("visible", this.value.trim().length > 0);
            }
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                updateSearch(this.value.trim());
            }, 350);
        });

        searchInput.addEventListener("keydown", function (e) {
            if (e.key === "Enter") {
                e.preventDefault();
                clearTimeout(searchTimer);
                updateSearch(this.value.trim());
            }
        });
    }

    if (clearSearchBtn && searchInput) {
        clearSearchBtn.addEventListener("click", function () {
            searchInput.value = "";
            clearSearchBtn.classList.remove("visible");
            updateSearch("");
        });
    }

    // Filter Selects
    const filterRombel = document.getElementById("filterRombel");
    const filterStatusBayar = document.getElementById("filterStatusBayar");
    const filterStatusCetak = document.getElementById("filterStatusCetak");
    const filterReqStatus = document.getElementById("filterReqStatus");
    const perPageSelect = document.getElementById("perPageSelect");

    function applyFilterChange(paramName, value) {
        const url = new URL(window.location.href);
        if (value) {
            url.searchParams.set(paramName, value);
        } else {
            url.searchParams.delete(paramName);
        }
        // Sinkronkan nilai pencarian aktif dari input jika ada
        if (searchInput && searchInput.value.trim()) {
            url.searchParams.set("q", searchInput.value.trim());
        } else {
            url.searchParams.delete("q");
        }
        url.searchParams.delete("page");
        url.searchParams.delete("request_page");
        if (typeof window.refreshLiveTable === "function") {
            window.refreshLiveTable(url.toString());
        } else {
            window.location.href = url.toString();
        }
    }

    if (filterRombel) {
        filterRombel.addEventListener("change", function (e) {
            e.stopImmediatePropagation();
            applyFilterChange("rombel", this.value);
        });
    }

    if (filterStatusBayar) {
        filterStatusBayar.addEventListener("change", function (e) {
            e.stopImmediatePropagation();
            applyFilterChange("status_pembayaran", this.value);
        });
    }

    if (filterStatusCetak) {
        filterStatusCetak.addEventListener("change", function (e) {
            e.stopImmediatePropagation();
            applyFilterChange("status_cetak", this.value);
        });
    }

    if (filterReqStatus) {
        filterReqStatus.addEventListener("change", function (e) {
            e.stopImmediatePropagation();
            applyFilterChange("req_status", this.value);
        });
    }

    if (perPageSelect) {
        perPageSelect.addEventListener("change", function (e) {
            e.stopImmediatePropagation();
            applyFilterChange("perPage", this.value);
        });
    }

    // Delegated Sort Header Handler (AJAX Live Sort for Kartu Pelajar)
    document.addEventListener("click", function (e) {
        const th = e.target.closest(".sortable-th");
        if (!th) return;

        const sortField = th.getAttribute("data-sort");
        if (!sortField) return;

        e.preventDefault();
        e.stopPropagation();

        const url = new URL(window.location.href);
        const currentSort = url.searchParams.get("sort") || "";
        const currentDir = url.searchParams.get("sort_dir") || "asc";

        let newDir = "asc";
        if (currentSort === sortField && currentDir === "asc") {
            newDir = "desc";
        }

        url.searchParams.set("sort", sortField);
        url.searchParams.set("sort_dir", newDir);
        url.searchParams.delete("page");
        url.searchParams.delete("request_page");

        if (typeof window.refreshLiveTable === "function") {
            window.refreshLiveTable(url.toString());
        } else {
            window.location.href = url.toString();
        }
    }, true);

    // =========================================================================
    // 2. Multi-Select & Bulk Actions (Didelegasikan ke kartu-pelajar-bulk.js)
    // =========================================================================

    // =========================================================================
    // 3. Modal Edit / Catat Pembayaran
    // =========================================================================
    const modalEditBayar = document.getElementById("modalEditPembayaran");
    const formEditBayar = document.getElementById("formEditPembayaran");

    window.openEditPembayaran = function (studentJson) {
        if (!modalEditBayar) return;
        const s = typeof studentJson === "string" ? JSON.parse(studentJson) : studentJson;

        document.getElementById("bayarPdId").value = s.peserta_didik_id;
        document.getElementById("bayarPdNama").textContent = s.nama;
        document.getElementById("bayarPdNisn").textContent = s.nisn || "-";
        document.getElementById("bayarPdRombel").textContent = s.nama_rombel || "-";

        // Status bayar
        const isLunas = s.status_pembayaran === "lunas";
        document.querySelector(`input[name="status_pembayaran"][value="${isLunas ? 'lunas' : 'belum_bayar'}"]`).checked = true;

        document.getElementById("bayarNominal").value = s.nominal || 25000;
        document.getElementById("bayarMetode").value = s.metode_pembayaran || "tunai";
        document.getElementById("bayarTanggal").value = s.tanggal_bayar ? s.tanggal_bayar.substring(0, 10) : new Date().toISOString().substring(0, 10);
        document.getElementById("bayarStatusCetak").value = s.status_cetak || "belum_cetak";
        document.getElementById("bayarNomorWa").value = s.nomor_wa || s.nomor_telepon_seluler || s.nomor_telepon_rumah || "";
        document.getElementById("bayarCatatan").value = s.catatan || "";

        toggleBayarDetailFields(isLunas);

        modalEditBayar.style.display = "flex";
        document.body.style.overflow = "hidden";
    };

    window.closeEditPembayaran = function () {
        if (!modalEditBayar) return;
        modalEditBayar.style.display = "none";
        document.body.style.overflow = "";
    };

    function toggleBayarDetailFields(isLunas) {
        const wrap = document.getElementById("bayarDetailFieldsWrap");
        if (wrap) {
            wrap.style.display = isLunas ? "block" : "none";
        }
    }

    document.querySelectorAll('input[name="status_pembayaran"]').forEach(r => {
        r.addEventListener("change", function () {
            toggleBayarDetailFields(this.value === "lunas");
        });
    });

    if (formEditBayar) {
        formEditBayar.addEventListener("submit", async function (e) {
            e.preventDefault();
            e.stopPropagation();
            const btnSubmit = document.getElementById("btnSubmitPembayaran");
            const originalText = btnSubmit.innerHTML;
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Menyimpan...';

            const formData = new FormData(formEditBayar);
            const payload = Object.fromEntries(formData.entries());
            const autoKirimWa = document.getElementById("chkKirimWaAuto")?.checked;

            try {
                const res = await fetch("/dashboard/kartu-pelajar/pembayaran", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": csrfToken,
                        Accept: "application/json",
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = originalText;

                if (res.ok && data.success) {
                    closeEditPembayaran();

                    if (autoKirimWa && data.wa_url) {
                        window.SAE.alert("Catatan pembayaran berhasil disimpan. Membuka WhatsApp untuk mengirimkan rincian & QR Code...", "Data Disimpan!", 'success').then(() => {
                            window.open(data.wa_url, "_blank");
                            if (typeof window.refreshLiveTable === "function") {
                                window.refreshLiveTable(window.location.href);
                            } else {
                                window.location.reload();
                            }
                        });
                    } else {
                        Swal.fire({
                            icon: "success",
                            title: "Berhasil Disimpan!",
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false,
                        }).then(() => {
                            if (typeof window.refreshLiveTable === "function") {
                                window.refreshLiveTable(window.location.href);
                            } else {
                                window.location.reload();
                            }
                        });
                    }
                } else {
                    Swal.fire("Gagal", data.message || "Terjadi kesalahan.", "error");
                }
            } catch (err) {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = originalText;
                Swal.fire("Error", "Gagal menghubungi server.", "error");
            }
        });
    }

    // =========================================================================
    // 4. Quick Toggle Status Cetak
    // =========================================================================
    window.toggleStatusCetak = async function (pdId, btnEl) {
        if (!pdId) return;

        try {
            const res = await fetch("/dashboard/kartu-pelajar/toggle-cetak", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    Accept: "application/json",
                },
                body: JSON.stringify({ peserta_didik_id: pdId }),
            });
            const data = await res.json();

            if (res.ok && data.success) {
                if (window.SAE && typeof window.SAE.toast === "function") {
                    window.SAE.toast(data.message, "success");
                }
                if (typeof window.refreshLiveTable === "function") {
                    window.refreshLiveTable(window.location.href);
                } else {
                    window.location.reload();
                }
            } else {
                Swal.fire("Error", data.message || "Gagal mengubah status.", "error");
            }
        } catch (err) {
            Swal.fire("Error", "Gagal menghubungi server.", "error");
        }
    };

    // =========================================================================
    // 5. Modal Kirim WhatsApp & QR Code
    // =========================================================================
    const modalWa = document.getElementById("modalKirimWa");
    let currentWaNisn = null;
    let currentWaPdId = null;

    window.openModalWa = async function (nisn) {
        if (!modalWa) return;
        currentWaNisn = nisn;

        const loading = document.getElementById("waModalLoading");
        const body = document.getElementById("waModalBody");
        if (loading) loading.style.display = "block";
        if (body) body.style.display = "none";

        modalWa.style.display = "flex";
        document.body.style.overflow = "hidden";

        try {
            const res = await fetch(`/dashboard/kartu-pelajar/wa-data/${encodeURIComponent(nisn)}`, {
                headers: { Accept: "application/json" },
            });
            const data = await res.json();

            if (loading) loading.style.display = "none";
            if (body) body.style.display = "block";

            if (!res.ok || !data.success) {
                Swal.fire("Gagal", data.message || "Data siswa tidak ditemukan.", "error");
                closeModalWa();
                return;
            }

            currentWaPdId = data.siswa.peserta_didik_id;
            document.getElementById("waTargetNama").textContent = data.siswa.nama;
            document.getElementById("waTargetNisn").textContent = data.siswa.nisn;
            document.getElementById("waTargetRombel").textContent = data.siswa.rombel || "-";

            const inputPhone = document.getElementById("waInputPhone");
            if (inputPhone) {
                inputPhone.value = data.siswa.phone_clean || data.siswa.phone_raw || "";
            }

            const txtPesan = document.getElementById("waTextPesan");
            if (txtPesan) {
                txtPesan.value = data.message;
            }

            const qrContainer = document.getElementById("waQrSvgContainer");
            if (qrContainer && data.qr_svg) {
                qrContainer.innerHTML = data.qr_svg;
            }

            const linkVerify = document.getElementById("waVerifyLinkText");
            if (linkVerify) {
                linkVerify.textContent = data.verify_url;
                linkVerify.href = data.verify_url;
            }
        } catch (err) {
            if (loading) loading.style.display = "none";
            Swal.fire("Error", "Gagal memuat data WhatsApp siswa.", "error");
            closeModalWa();
        }
    };

    window.closeModalWa = function () {
        if (!modalWa) return;
        modalWa.style.display = "none";
        document.body.style.overflow = "";
    };

    window.kirimPesanWaSekarang = async function () {
        const inputPhone = document.getElementById("waInputPhone");
        const txtPesan = document.getElementById("waTextPesan");

        const rawPhone = inputPhone ? inputPhone.value.trim() : "";
        const message = txtPesan ? txtPesan.value.trim() : "";

        if (!rawPhone) {
            Swal.fire("Nomor WhatsApp Kosong", "Silakan masukkan nomor WhatsApp tujuan.", "warning");
            if (inputPhone) inputPhone.focus();
            return;
        }

        // Format clean phone
        let cleanPhone = rawPhone.replace(/[^0-9]/g, "");
        if (cleanPhone.startsWith("0")) {
            cleanPhone = "62" + cleanPhone.substring(1);
        } else if (cleanPhone.startsWith("8")) {
            cleanPhone = "62" + cleanPhone;
        }

        // Catat pengiriman log ke backend via AJAX
        if (currentWaPdId) {
            fetch("/dashboard/kartu-pelajar/log-wa", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    Accept: "application/json",
                },
                body: JSON.stringify({
                    peserta_didik_id: currentWaPdId,
                    nomor_wa: cleanPhone,
                }),
            }).catch(() => {});
        }

        const waUrl = "https://wa.me/" + cleanPhone + "?text=" + encodeURIComponent(message);
        window.open(waUrl, "_blank");
        closeModalWa();

        if (window.SAE && typeof window.SAE.toast === "function") {
            window.SAE.toast("Membuka WhatsApp untuk mengirim pesan...", "success");
        }
    };

    window.salinTeksPesanWa = function () {
        const txtPesan = document.getElementById("waTextPesan");
        if (!txtPesan) return;
        navigator.clipboard.writeText(txtPesan.value).then(() => {
            if (window.SAE && typeof window.SAE.toast === "function") {
                window.SAE.toast("Teks pesan WhatsApp berhasil disalin!", "success");
            } else if (window.Swal) {
                window.SAE.alert("Teks pesan WhatsApp berhasil disalin ke clipboard.", "Tersalin!", 'success');
            }
        });
    };

    window.confirmResetWaTemplate = function (btn) {
        const doReset = () => {
            const form = btn ? btn.closest("form") : document.getElementById("formTemplateWa");
            if (!form) return;
            const input = document.createElement("input");
            input.type = "hidden";
            input.name = "reset_template";
            input.value = "1";
            form.appendChild(input);
            form.submit();
        };

        if (window.Swal) {
            window.SAE.confirm("Format pesan WhatsApp akan dikembalikan ke template bawaan sistem.", "Reset Template WhatsApp?", 'warning', "Ya, Reset ke Default", "Batal").then((result) => {
                if (result) {
                    doReset();
                }
            });
        } else {
            doReset();
        }
    };

    window.unduhQrCodeSvg = function () {
        if (!currentWaNisn) return;
        window.location.href = `/dashboard/kartu-pelajar/qrcode-svg/${encodeURIComponent(currentWaNisn)}`;
    };

    // =========================================================================
    // 6. Modal Klaim Garansi Kartu Pelajar (1x Ganti Kartu Full, 3x Stiker)
    // =========================================================================
    const modalGaransi = document.getElementById("modalKlaimGaransi");
    const formGaransi = document.getElementById("formKlaimGaransi");

    window.openKlaimGaransi = function (pdId, nama, nisn, rombel, klaimKartu, klaimStiker, kuotaKartu, kuotaStiker, isCetak) {
        if (!modalGaransi) return;

        document.getElementById("garansiPdId").value = pdId;
        document.getElementById("garansiPdNama").textContent = nama;
        document.getElementById("garansiPdNisn").textContent = nisn || "-";
        document.getElementById("garansiPdRombel").textContent = rombel || "-";

        const isCetakBool = Boolean(parseInt(isCetak));
        const sisaKartu = Math.max(0, kuotaKartu - klaimKartu);
        const sisaStiker = Math.max(0, kuotaStiker - klaimStiker);

        const bannerActive = document.getElementById("garansiActiveNotice");
        const bannerNotActive = document.getElementById("garansiNotActiveNotice");
        const btnSubmit = document.getElementById("btnSubmitGaransi");

        const badgeKartu = document.getElementById("garansiSisaKartu");
        const badgeStiker = document.getElementById("garansiSisaStiker");
        const optKartu = document.getElementById("optGaransiKartu");
        const optStiker = document.getElementById("optGaransiStiker");
        const alasanInput = document.getElementById("garansiAlasan");

        if (isCetakBool) {
            if (bannerActive) bannerActive.style.display = "flex";
            if (bannerNotActive) bannerNotActive.style.display = "none";

            if (badgeKartu) badgeKartu.textContent = `${sisaKartu} dari ${kuotaKartu} kali`;
            if (badgeStiker) badgeStiker.textContent = `${sisaStiker} dari ${kuotaStiker} kali`;

            if (optKartu) {
                optKartu.disabled = sisaKartu <= 0;
                if (sisaKartu > 0) optKartu.checked = true;
                else optKartu.checked = false;
            }
            if (optStiker) {
                optStiker.disabled = sisaStiker <= 0;
                if (sisaKartu <= 0 && sisaStiker > 0) optStiker.checked = true;
                else if (sisaStiker <= 0) optStiker.checked = false;
            }

            if (alasanInput) {
                alasanInput.disabled = false;
                alasanInput.value = "";
            }

            if (btnSubmit) {
                if (sisaKartu <= 0 && sisaStiker <= 0) {
                    btnSubmit.disabled = true;
                    btnSubmit.innerHTML = '<i class="fas fa-ban me-1"></i> Kuota Garansi Habis';
                } else {
                    btnSubmit.disabled = false;
                    btnSubmit.innerHTML = '<i class="fas fa-check me-1"></i> Simpan Klaim Garansi';
                }
            }
        } else {
            // Belum Dicetak: Garansi belum aktif
            if (bannerActive) bannerActive.style.display = "none";
            if (bannerNotActive) bannerNotActive.style.display = "flex";

            if (badgeKartu) badgeKartu.textContent = `0 dari ${kuotaKartu} kali (Belum Aktif)`;
            if (badgeStiker) badgeStiker.textContent = `0 dari ${kuotaStiker} kali (Belum Aktif)`;

            if (optKartu) {
                optKartu.disabled = true;
                optKartu.checked = false;
            }
            if (optStiker) {
                optStiker.disabled = true;
                optStiker.checked = false;
            }

            if (alasanInput) {
                alasanInput.disabled = true;
                alasanInput.value = "";
            }

            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.innerHTML = '<i class="fas fa-lock me-1"></i> Garansi Belum Berlaku';
            }
        }

        modalGaransi.style.display = "flex";
        document.body.style.overflow = "hidden";
    };

    window.closeKlaimGaransi = function () {
        if (!modalGaransi) return;
        modalGaransi.style.display = "none";
        document.body.style.overflow = "";
    };

    if (formGaransi) {
        formGaransi.addEventListener("submit", async function (e) {
            e.preventDefault();
            e.stopPropagation();
            const btnSubmit = document.getElementById("btnSubmitGaransi");
            const originalText = btnSubmit.innerHTML;
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Memproses...';

            const formData = new FormData(formGaransi);
            const payload = Object.fromEntries(formData.entries());

            try {
                const res = await fetch("/dashboard/kartu-pelajar/klaim-garansi", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": csrfToken,
                        Accept: "application/json",
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = originalText;

                if (res.ok && data.success) {
                    closeKlaimGaransi();
                    Swal.fire({
                        icon: "success",
                        title: "Klaim Berhasil Dicatat!",
                        text: data.message,
                        timer: 1800,
                        showConfirmButton: false,
                    }).then(() => {
                        if (typeof window.refreshLiveTable === "function") {
                            window.refreshLiveTable(window.location.href);
                        } else {
                            window.location.reload();
                        }
                    });
                } else {
                    Swal.fire("Klaim Ditolak", data.message || "Gagal mencatat klaim garansi.", "error");
                }
            } catch (err) {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = originalText;
                Swal.fire("Error", "Gagal menghubungi server.", "error");
            }
        });
    }

    // =========================================================================
    // 7. Tab 3 WhatsApp Template Live Preview & Tag Chips
    // =========================================================================
    const templateWaTextarea = document.getElementById("templateWaTextarea");
    const waLivePreviewContent = document.getElementById("waLivePreviewContent");

    function updateTemplateWaPreview() {
        if (!templateWaTextarea || !waLivePreviewContent) return;
        let val = templateWaTextarea.value;
        val = val
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/\*(.*?)\*/g, "<strong>$1</strong>")
            .replace(/_(.*?)_/g, "<em>$1</em>")
            .replace(/~(.*?)~/g, "<del>$1</del>")
            .replace(/\n/g, "<br>");
        waLivePreviewContent.innerHTML = val;
    }

    if (templateWaTextarea && waLivePreviewContent) {
        templateWaTextarea.addEventListener("input", updateTemplateWaPreview);
        updateTemplateWaPreview();
    }

    // =========================================================================
    // 8. Verifikasi Bukti Pembayaran & Foto Usulan Portal Peserta Didik
    //    - Setujui: 1x klik langsung diproses tanpa catatan/alasan.
    //    - Tolak: konfirmasi singkat tanpa isian alasan.
    //    - Foto usulan: review di modal + unduh otomatis setelah disetujui.
    // =========================================================================
    var kpReviewFotoModal = document.getElementById("modalReviewFotoUsulan");

    // Simpan label awal tombol modal agar selalu bisa dipulihkan setelah proses.
    document
        .querySelectorAll(
            "#modalReviewFotoUsulan .js-kp-verif-foto, #modalReviewBuktiPembayaran .js-kp-verif-pembayaran",
        )
        .forEach(function (btn) {
            btn.dataset.defaultHtml = btn.innerHTML;
        });

    function kpResetVerifyButton(btn) {
        if (!btn) return;
        btn.disabled = false;
        if (btn.dataset.defaultHtml) btn.innerHTML = btn.dataset.defaultHtml;
    }

    function kpCloseReviewFotoModal() {
        if (!kpReviewFotoModal) return;
        kpReviewFotoModal.style.display = "none";
        var reviewImg = document.getElementById("kpReviewFotoImg");
        if (reviewImg) {
            reviewImg.removeAttribute("src");
            reviewImg.style.display = "none";
        }
    }

    function kpTriggerDownload(url) {
        if (!url) return;
        var link = document.createElement("a");
        link.href = url;
        link.setAttribute("download", "");
        link.setAttribute("rel", "noopener");
        link.style.display = "none";
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    function kpOpenReviewFotoModal(opener) {
        if (!kpReviewFotoModal || !opener) return;

        var status = opener.getAttribute("data-status") || "tidak_ada";
        var namaEl = document.getElementById("kpReviewFotoNama");
        var nisnEl = document.getElementById("kpReviewFotoNisn");
        var statusEl = document.getElementById("kpReviewFotoStatus");
        var catatanEl = document.getElementById("kpReviewFotoCatatan");
        var imgEl = document.getElementById("kpReviewFotoImg");
        var actionsEl = document.getElementById("kpReviewFotoActions");
        var approveBtn = kpReviewFotoModal.querySelector('.js-kp-verif-foto[data-keputusan="disetujui"]');
        var rejectBtn = kpReviewFotoModal.querySelector('.js-kp-verif-foto[data-keputusan="ditolak"]');
        var verifyUrl = opener.getAttribute("data-url") || "";

        var nisnVal = opener.getAttribute("data-nisn") || "";
        if (namaEl) namaEl.textContent = opener.getAttribute("data-nama") || "-";
        if (nisnEl) {
            nisnEl.textContent = nisnVal || "-";
            nisnEl.setAttribute("data-copy", nisnVal);
        }
        if (statusEl) statusEl.textContent = opener.getAttribute("data-status-label") || status;
        if (catatanEl) {
            var note = opener.getAttribute("data-catatan") || "";
            catatanEl.textContent = note ? "Catatan: " + note : "";
        }
        if (imgEl) {
            var fotoUrl = opener.getAttribute("data-foto-url") || "";
            if (fotoUrl) {
                imgEl.src = fotoUrl;
                imgEl.style.display = "block";
            } else {
                imgEl.removeAttribute("src");
                imgEl.style.display = "none";
            }
        }
        if (approveBtn) {
            kpResetVerifyButton(approveBtn);
            approveBtn.setAttribute("data-url", verifyUrl);
            approveBtn.setAttribute("data-nisn", opener.getAttribute("data-nisn") || "");
        }
        if (rejectBtn) {
            kpResetVerifyButton(rejectBtn);
            rejectBtn.setAttribute("data-url", verifyUrl);
        }
        if (actionsEl) {
            actionsEl.style.display = status === "menunggu" ? "flex" : "none";
        }

        kpReviewFotoModal.style.display = "flex";
    }

    var kpReviewBuktiModal = document.getElementById("modalReviewBuktiPembayaran");

    function kpCloseReviewBuktiModal() {
        if (!kpReviewBuktiModal) return;
        kpReviewBuktiModal.style.display = "none";
        var buktiImg = document.getElementById("kpReviewBuktiImg");
        if (buktiImg) {
            buktiImg.removeAttribute("src");
            buktiImg.style.display = "none";
        }
        var buktiPdf = document.getElementById("kpReviewBuktiPdf");
        if (buktiPdf) {
            buktiPdf.removeAttribute("src");
            buktiPdf.style.display = "none";
        }
        var openTab = document.getElementById("kpReviewBuktiOpenTab");
        if (openTab) {
            openTab.setAttribute("href", "#");
            openTab.style.display = "none";
        }
    }

    function kpOpenReviewBuktiModal(opener) {
        if (!kpReviewBuktiModal || !opener) return;

        var status = opener.getAttribute("data-status") || "belum_upload";
        var namaEl = document.getElementById("kpReviewBuktiNama");
        var nisnEl = document.getElementById("kpReviewBuktiNisn");
        var statusEl = document.getElementById("kpReviewBuktiStatus");
        var metodeEl = document.getElementById("kpReviewBuktiMetode");
        var catatanEl = document.getElementById("kpReviewBuktiCatatan");
        var imgEl = document.getElementById("kpReviewBuktiImg");
        var pdfEl = document.getElementById("kpReviewBuktiPdf");
        var openTabEl = document.getElementById("kpReviewBuktiOpenTab");
        var actionsEl = document.getElementById("kpReviewBuktiActions");
        var approveBtn = kpReviewBuktiModal.querySelector('.js-kp-verif-pembayaran[data-keputusan="disetujui"]');
        var rejectBtn = kpReviewBuktiModal.querySelector('.js-kp-verif-pembayaran[data-keputusan="ditolak"]');
        var verifyUrl = opener.getAttribute("data-url") || "";
        var buktiUrl = opener.getAttribute("data-bukti-url") || "";

        var nisnVal = opener.getAttribute("data-nisn") || "";
        if (namaEl) namaEl.textContent = opener.getAttribute("data-nama") || "-";
        if (nisnEl) {
            nisnEl.textContent = nisnVal || "-";
            nisnEl.setAttribute("data-copy", nisnVal);
        }
        if (statusEl) statusEl.textContent = opener.getAttribute("data-status-label") || status;
        if (metodeEl) {
            var metode = opener.getAttribute("data-metode") || "-";
            var metodeDetail = opener.getAttribute("data-metode-detail") || "";
            metodeEl.textContent = "Metode: " + metode + (metodeDetail ? " (" + metodeDetail + ")" : "");
        }
        if (catatanEl) {
            var note = opener.getAttribute("data-catatan") || "";
            catatanEl.textContent = note ? "Catatan: " + note : "";
        }

        var isPdf = /\.pdf(\?|#|$)/i.test(buktiUrl);
        if (imgEl) {
            if (buktiUrl && !isPdf) {
                imgEl.src = buktiUrl;
                imgEl.style.display = "block";
            } else {
                imgEl.removeAttribute("src");
                imgEl.style.display = "none";
            }
        }
        if (pdfEl) {
            if (buktiUrl && isPdf) {
                pdfEl.src = buktiUrl;
                pdfEl.style.display = "block";
            } else {
                pdfEl.removeAttribute("src");
                pdfEl.style.display = "none";
            }
        }
        if (openTabEl) {
            if (buktiUrl && isPdf) {
                openTabEl.setAttribute("href", buktiUrl);
                openTabEl.style.display = "inline-flex";
            } else {
                openTabEl.setAttribute("href", "#");
                openTabEl.style.display = "none";
            }
        }
        if (approveBtn) {
            kpResetVerifyButton(approveBtn);
            approveBtn.setAttribute("data-url", verifyUrl);
        }
        if (rejectBtn) {
            kpResetVerifyButton(rejectBtn);
            rejectBtn.setAttribute("data-url", verifyUrl);
        }
        if (actionsEl) {
            actionsEl.style.display = status === "menunggu" ? "flex" : "none";
        }

        kpReviewBuktiModal.style.display = "flex";
    }

    document.addEventListener("click", function (e) {
        var opener = e.target.closest(".js-kp-open-foto-review");
        if (opener) {
            e.preventDefault();
            kpOpenReviewFotoModal(opener);
            return;
        }
        var buktiOpener = e.target.closest(".js-kp-open-bukti-review");
        if (buktiOpener) {
            e.preventDefault();
            kpOpenReviewBuktiModal(buktiOpener);
            return;
        }
        if (e.target.closest(".js-kp-close-foto-review")) {
            e.preventDefault();
            kpCloseReviewFotoModal();
            return;
        }
        if (e.target.closest(".js-kp-close-bukti-review")) {
            e.preventDefault();
            kpCloseReviewBuktiModal();
            return;
        }
        if (kpReviewFotoModal && e.target === kpReviewFotoModal) {
            kpCloseReviewFotoModal();
        }
        if (kpReviewBuktiModal && e.target === kpReviewBuktiModal) {
            kpCloseReviewBuktiModal();
        }
    });

    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") {
            kpCloseReviewFotoModal();
            kpCloseReviewBuktiModal();
        }
    });

    document.addEventListener("click", async function (e) {
        var btnPay = e.target.closest(".js-kp-verif-pembayaran");
        var btnFoto = e.target.closest(".js-kp-verif-foto");
        var btn = btnPay || btnFoto;
        if (!btn) return;

        e.preventDefault();
        var url = btn.getAttribute("data-url");
        var keputusan = btn.getAttribute("data-keputusan") || "disetujui";
        if (!url) return;

        var isFoto = !!btnFoto;
        var isSetuju = keputusan === "disetujui";

        // Setujui cukup 1x klik: tanpa dialog dan tanpa catatan.
        if (!isSetuju) {
            var confirmResult = await Swal.fire({
                icon: "warning",
                title: isFoto ? "Tolak Foto Usulan?" : "Tolak Bukti Pembayaran?",
                text: isFoto
                    ? "Foto usulan ditolak dan foto resmi peserta didik tidak berubah."
                    : "Bukti pembayaran ditolak. Request terkait akan ditolak.",
                showCancelButton: true,
                confirmButtonText: "Ya, Tolak",
                cancelButtonText: "Batal",
                confirmButtonColor: "#ef4444",
                reverseButtons: true,
            });
            if (!confirmResult.isConfirmed) return;
        }

        var originalHtml = btn.innerHTML;
        try {
            var csrfMeta = document.querySelector('meta[name="csrf-token"]');
            var csrfToken = csrfMeta ? csrfMeta.getAttribute("content") : "";

            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Memproses...';

            var res = await fetch(url, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                body: JSON.stringify({
                    keputusan: keputusan,
                }),
            });

            var data = {};
            try {
                data = await res.json();
            } catch (parseErr) {
                data = {};
            }

            if (res.ok && data.success) {
                if (window.SAE && typeof window.SAE.toast === "function") {
                    window.SAE.toast(data.message || "Verifikasi berhasil disimpan.", "success");
                }

                // Pulihkan state tombol modal sebelum ditutup. Tanpa ini tombol
                // tetap disabled + berlabel "Memproses..." dan review berikutnya
                // terlihat loading terus.
                btn.disabled = false;
                btn.innerHTML = btn.dataset.defaultHtml || originalHtml;

                if (isFoto) {
                    kpCloseReviewFotoModal();
                } else {
                    kpCloseReviewBuktiModal();
                }

                if (isFoto && isSetuju) {
                    var downloadUrl = (data.data && data.data.download_url) || "";
                    if (downloadUrl) kpTriggerDownload(downloadUrl);
                }

                if (typeof window.refreshLiveTable === "function") {
                    window.refreshLiveTable(window.location.href);
                } else {
                    window.location.reload();
                }
            } else {
                var errorMsg = data.message || "Verifikasi gagal diproses.";
                if (data.errors) {
                    var firstKey = Object.keys(data.errors)[0];
                    if (firstKey && data.errors[firstKey] && data.errors[firstKey][0]) {
                        errorMsg = data.errors[firstKey][0];
                    }
                }
                btn.disabled = false;
                btn.innerHTML = originalHtml;
                Swal.fire("Gagal", errorMsg, "error");
            }
        } catch (err) {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            Swal.fire("Error", "Gagal menghubungi server.", "error");
        }
    });

    document.querySelectorAll(".btn-wa-tag-chip").forEach(chip => {
        chip.addEventListener("click", function () {
            const tag = this.getAttribute("data-tag");
            if (!templateWaTextarea || !tag) return;
            const start = templateWaTextarea.selectionStart;
            const end = templateWaTextarea.selectionEnd;
            const text = templateWaTextarea.value;
            templateWaTextarea.value = text.substring(0, start) + tag + text.substring(end);
            templateWaTextarea.focus();
            templateWaTextarea.selectionStart = templateWaTextarea.selectionEnd = start + tag.length;
            updateTemplateWaPreview();
        });
    });

});
