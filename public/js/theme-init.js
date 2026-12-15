/**
 * SAE — Tema otomatis mengikuti waktu.
 *
 * Mode disimpan di localStorage `sae_theme`:
 *   - tidak diset / "auto" : otomatis — terang 06.00–17.59, gelap 18.00–05.59
 *   - "light"              : terang (pilihan manual pengguna)
 *   - "dark"               : gelap (pilihan manual pengguna)
 *
 * Skrip ini dimuat di <head> agar tidak ada kedip tema (FOUC) saat halaman
 * dibuka. API `window.__SAE_THEME__` dipakai oleh public/js/sae.js (tombol
 * header) dan halaman error agar perilakunya seragam.
 */
(function () {
    "use strict";

    var KEY = "sae_theme";
    var LIGHT_START_HOUR = 6; // 06:00 mulai tema terang
    var LIGHT_END_HOUR = 18; // 18:00 mulai tema gelap
    var THEME_COLORS = { light: "#FFFFFF", dark: "#0b0f19" };
    var root = document.documentElement;
    var listeners = [];
    var timer = null;

    function autoTheme(date) {
        var hour = (date || new Date()).getHours();
        return hour >= LIGHT_START_HOUR && hour < LIGHT_END_HOUR
            ? "light"
            : "dark";
    }

    function readMode() {
        try {
            var value = localStorage.getItem(KEY);
            return value === "light" || value === "dark" ? value : "auto";
        } catch (e) {
            return "auto";
        }
    }

    function writeMode(mode) {
        try {
            if (mode === "auto") localStorage.removeItem(KEY);
            else localStorage.setItem(KEY, mode);
        } catch (e) {}
    }

    function resolve(mode) {
        return mode === "auto" ? autoTheme() : mode;
    }

    var currentMode = readMode();
    var currentTheme = resolve(currentMode);

    // Meta theme-color ada di <head> setelah skrip ini; perbarui saat sudah tersedia.
    function paintMetaColor() {
        var meta = document.querySelector('meta[name="theme-color"]');
        if (meta) {
            meta.setAttribute(
                "content",
                THEME_COLORS[currentTheme] || THEME_COLORS.dark,
            );
        }
    }

    function paint(theme) {
        if (theme === "light") root.setAttribute("data-theme", "light");
        else root.removeAttribute("data-theme");
        root.setAttribute("data-theme-mode", currentMode);
        paintMetaColor();
    }

    function emit() {
        var detail = {
            theme: currentTheme,
            mode: currentMode,
            autoTheme: autoTheme(),
        };
        for (var i = 0; i < listeners.length; i++) {
            try {
                listeners[i](detail);
            } catch (e) {}
        }
        try {
            document.dispatchEvent(
                new CustomEvent("sae:themechange", { detail: detail }),
            );
        } catch (e) {}
    }

    function scheduleNextChange() {
        if (timer) {
            clearTimeout(timer);
            timer = null;
        }
        if (currentMode !== "auto") return;

        var now = new Date();
        var next = new Date(now.getTime());
        var hour = now.getHours();

        if (hour < LIGHT_START_HOUR) {
            next.setHours(LIGHT_START_HOUR, 0, 0, 0);
        } else if (hour >= LIGHT_END_HOUR) {
            next.setDate(next.getDate() + 1);
            next.setHours(LIGHT_START_HOUR, 0, 0, 0);
        } else {
            next.setHours(LIGHT_END_HOUR, 0, 0, 0);
        }

        var delay = Math.max(1000, next.getTime() - now.getTime() + 500);
        timer = setTimeout(tick, delay);
    }

    function tick() {
        if (currentMode !== "auto") return;
        var theme = autoTheme();
        if (theme !== currentTheme) {
            currentTheme = theme;
            paint(theme);
            emit();
        }
        scheduleNextChange();
    }

    function setMode(mode) {
        currentMode = mode === "light" || mode === "dark" ? mode : "auto";
        writeMode(currentMode);
        currentTheme = resolve(currentMode);
        paint(currentTheme);
        scheduleNextChange();
        emit();
    }

    function onChange(handler) {
        if (typeof handler === "function") listeners.push(handler);
    }

    paint(currentTheme);
    scheduleNextChange();

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", paintMetaColor);
    } else {
        paintMetaColor();
    }

    // Perangkat bisa tidur melewati batas waktu; periksa lagi saat tab aktif.
    document.addEventListener("visibilitychange", function () {
        if (!document.hidden) tick();
    });
    window.addEventListener("focus", tick);

    window.__SAE_THEME__ = {
        KEY: KEY,
        LIGHT_START_HOUR: LIGHT_START_HOUR,
        LIGHT_END_HOUR: LIGHT_END_HOUR,
        autoTheme: autoTheme,
        getMode: function () {
            return currentMode;
        },
        getTheme: function () {
            return currentTheme;
        },
        setMode: setMode,
        onChange: onChange,
    };
})();
