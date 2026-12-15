document.addEventListener("DOMContentLoaded", () => {
    // Theme Switcher (Mendukung #themeToggleBtn, #dropdownThemeToggle, .theme-toggle-btn)
    const logos = document.querySelectorAll(
        "#navLogo, #dashLogo, #loginLogo, #installLogo",
    );
    const htmlElement = document.documentElement;

    const getLogoSrc = (mode, el) => {
        const directSrc = mode === "light" ? el.dataset.light : el.dataset.dark;
        if (directSrc) {
            return directSrc;
        }
        if (window.__SAE_LOGOS__ && window.__SAE_LOGOS__[mode]) {
            return window.__SAE_LOGOS__[mode];
        }
        return el.src;
    };

    // `mode` = "auto" (mengikuti waktu), "light", atau "dark".
    const applyTheme = (theme, mode) => {
        const isLight = theme === "light";
        const isAuto = mode === "auto";
        const themeToggleBtns = document.querySelectorAll(
            "#themeToggleBtn, .theme-toggle-btn:not(#dropdownThemeToggle)",
        );
        const dropdownToggle = document.getElementById("dropdownThemeToggle");
        const dropdownBadge = document.getElementById("dropdownThemeBadge");

        htmlElement.setAttribute("data-theme-mode", isAuto ? "auto" : theme);

        if (isLight) {
            htmlElement.setAttribute("data-theme", "light");
            themeToggleBtns.forEach((btn) => {
                btn.innerHTML =
                    '<i class="fa-solid fa-sun" style="color: #f59e0b;"></i>';
            });
            if (dropdownToggle) {
                const iconEl = dropdownToggle.querySelector(".theme-icon");
                if (iconEl)
                    iconEl.className =
                        "fa-solid fa-moon text-primary theme-icon";
                if (dropdownBadge)
                    dropdownBadge.textContent = isAuto ? "Auto" : "Terang";
            }
        } else {
            htmlElement.removeAttribute("data-theme");
            themeToggleBtns.forEach((btn) => {
                btn.innerHTML = '<i class="fa-solid fa-moon"></i>';
            });
            if (dropdownToggle) {
                const iconEl = dropdownToggle.querySelector(".theme-icon");
                if (iconEl)
                    iconEl.className =
                        "fa-solid fa-sun text-warning theme-icon";
                if (dropdownBadge)
                    dropdownBadge.textContent = isAuto ? "Auto" : "Gelap";
            }
        }

        if (dropdownToggle) {
            const textEl = dropdownToggle.querySelector(".theme-text");
            const descEl = dropdownToggle.querySelector(".item-desc");
            if (textEl) textEl.textContent = isLight ? "Mode Gelap" : "Mode Terang";
            if (descEl)
                descEl.textContent = isAuto
                    ? "Otomatis mengikuti waktu"
                    : "Beralih tema tampilan";
        }

        themeToggleBtns.forEach((btn) => {
            btn.setAttribute(
                "aria-label",
                isAuto ? "Tema otomatis mengikuti waktu" : "Ganti Tema",
            );
            btn.title = isAuto
                ? "Tema otomatis mengikuti waktu (klik untuk ganti)"
                : "Ganti Mode Gelap / Terang";
        });

        logos.forEach((logo) => {
            const src = getLogoSrc(isLight ? "light" : "dark", logo);
            if (src) logo.src = src;
        });
    };

    // Sumber kebenaran tema: public/js/theme-init.js (dimuat di <head>).
    const themeApi = window.__SAE_THEME__;

    if (themeApi) {
        applyTheme(themeApi.getTheme(), themeApi.getMode());
        themeApi.onChange((detail) => applyTheme(detail.theme, detail.mode));
    } else {
        // Fallback bila theme-init.js tidak termuat: hitung otomatis dari jam.
        const hour = new Date().getHours();
        applyTheme(hour >= 6 && hour < 18 ? "light" : "dark", "auto");
    }

    // Delegated click listener untuk semua tombol theme toggle
    document.addEventListener("click", (e) => {
        const btn = e.target.closest(
            "#themeToggleBtn, #dropdownThemeToggle, .theme-toggle-btn",
        );
        if (!btn) return;
        e.preventDefault();

        if (!themeApi) {
            const current =
                htmlElement.getAttribute("data-theme") === "light"
                    ? "light"
                    : "dark";
            applyTheme(current === "light" ? "dark" : "light", "light");
            return;
        }

        const mode = themeApi.getMode();
        const current = themeApi.getTheme();
        const next = current === "light" ? "dark" : "light";

        if (mode === "auto") {
            // Dari mode otomatis: pilih manual kebalikan tema saat ini.
            themeApi.setMode(next);
            return;
        }

        // Klik berikutnya yang hasilnya sama dengan tema otomatis saat ini
        // mengaktifkan kembali mode "Auto" (dua klik untuk kembali otomatis).
        themeApi.setMode(next === themeApi.autoTheme() ? "auto" : next);
    });

    // Public Mobile Navigation Toggle
    const navToggle = document.getElementById("navToggle");
    const navLinks = document.getElementById("navLinks");

    if (navToggle && navLinks) {
        navToggle.addEventListener("click", () => {
            if (typeof window.closeMegaLayanan === "function") {
                window.closeMegaLayanan();
            }
            navLinks.classList.toggle("active");
        });
    }

    // NISN Check Live API Handler -> Validasi Ketat: Hanya Angka, Tepat 10 Digit
    const nisnForm = document.getElementById("nisnCheckForm");
    const nisnInput = document.getElementById("nisnInput");
    const nisnBadge = document.getElementById("nisnCounterBadge");
    const nisnStatusIcon = document.getElementById("nisnStatusIcon");
    const nisnErrorMsg = document.getElementById("nisnErrorMsg");

    if (nisnForm && nisnInput) {
        const updateNisnValidationUI = (isSubmitAttempt = false) => {
            const rawVal = nisnInput.value;
            const cleanVal = rawVal.replace(/\D/g, "").slice(0, 10);
            if (rawVal !== cleanVal) {
                nisnInput.value = cleanVal;
            }

            const len = cleanVal.length;
            if (nisnBadge) {
                nisnBadge.textContent = `${len} / 10 digit`;
                if (len === 10) {
                    nisnBadge.style.color = "#10b981";
                } else if (len > 0) {
                    nisnBadge.style.color = "var(--primary, #3b82f6)";
                } else {
                    nisnBadge.style.color = "var(--text-muted, #94a3b8)";
                }
            }

            if (len === 10) {
                nisnInput.style.borderColor = "#10b981";
                nisnInput.style.boxShadow =
                    "0 0 0 3px rgba(16, 185, 129, 0.15)";
                if (nisnStatusIcon) {
                    nisnStatusIcon.style.display = "block";
                    nisnStatusIcon.innerHTML =
                        '<i class="fas fa-check-circle" style="color: #10b981;"></i>';
                }
                if (nisnErrorMsg) nisnErrorMsg.style.display = "none";
            } else {
                if (nisnStatusIcon) nisnStatusIcon.style.display = "none";
                if (isSubmitAttempt) {
                    nisnInput.style.borderColor = "#ef4444";
                    nisnInput.style.boxShadow =
                        "0 0 0 3px rgba(239, 68, 68, 0.15)";
                    if (nisnErrorMsg) {
                        nisnErrorMsg.style.display = "flex";
                        nisnErrorMsg.querySelector("span").textContent =
                            len === 0
                                ? "NISN wajib diisi (tepat 10 digit angka)."
                                : `NISN kurang ${10 - len} digit (harus pas 10 digit angka).`;
                    }
                } else {
                    nisnInput.style.borderColor = "";
                    nisnInput.style.boxShadow = "";
                    if (nisnErrorMsg) nisnErrorMsg.style.display = "none";
                }
            }
            return len === 10;
        };

        // Cegah input selain angka pada keypress
        nisnInput.addEventListener("keydown", (e) => {
            const allowedKeys = [
                "Backspace",
                "Delete",
                "Tab",
                "Escape",
                "Enter",
                "ArrowLeft",
                "ArrowRight",
                "ArrowUp",
                "ArrowDown",
                "Home",
                "End",
            ];
            // Allow ctrl/cmd + A, C, V, X
            if (e.ctrlKey || e.metaKey || allowedKeys.includes(e.key)) {
                return;
            }
            // Jika bukan angka 0-9, blokir tombol
            if (!/^[0-9]$/.test(e.key)) {
                e.preventDefault();
                if (nisnErrorMsg) {
                    nisnErrorMsg.style.display = "flex";
                    nisnErrorMsg.querySelector("span").textContent =
                        "Hanya karakter angka (0-9) yang diizinkan.";
                }
            }
        });

        // Filter paste dan sanitasi input
        nisnInput.addEventListener("input", () => {
            updateNisnValidationUI(false);
        });

        nisnInput.addEventListener("paste", (e) => {
            setTimeout(() => {
                updateNisnValidationUI(false);
            }, 0);
        });

        // Validasi ketat saat form di-submit
        nisnForm.addEventListener("submit", (e) => {
            e.preventDefault();
            const isValid = updateNisnValidationUI(true);
            if (!isValid) {
                nisnInput.focus();
                return;
            }
            const cleanNisn = nisnInput.value.replace(/\D/g, "").slice(0, 10);
            window.location.href = `/v/${encodeURIComponent(cleanNisn)}`;
        });
    }
});

// Global UI Alert, Confirm & Toast Helper (Bridged with SweetAlert2 & graceful fallback)
window.SAE = {
    clearToasts() {
        if (typeof Swal !== "undefined" && Swal.isVisible()) {
            Swal.close();
        }
        const container = document.getElementById("saeToastContainer");
        if (container) {
            container.innerHTML = "";
        }
    },

    toast(message, type = "info", duration = 3200) {
        if (typeof Swal !== "undefined") {
            const isDanger = type === "danger" || type === "error";
            const swalIcon = isDanger ? "error" : (type === "warning" ? "warning" : (type === "success" ? "success" : "info"));
            return Swal.fire({
                toast: true,
                position: "top-end",
                icon: swalIcon,
                title: message,
                showConfirmButton: false,
                timer: duration,
                timerProgressBar: true,
                background: "var(--card-bg, #1e293b)",
                color: "var(--text-color, #f8fafc)",
                customClass: {
                    popup: "sae-swal-toast"
                }
            });
        }

        let container = document.getElementById("saeToastContainer");
        if (!container) {
            container = document.createElement("div");
            container.id = "saeToastContainer";
            container.className = "sae-toast-container";
            document.body.appendChild(container);
        }

        // Hapus toast sebelumnya agar tidak menumpuk ganda di layar
        const existingToasts = container.querySelectorAll(".sae-toast");
        existingToasts.forEach((t) => t.remove());

        const icons = {
            success: "fa-circle-check text-success",
            danger: "fa-circle-xmark text-danger",
            error: "fa-circle-xmark text-danger",
            warning: "fa-triangle-exclamation text-warning",
            info: "fa-circle-info text-primary",
        };

        const toast = document.createElement("div");
        toast.className = "sae-toast";
        toast.innerHTML = `<i class="fa-solid ${icons[type] || icons.info}" style="font-size: 1.1rem; flex-shrink: 0;"></i> <span style="line-height: 1.4;">${message}</span>`;
        container.appendChild(toast);

        requestAnimationFrame(() => toast.classList.add("show"));

        setTimeout(() => {
            toast.classList.remove("show");
            setTimeout(() => toast.remove(), 300);
        }, duration);
    },

    alert(message, title = "Informasi", type = "info", timeoutMs = 0) {
        if (typeof Swal !== "undefined") {
            const isDanger = type === "danger" || type === "error";
            const swalIcon = isDanger ? "error" : (type === "warning" ? "warning" : (type === "success" ? "success" : "info"));
            return Swal.fire({
                title: title,
                html: message,
                icon: swalIcon,
                confirmButtonText: "OK",
                confirmButtonColor: "#3b82f6",
                timer: timeoutMs > 0 ? timeoutMs : undefined,
                timerProgressBar: timeoutMs > 0,
                background: "var(--card-bg, #1e293b)",
                color: "var(--text-color, #f8fafc)",
                customClass: {
                    popup: "sae-swal-popup"
                }
            }).then(() => true);
        }

        return new Promise((resolve) => {
            const icons = {
                success: "fa-circle-check",
                danger: "fa-triangle-exclamation",
                error: "fa-triangle-exclamation",
                warning: "fa-triangle-exclamation",
                info: "fa-circle-info",
            };

            const overlay = document.createElement("div");
            overlay.className = "sae-dialog-overlay";
            overlay.innerHTML = `
                <div class="sae-dialog-box">
                    <div class="sae-dialog-icon ${type}">
                        <i class="fa-solid ${icons[type] || icons.info}"></i>
                    </div>
                    <div class="sae-dialog-title">${title}</div>
                    <div class="sae-dialog-message">${message}</div>
                    <div class="sae-dialog-actions">
                        <button class="btn btn-primary sae-dialog-ok" style="padding: 8px 22px; font-size: 0.88rem;">OK</button>
                    </div>
                </div>
            `;

            document.body.appendChild(overlay);
            requestAnimationFrame(() => overlay.classList.add("active"));

            let timerId = null;
            const okBtn = overlay.querySelector(".sae-dialog-ok");
            if (okBtn) okBtn.focus();
            const close = () => {
                if (timerId) clearTimeout(timerId);
                overlay.classList.remove("active");
                setTimeout(() => {
                    overlay.remove();
                    resolve(true);
                }, 200);
            };
            if (okBtn) okBtn.onclick = close;
            overlay.onclick = (e) => {
                if (e.target === overlay) close();
            };

            if (timeoutMs > 0) {
                timerId = setTimeout(close, timeoutMs);
            }
        });
    },

    confirm(
        message,
        title = "Konfirmasi Tindakan",
        type = "warning",
        confirmText = "Lanjutkan",
        cancelText = "Batal",
    ) {
        // Cek jika real SweetAlert2 tersedia (memiliki method mixin atau getPopup bawaan library)
        const hasRealSwal =
            typeof window.Swal !== "undefined" &&
            typeof window.Swal.mixin === "function";

        if (hasRealSwal) {
            const isDanger = type === "danger" || type === "error";
            const swalIcon = isDanger ? "warning" : (type === "success" ? "success" : (type === "info" ? "info" : "warning"));
            return window.Swal.fire({
                title: title,
                html: message,
                icon: swalIcon,
                showCancelButton: true,
                confirmButtonText: confirmText,
                cancelButtonText: cancelText,
                confirmButtonColor: isDanger ? "#ef4444" : "#3b82f6",
                cancelButtonColor: "#64748b",
                reverseButtons: true,
                background: "var(--card-bg, #1e293b)",
                color: "var(--text-color, #f8fafc)",
                customClass: {
                    popup: "sae-swal-popup"
                }
            }).then((res) => Boolean(res && res.isConfirmed));
        }

        return this.renderConfirmDialog(
            message,
            title,
            type,
            confirmText,
            cancelText
        );
    },

    renderConfirmDialog(
        message,
        title = "Konfirmasi Tindakan",
        type = "warning",
        confirmText = "Lanjutkan",
        cancelText = "Batal"
    ) {
        return new Promise((resolve) => {
            const icons = {
                success: "fa-circle-check",
                danger: "fa-triangle-exclamation",
                error: "fa-triangle-exclamation",
                warning: "fa-triangle-exclamation",
                info: "fa-circle-info",
            };

            const isDanger = type === "danger" || type === "error";
            const overlay = document.createElement("div");
            overlay.className = "sae-dialog-overlay";
            overlay.innerHTML = `
                <div class="sae-dialog-box">
                    <div class="sae-dialog-icon ${isDanger ? "danger" : type}">
                        <i class="fa-solid ${icons[type] || icons.warning}"></i>
                    </div>
                    <div class="sae-dialog-title">${title}</div>
                    <div class="sae-dialog-message">${message}</div>
                    <div class="sae-dialog-actions">
                        <button class="btn btn-outline sae-dialog-cancel" style="padding: 8px 16px; font-size: 0.88rem;">${cancelText}</button>
                        <button class="btn ${isDanger ? "btn-danger" : "btn-primary"} sae-dialog-ok" style="padding: 8px 18px; font-size: 0.88rem; ${isDanger ? "background: #ef4444; border-color: #ef4444; color: #fff;" : ""}">${confirmText}</button>
                    </div>
                </div>
            `;

            document.body.appendChild(overlay);
            requestAnimationFrame(() => overlay.classList.add("active"));

            const cancelBtn = overlay.querySelector(".sae-dialog-cancel");
            const okBtn = overlay.querySelector(".sae-dialog-ok");
            if (okBtn) okBtn.focus();

            const close = (res) => {
                overlay.classList.remove("active");
                setTimeout(() => {
                    overlay.remove();
                    resolve(res);
                }, 200);
            };

            if (cancelBtn) cancelBtn.onclick = () => close(false);
            if (okBtn) okBtn.onclick = () => close(true);
            overlay.onclick = (e) => {
                if (e.target === overlay) close(false);
            };
        });
    },

    async copy(text, label = "Teks") {
        if (!text) return false;
        let success = false;

        // 1. Fallback textarea + execCommand (wajib synchronous di dalam event click handler browser)
        try {
            const tempTextArea = document.createElement("textarea");
            tempTextArea.value = text;
            tempTextArea.setAttribute("readonly", "");
            tempTextArea.style.contain = "strict";
            tempTextArea.style.position = "absolute";
            tempTextArea.style.left = "-9999px";
            tempTextArea.style.top = (window.pageYOffset || document.documentElement.scrollTop || 0) + "px";
            tempTextArea.style.fontSize = "12pt";
            tempTextArea.style.border = "0";
            tempTextArea.style.padding = "0";
            tempTextArea.style.margin = "0";
            document.body.appendChild(tempTextArea);

            const selection = document.getSelection();
            const originalRange = selection && selection.rangeCount > 0 ? selection.getRangeAt(0) : null;

            tempTextArea.focus();
            tempTextArea.select();
            tempTextArea.setSelectionRange(0, tempTextArea.value.length);

            success = document.execCommand("copy");
            document.body.removeChild(tempTextArea);

            if (originalRange && selection) {
                selection.removeAllRanges();
                selection.addRange(originalRange);
            }
        } catch (_) {
            success = false;
        }

        // 2. Jika execCommand gagal atau tidak didukung, coba Modern Clipboard API
        if (!success && navigator.clipboard && typeof navigator.clipboard.writeText === "function") {
            try {
                await navigator.clipboard.writeText(text);
                success = true;
            } catch (_) {
                success = false;
            }
        }

        if (success) {
            this.toast(`${label} berhasil disalin!`, "success");
        } else {
            this.toast("Gagal menyalin teks ke clipboard.", "danger");
        }

        return success;
    },
};

// Universal SweetAlert2 Fallback Shim: Hanya aktif jika library SweetAlert2 TIDAK dimuat di halaman
if (typeof window.Swal === "undefined") {
    window.Swal = {
        fire: function (titleOrOpts, message, icon) {
            let opts = {};
            if (typeof titleOrOpts === "string") {
                opts = { title: titleOrOpts, text: message, icon: icon };
            } else if (typeof titleOrOpts === "object" && titleOrOpts !== null) {
                opts = titleOrOpts;
            }

            const isConfirm = Boolean(opts.showCancelButton);
            const rawMsg = opts.html || opts.text || opts.title || "";
            const title = opts.title || "Pemberitahuan";
            const iconType =
                (opts.icon === "error" ? "danger" : opts.icon) || "info";

            if (isConfirm) {
                const confirmText = opts.confirmButtonText
                    ? String(opts.confirmButtonText)
                          .replace(/<[^>]*>?/gm, "")
                          .trim()
                    : "Lanjutkan";
                const cancelText = opts.cancelButtonText
                    ? String(opts.cancelButtonText)
                          .replace(/<[^>]*>?/gm, "")
                          .trim()
                    : "Batal";
                return window.SAE.renderConfirmDialog(
                    rawMsg,
                    title,
                    iconType,
                    confirmText,
                    cancelText,
                ).then((isConfirmed) => ({
                    isConfirmed: isConfirmed,
                    isDismissed: !isConfirmed,
                }));
            } else if (
                opts.toast ||
                iconType === "success" ||
                iconType === "info" ||
                iconType === "warning" ||
                iconType === "danger"
            ) {
                const toastMsg =
                    opts.title && opts.text
                        ? `${opts.title} - ${opts.text}`
                        : opts.text || opts.title || rawMsg;
                const cleanToastMsg =
                    typeof toastMsg === "string"
                        ? toastMsg.replace(/<[^>]*>?/gm, "").trim()
                        : toastMsg;
                window.SAE.toast(cleanToastMsg, iconType);
                return Promise.resolve({ isConfirmed: true });
            } else {
                return window.SAE.alert(rawMsg, title, iconType).then(() => ({
                    isConfirmed: true,
                }));
            }
        },
        close: function () {},
        showLoading: function () {},
    };
}

// Global Automatic Listeners (Auto Flash Messages, Auto Confirm, Auto Copy)
document.addEventListener("DOMContentLoaded", () => {
    // 1. Auto Flash Messages dari Laravel Session
    const flashEl = document.getElementById("saeFlashMessages");
    if (flashEl) {
        try {
            const flashes = JSON.parse(flashEl.dataset.messages || "[]");
            flashes.forEach((item) => {
                window.SAE.toast(item.message, item.type || "info");
            });
        } catch (e) {}
    }

    // 2. Global Event Delegation untuk [data-copy] & .copyable
    document.addEventListener("click", (e) => {
        const copyBtn = e.target.closest("[data-copy], .copyable");
        if (!copyBtn) return;

        const valAttr = copyBtn.getAttribute("data-copy");
        const label = copyBtn.getAttribute("data-copy-label") || copyBtn.getAttribute("data-label") || "Teks";
        let textToCopy = "";

        // Jika valAttr diawali '#' atau '.', maka merupakan CSS selector target elemen
        if (valAttr && (valAttr.startsWith("#") || valAttr.startsWith("."))) {
            try {
                const targetEl = document.querySelector(valAttr);
                if (targetEl) {
                    textToCopy = targetEl.value || targetEl.innerText || "";
                }
            } catch (_) {}
        }

        // Jika bukan selector atau targetEl kosong, gunakan nilai literal atau teks elemen
        if (!textToCopy) {
            textToCopy = valAttr || copyBtn.innerText || "";
        }

        textToCopy = String(textToCopy)
            .replace(/^(?:NIK|NISN|NIPD|NUPTK|NIP|ID)\s*:\s*/i, "")
            .trim();

        if (!textToCopy || textToCopy === "-") return;

        e.preventDefault();
        window.SAE.copy(textToCopy, label);
        copyBtn.classList.add("copied");
        setTimeout(() => copyBtn.classList.remove("copied"), 1500);
    });

    // 3. Global Event Delegation untuk data-confirm pada form submit / link click
    document.addEventListener("submit", async (e) => {
        const form = e.target;
        const confirmMsg = form.getAttribute("data-confirm");
        // Lewatkan jika ditangani handler khusus (misal pengguna.js: delete/reset)
        if (
            !confirmMsg ||
            form.dataset.confirmed === "true" ||
            confirmMsg === "delete" ||
            confirmMsg === "reset"
        )
            return;

        e.preventDefault();
        const title =
            form.getAttribute("data-confirm-title") || "Konfirmasi Tindakan";
        const confirmed = await window.SAE.confirm(
            confirmMsg,
            title,
            "warning",
        );
        if (confirmed) {
            form.dataset.confirmed = "true";
            form.submit();
        }
    });

    document.addEventListener("click", async (e) => {
        const link = e.target.closest("a[data-confirm]");
        if (!link || link.dataset.confirmed === "true") return;

        e.preventDefault();
        const msg = link.getAttribute("data-confirm");
        const title =
            link.getAttribute("data-confirm-title") || "Konfirmasi Tindakan";
        const confirmed = await window.SAE.confirm(msg, title, "warning");
        if (confirmed) {
            link.dataset.confirmed = "true";
            window.location.href = link.href;
        }
    });

    // 4. Cegah background putih/biru pucat bawaan browser pada input/form autofill cache
    const disableNativeCacheAutocomplete = () => {
        document.querySelectorAll("form:not([autocomplete])").forEach((f) => {
            f.setAttribute("autocomplete", "off");
        });
        document
            .querySelectorAll(
                'input:not([autocomplete]):not([type="hidden"]):not([type="submit"]):not([type="button"]):not([type="file"]):not([type="checkbox"]):not([type="radio"])',
            )
            .forEach((inp) => {
                inp.setAttribute("autocomplete", "off");
            });
    };
    disableNativeCacheAutocomplete();
    if (window.MutationObserver) {
        new MutationObserver((mutations) => {
            let hasNewNodes = false;
            for (const m of mutations) {
                if (m.addedNodes && m.addedNodes.length) {
                    hasNewNodes = true;
                    break;
                }
            }
            if (hasNewNodes) disableNativeCacheAutocomplete();
        }).observe(document.body || document.documentElement, {
            childList: true,
            subtree: true,
        });
    }
});

// Global Controller Mega Dropdown Layanan (Gaya Disdik Jabar)
window.toggleMegaLayanan = function (event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    const panel = document.getElementById("megaMenuLayanan");
    const btn = document.getElementById("btnMegaLayanan");
    if (!panel) return;

    const isVisible = panel.style.display === "block";
    if (isVisible) {
        window.closeMegaLayanan();
    } else {
        window.openMegaLayanan();
    }
};

window.openMegaLayanan = function () {
    const panel = document.getElementById("megaMenuLayanan");
    const btn = document.getElementById("btnMegaLayanan");
    const backdrop = document.getElementById("megaMenuBackdrop");
    const navLinks = document.getElementById("navLinks");

    // Di mobile, tutup menu hamburger agar tidak bertumpuk di atas kartu layanan
    if (navLinks && navLinks.classList.contains("active")) {
        navLinks.classList.remove("active");
    }

    if (panel) {
        panel.style.display = "block";
        if (btn) btn.classList.add("active");
    }
    if (backdrop) {
        backdrop.style.display = "block";
    }
    if (window.innerWidth <= 768) {
        document.body.style.overflow = "hidden";
    }
};

window.closeMegaLayanan = function () {
    const panel = document.getElementById("megaMenuLayanan");
    const btn = document.getElementById("btnMegaLayanan");
    const backdrop = document.getElementById("megaMenuBackdrop");

    if (panel) {
        panel.style.display = "none";
        if (btn) btn.classList.remove("active");
    }
    if (backdrop) {
        backdrop.style.display = "none";
    }
    document.body.style.overflow = "";
};

// Aliases for compatibility
window.openLayananModal = window.openMegaLayanan;
window.closeLayananModal = window.closeMegaLayanan;

// Klik di luar header atau pada backdrop untuk menutup dropdown
document.addEventListener("click", function (e) {
    const header = document.querySelector(".site-header-wrap");
    const backdrop = document.getElementById("megaMenuBackdrop");
    if (backdrop && e.target === backdrop) {
        window.closeMegaLayanan();
        return;
    }
    if (header && !header.contains(e.target)) {
        window.closeMegaLayanan();
    }
});

// Tutup dengan tombol Escape
document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
        window.closeMegaLayanan();
    }
});

