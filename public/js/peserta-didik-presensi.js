/**
 * Modul Riwayat Presensi Peserta Didik (SAE)
 * Standar Resmi: Interaksi Toolbar Filter Periode, Auto Submit, Modal Snapshot
 */
document.addEventListener("DOMContentLoaded", function () {
    const formFilterPresensi = document.getElementById("formFilterPresensi");
    const filterPeriodeTipe = document.getElementById("filterPeriodeTipe");
    const filterWrapBulan = document.getElementById("filterWrapBulan");
    const filterWrapSemester = document.getElementById("filterWrapSemester");
    const filterWrapTa = document.getElementById("filterWrapTa");

    const filterBulan = document.getElementById("filterBulan");
    const filterTahun = document.getElementById("filterTahun");
    const filterSemester = document.getElementById("filterSemester");
    const filterTa = document.getElementById("filterTa");
    const perPageSelect = document.getElementById("perPageSelect");

    // 1. Toggle Periode Filter & Auto-Submit saat filter diganti
    if (filterPeriodeTipe) {
        filterPeriodeTipe.addEventListener("change", function () {
            const val = this.value;
            if (filterWrapBulan) {
                filterWrapBulan.style.display = val === "bulan" ? "inline-flex" : "none";
            }
            if (filterWrapSemester) {
                filterWrapSemester.style.display = val === "semester" ? "inline-flex" : "none";
            }
            if (filterWrapTa) {
                filterWrapTa.style.display = val !== "bulan" ? "inline-flex" : "none";
            }
            if (formFilterPresensi) formFilterPresensi.submit();
        });
    }

    // Auto submit dropdown perubahan
    [filterBulan, filterTahun, filterSemester, filterTa, perPageSelect].forEach((el) => {
        if (el && formFilterPresensi) {
            el.addEventListener("change", function () {
                formFilterPresensi.submit();
            });
        }
    });

    // 2. Live Search Box (Debounce 450ms & Clear Button)
    const searchInput = document.getElementById("liveSearchInput");
    const clearSearchBtn = document.getElementById("clearSearch");
    let searchDebounce = null;

    if (searchInput) {
        searchInput.addEventListener("input", function () {
            if (clearSearchBtn) {
                if (this.value.trim()) {
                    clearSearchBtn.classList.add("visible");
                } else {
                    clearSearchBtn.classList.remove("visible");
                }
            }
            clearTimeout(searchDebounce);
            searchDebounce = setTimeout(() => {
                if (formFilterPresensi) formFilterPresensi.submit();
            }, 450);
        });
    }

    if (clearSearchBtn && searchInput) {
        clearSearchBtn.addEventListener("click", function () {
            searchInput.value = "";
            clearSearchBtn.classList.remove("visible");
            if (formFilterPresensi) formFilterPresensi.submit();
        });
    }

    // 3. Modal View Snapshot Kamera Gerbang
    const modalSnapshot = document.getElementById("modalSnapshotSaya");
    const imgSnapshot = document.getElementById("imgSnapshotSaya");
    const captionSnapshot = document.getElementById("snapshotSayaCaption");
    const btnCloseSnapshot = document.getElementById("btnCloseSnapshotSaya");
    const errSnapshot = document.getElementById("snapshotSayaError");
    const linkSnapshot = document.getElementById("linkSnapshotSaya");

    function showSnapshot(url, caption) {
        if (!modalSnapshot || !url) return;
        if (captionSnapshot) captionSnapshot.textContent = caption || "Foto Bukti Presensi";
        if (linkSnapshot) linkSnapshot.href = url;
        if (errSnapshot) errSnapshot.style.display = "none";
        if (imgSnapshot) {
            imgSnapshot.style.display = "none";
            imgSnapshot.onload = function () {
                imgSnapshot.style.display = "block";
                if (errSnapshot) errSnapshot.style.display = "none";
            };
            imgSnapshot.onerror = function () {
                imgSnapshot.style.display = "none";
                if (errSnapshot) errSnapshot.style.display = "block";
            };
            imgSnapshot.src = url;
        }
        modalSnapshot.style.display = "flex";
    }

    // Delegasi klik: tetap jalan walau tombol snapshot dirender ulang.
    document.addEventListener("click", function (e) {
        const btn = e.target.closest(".btn-view-snapshot");
        if (!btn) return;
        // Biarkan membuka tab baru bila pengguna menekan Ctrl/Cmd/Shift.
        if (btn.tagName === "A" && (e.ctrlKey || e.metaKey || e.shiftKey)) return;
        e.preventDefault();
        showSnapshot(
            btn.getAttribute("data-url"),
            btn.getAttribute("data-title") || btn.getAttribute("data-caption"),
        );
    });

    function closeSnapshotModal() {
        if (modalSnapshot) modalSnapshot.style.display = "none";
    }

    if (btnCloseSnapshot) {
        btnCloseSnapshot.addEventListener("click", closeSnapshotModal);
    }

    if (modalSnapshot) {
        modalSnapshot.addEventListener("click", function (e) {
            if (e.target === modalSnapshot) closeSnapshotModal();
        });
    }

    // 4. ESC key modal closer
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") {
            if (modalSnapshot && modalSnapshot.style.display !== "none") {
                closeSnapshotModal();
            }
        }
    });
});
