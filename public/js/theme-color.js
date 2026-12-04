/* ==========================================================================
   GYMIT — Live Color Theme Settings Controller
   Background, Primary, Secondary & Accent live CSS token synchronization
   ========================================================================== */
(function () {
    'use strict';

    const DEFAULTS = {
        bg: '#10131B',
        primary: '#39E600',
        secondary: '#191F2B',
        accent: '#559BFF',
    };

    const HEX_RE = /^#[A-Fa-f0-9]{6}$/;

    function hexToRgb(hex) {
        const clean = hex.replace('#', '');
        const num = parseInt(clean, 16);
        return [(num >> 16) & 255, (num >> 8) & 255, num & 255];
    }

    function adjustHex(hex, delta) {
        const [r, g, b] = hexToRgb(hex);
        const clamp = v => Math.max(0, Math.min(255, v + delta));
        return '#' + [clamp(r), clamp(g), clamp(b)]
            .map(v => v.toString(16).padStart(2, '0'))
            .join('')
            .toUpperCase();
    }

    function contrastInk(hex) {
        const [r, g, b] = hexToRgb(hex);
        const lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
        return lum > 0.56 ? '#081205' : '#FFFFFF';
    }

    function applyThemeColors(colors) {
        const root = document.documentElement.style;

        if (HEX_RE.test(colors.bg)) {
            const [br, bg, bb] = hexToRgb(colors.bg);
            root.setProperty('--gm-bg', colors.bg);
            root.setProperty('--gm-bg-rgb', `${br}, ${bg}, ${bb}`);
        }

        if (HEX_RE.test(colors.primary)) {
            const [pr, pg, pb] = hexToRgb(colors.primary);
            root.setProperty('--gm-primary', colors.primary);
            root.setProperty('--gm-primary-hover', adjustHex(colors.primary, 16));
            root.setProperty('--gm-primary-soft', `rgba(${pr}, ${pg}, ${pb}, 0.12)`);
            root.setProperty('--gm-primary-border', `rgba(${pr}, ${pg}, ${pb}, 0.34)`);
            root.setProperty('--gm-primary-ring', `rgba(${pr}, ${pg}, ${pb}, 0.24)`);
            root.setProperty('--gm-primary-ink', contrastInk(colors.primary));
        }

        if (HEX_RE.test(colors.secondary)) {
            root.setProperty('--gm-surface', colors.secondary);
            root.setProperty('--gm-surface-elevated', adjustHex(colors.secondary, 10));
            root.setProperty('--gm-surface-hover', adjustHex(colors.secondary, 18));
            root.setProperty('--gm-surface-subtle', adjustHex(colors.secondary, -6));
            root.setProperty('--gm-border', adjustHex(colors.secondary, 26));
            root.setProperty('--gm-border-strong', adjustHex(colors.secondary, 44));
        }

        if (HEX_RE.test(colors.accent)) {
            const [ar, ag, ab] = hexToRgb(colors.accent);
            root.setProperty('--gm-accent', colors.accent);
            root.setProperty('--gm-info', colors.accent);
            root.setProperty('--gm-info-soft', `rgba(${ar}, ${ag}, ${ab}, 0.14)`);
            root.setProperty('--gm-info-border', `rgba(${ar}, ${ag}, ${ab}, 0.32)`);
        }
    }

    function readFormColors() {
        return {
            bg: (document.getElementById('gmThemeBgHex')?.value || DEFAULTS.bg).trim().toUpperCase(),
            primary: (document.getElementById('gmThemePrimaryHex')?.value || DEFAULTS.primary).trim().toUpperCase(),
            secondary: (document.getElementById('gmThemeSecondaryHex')?.value || DEFAULTS.secondary).trim().toUpperCase(),
            accent: (document.getElementById('gmThemeAccentHex')?.value || DEFAULTS.accent).trim().toUpperCase(),
        };
    }

    function setField(key, hex) {
        const up = hex.toUpperCase();
        const picker = document.querySelector(`[data-gm-color-picker="${key}"]`);
        const input = document.querySelector(`[data-gm-color-hex="${key}"]`);
        if (picker && HEX_RE.test(up)) picker.value = up;
        if (input) input.value = up;
    }

    // Bind native color pickers -> hex text inputs + live preview
    document.querySelectorAll('[data-gm-color-picker]').forEach(function (picker) {
        const key = picker.getAttribute('data-gm-color-picker');
        picker.addEventListener('input', function () {
            const val = picker.value.toUpperCase();
            const hexInput = document.querySelector(`[data-gm-color-hex="${key}"]`);
            if (hexInput) hexInput.value = val;
            applyThemeColors(readFormColors());
        });
    });

    // Bind hex text inputs -> native color pickers + live preview
    document.querySelectorAll('[data-gm-color-hex]').forEach(function (hexInput) {
        const key = hexInput.getAttribute('data-gm-color-hex');
        hexInput.addEventListener('input', function () {
            let val = hexInput.value.trim().toUpperCase();
            if (val && !val.startsWith('#')) val = '#' + val;
            if (HEX_RE.test(val)) {
                const picker = document.querySelector(`[data-gm-color-picker="${key}"]`);
                if (picker) picker.value = val;
                applyThemeColors(readFormColors());
            }
        });
    });

    // Curated Quick Palettes
    document.querySelectorAll('.gm-theme-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const next = {
                bg: btn.getAttribute('data-preset-bg') || DEFAULTS.bg,
                primary: btn.getAttribute('data-preset-primary') || DEFAULTS.primary,
                secondary: btn.getAttribute('data-preset-secondary') || DEFAULTS.secondary,
                accent: btn.getAttribute('data-preset-accent') || DEFAULTS.accent,
            };
            Object.keys(next).forEach(k => setField(k, next[k]));
            applyThemeColors(next);
        });
    });

    // Reset Defaults
    const resetBtn = document.getElementById('gmThemeResetBtn');
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            Object.keys(DEFAULTS).forEach(k => setField(k, DEFAULTS[k]));
            applyThemeColors(DEFAULTS);
        });
    }
})();
