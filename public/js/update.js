/**
 * Update Sistem - Frontend JS
 * Dipisahkan dari blade untuk pemisahan frontend/backend.
 */
document.addEventListener("DOMContentLoaded", () => {
    const btnCheck = document.getElementById("btnCheckUpdate");
    const btnRun = document.getElementById("btnRunUpdate");
    const checkIcon = document.getElementById("checkIcon");
    const logBox = document.getElementById("updateLogBox");
    const updateBanner = document.getElementById("updateBanner");
    const bannerTitle = document.getElementById("bannerTitle");
    const bannerDesc = document.getElementById("bannerDesc");
    const pendingMigCount = document.getElementById("pendingMigCount");
    const statusBadge = document.getElementById("statusBadge");
    const lastUpdateText = document.getElementById("lastUpdateText");
    const migrationList = document.getElementById("migrationList");
    const migUl = document.getElementById("migUl");

    function formatDateTime(str) {
        if (!str) return "Belum Ada";
        try {
            const d = new Date(str.replace(/-/g, "/"));
            if (!isNaN(d.getTime())) {
                const pad = (n) => String(n).padStart(2, "0");
                return `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
            }
        } catch (_) {}
        return str;
    }

    function appendLog(text, color = "#94a3b8") {
        if (!logBox) return;
        const line = document.createElement("div");
        line.style.color = color;
        line.style.marginBottom = "4px";
        line.style.wordBreak = "break-all";
        const time = new Date().toLocaleTimeString("id-ID");
        line.textContent = `[${time}] ${text}`;
        logBox.appendChild(line);
        logBox.scrollTop = logBox.scrollHeight;
    }

    function getThemeColors() {
        const isLight =
            document.documentElement.getAttribute("data-theme") === "light";
        return {
            background: isLight ? "#ffffff" : "#0f172a",
            color: isLight ? "#0f172a" : "#f8fafc",
        };
    }

    const btnPull = document.getElementById("btnPullRule");
    if (btnPull) {
        btnPull.addEventListener("click", async () => {
            appendLog("Menguji koneksi ke pusat (sae-core)...", "#38bdf8");
            try {
                const token = getCsrfToken();
                const res = await fetch("/dashboard/update/pull-core-rule", {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": token,
                        "X-XSRF-TOKEN": token,
                        Accept: "application/json",
                    },
                });
                const json = await res.json();
                const d = json.data || {};
                appendLog(
                    `Pusat: ${d.core_url || "-"} | NPSN: ${d.npsn || "-"} | terhubung: ${d.reachable ? "ya" : "tidak"} | kunci terpasang: ${d.install_key_set ? "ya" : "tidak"}`,
                    "#e2e8f0",
                );
                if (d.reachable) {
                    appendLog(
                        `Iklan donasi: ${d.show_ads ? "tampil" : "tidak"} | sekolah: ${d.is_donor ? "donatur" : "belum"} | pembaruan: ${d.update_enabled ? "diizinkan" : "dimatikan"}`,
                        "#4ade80",
                    );
                    if (window.SAE && window.SAE.toast) window.SAE.toast("Terhubung ke pusat sae-core.", "success");
                } else {
                    appendLog(
                        `Tak terhubung ke pusat${d.error ? " — " + d.error : ""}. Periksa Alamat Pusat & kunci di Identitas Sekolah.`,
                        "#f87171",
                    );
                    if (window.SAE && window.SAE.toast) window.SAE.toast("Gagal menghubungi pusat.", "danger");
                }
            } catch (err) {
                appendLog("Error menghubungi pusat: " + err.message, "#f87171");
            }
        });
    }

    function getCsrfToken() {
        const meta = document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute("content");
        if (meta) return meta;
        const cookie = document.cookie
            .split("; ")
            .find((r) => r.startsWith("XSRF-TOKEN="));
        return cookie ? decodeURIComponent(cookie.split("=")[1]) : "";
    }

    async function runUpdateCheck(manual) {
        checkIcon.classList.add("fa-spin");
        if (manual) appendLog("Memeriksa update sistem...", "#94a3b8");
        try {
            const res = await fetch("/dashboard/update/check?fresh=1");
            const data = await res.json();
            if (data.status === "success") {
                const s = data.data;
                if (pendingMigCount) pendingMigCount.textContent = s.pending_migrations.length;
                if (s.last_update_at) {
                    lastUpdateText.title = "Riwayat Update Terakhir: " + s.last_update_at;
                    lastUpdateText.textContent = formatDateTime(s.last_update_at);
                }

                if (s.pending_migrations.length > 0) {
                    migUl.innerHTML = s.pending_migrations
                        .map((m) => `<li><code>${m}</code></li>`)
                        .join("");
                    migrationList.classList.remove("hidden");
                } else {
                    migrationList.classList.add("hidden");
                }

                if (s.updates_available) {
                    bannerTitle.textContent = "Pembaruan Tersedia!";
                    bannerDesc.textContent =
                        "Ditemukan file kode atau migrasi database baru yang siap dipasang.";
                    updateBanner.style.background = "rgba(245, 158, 11, 0.1)";
                    updateBanner.style.borderColor = "rgba(245, 158, 11, 0.3)";
                    statusBadge.className = "badge badge-warning";
                    statusBadge.textContent = "Pembaruan Siap";
                    btnRun.classList.remove("hidden");
                    btnRun.style.display = "inline-flex";
                    if (manual) appendLog("Pembaruan terdeteksi!", "#fbbf24");
                } else {
                    bannerTitle.textContent = "Sistem Sudah yang Terbaru";
                    bannerDesc.textContent =
                        "Semua file kode dan struktur database sudah dalam kondisi prima.";
                    updateBanner.style.background = "rgba(16, 185, 129, 0.1)";
                    updateBanner.style.borderColor = "rgba(16, 185, 129, 0.3)";
                    statusBadge.className = "badge badge-primary";
                    statusBadge.textContent = "Versi Terkini";
                    btnRun.classList.add("hidden");
                    btnRun.style.display = "none";
                    if (manual) appendLog("Sistem dalam versi terbaru.", "#34d399");
                }
            }
        } catch (err) {
            if (manual) appendLog("Gagal memeriksa update: " + err.message, "#f87171");
        } finally {
            checkIcon.classList.remove("fa-spin");
        }
    }

    btnCheck.addEventListener("click", () => runUpdateCheck(true));
    // Status awal dari cache bisa basi (hingga 6 jam) setelah commit baru di-push;
    // cek fresh otomatis saat halaman Update Sistem dibuka (di-throttle server 5 menit).
    runUpdateCheck(false);

    btnRun.addEventListener("click", async () => {
        const confirmed = await window.SAE.confirm(
            "Sistem akan memperbarui file kode dan migrasi database secara otomatis.",
            "Jalankan Pembaruan Sistem?",
            "info",
            "Ya, Pasang Sekarang",
            "Batal"
        );

        if (!confirmed) return;

        btnRun.disabled = true;
        btnRun.innerHTML =
            '<i class="fas fa-spinner fa-spin me-1"></i> Memproses...';
        appendLog("Memulai pembaruan sistem...", "#38bdf8");

        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 180000); // 3 menit timeout

        try {
            const token = getCsrfToken();
            const res = await fetch("/dashboard/update/execute", {
                method: "POST",
                headers: {
                    "X-CSRF-TOKEN": token,
                    "X-XSRF-TOKEN": token,
                    "Content-Type": "application/json",
                    Accept: "application/json",
                },
                signal: controller.signal,
            });
            clearTimeout(timeoutId);
            const text = await res.text();
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                throw new Error(
                    res.status === 419
                        ? "Sesi kedaluwarsa (CSRF token mismatch). Silakan refresh halaman."
                        : `Server mengembalikan respon HTML (HTTP ${res.status}). Cek error log server.`,
                );
            }
            if (data.status === "success") {
                data.data.logs.forEach((l) => appendLog(l, "#34d399"));
                appendLog("Update sistem selesai dengan sukses!", "#4ade80");
                appendLog("Memuat ulang halaman sistem...", "#38bdf8");
                btnRun.classList.add("hidden");
                btnRun.style.display = "none";
                bannerTitle.textContent = "Sistem Berhasil Diperbarui";
                bannerDesc.textContent =
                    "Semua file kode dan database telah disinkronkan. Halaman akan dimuat ulang...";
                updateBanner.style.background = "rgba(16, 185, 129, 0.1)";
                updateBanner.style.borderColor = "rgba(16, 185, 129, 0.3)";
                statusBadge.className = "badge badge-primary";
                statusBadge.textContent = "Versi Terkini";
                if (pendingMigCount) pendingMigCount.textContent = "0";
                migrationList.classList.add("hidden");
                if (data.data.timestamp) {
                    lastUpdateText.title = "Riwayat Update Terakhir: " + data.data.timestamp;
                    lastUpdateText.textContent = formatDateTime(data.data.timestamp);
                }

                if (window.SAE && typeof window.SAE.toast === "function") {
                    window.SAE.toast("Sistem berhasil diperbarui! Memuat ulang...", "success");
                }

                // Hard refresh dengan cache buster agar assets dan view teranyar dimuat penuh
                setTimeout(() => {
                    const url = new URL(window.location.href);
                    url.searchParams.set("_reload", Date.now().toString());
                    window.location.replace(url.toString());
                }, 1200);
            } else {
                data.data.logs.forEach((l) => appendLog(l, "#f87171"));
                appendLog(
                    "Pembaruan selesai dengan catatan / error.",
                    "#fbbf24",
                );
                if (window.SAE && typeof window.SAE.toast === "function") {
                    window.SAE.toast("Pembaruan selesai dengan beberapa catatan.", "warning");
                }
            }
        } catch (err) {
            appendLog("Error eksekusi update: " + err.message, "#f87171");
            if (window.SAE && typeof window.SAE.toast === "function") {
                window.SAE.toast("Gagal: " + err.message, "danger");
            }
        } finally {
            btnRun.disabled = false;
            btnRun.innerHTML =
                '<i class="fas fa-download me-1"></i> Pasang Sekarang';
        }
    });
});
