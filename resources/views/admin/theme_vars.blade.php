@php
    $validHex = function (?string $hex, string $fallback): string {
        $hex = trim((string) $hex);
        return preg_match('/^#[A-Fa-f0-9]{6}$/', $hex) ? strtoupper($hex) : $fallback;
    };

    $hexToRgb = function (string $hex): array {
        $h = ltrim($hex, '#');
        return [
            hexdec(substr($h, 0, 2)),
            hexdec(substr($h, 2, 2)),
            hexdec(substr($h, 4, 2)),
        ];
    };

    $adjustHex = function (string $hex, int $delta) use ($hexToRgb): string {
        [$r, $g, $b] = $hexToRgb($hex);
        $r = max(0, min(255, $r + $delta));
        $g = max(0, min(255, $g + $delta));
        $b = max(0, min(255, $b + $delta));
        return sprintf('#%02X%02X%02X', $r, $g, $b);
    };

    $contrastInk = function (string $hex) use ($hexToRgb): string {
        [$r, $g, $b] = $hexToRgb($hex);
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
        return $luminance > 0.56 ? '#141517' : '#FFFFFF';
    };

    $gmBg = $validHex($settings['theme_bg_color'] ?? null, '#141517');
    $gmPrimary = $validHex($settings['theme_primary_color'] ?? null, '#F7AC2B');
    $gmSecondary = $validHex($settings['theme_secondary_color'] ?? null, '#202226');
    $gmAccent = $validHex($settings['theme_accent_color'] ?? null, '#F7AC2B');

    [$pr, $pg, $pb] = $hexToRgb($gmPrimary);
    [$ar, $ag, $ab] = $hexToRgb($gmAccent);
    [$br, $bg, $bb] = $hexToRgb($gmBg);

    $gmPrimaryHover = $adjustHex($gmPrimary, 16);
    $gmPrimaryInk = $contrastInk($gmPrimary);
    $gmSurfaceElevated = $adjustHex($gmSecondary, 10);
    $gmSurfaceHover = $adjustHex($gmSecondary, 18);
    $gmSurfaceSubtle = $adjustHex($gmSecondary, -6);
    $gmBorder = $adjustHex($gmSecondary, 26);
    $gmBorderStrong = $adjustHex($gmSecondary, 44);
@endphp
<style id="gmDynamicTheme">
    :root {
        --gm-bg: {{ $gmBg }};
        --gm-bg-rgb: {{ $br }}, {{ $bg }}, {{ $bb }};
        --gm-primary: {{ $gmPrimary }};
        --gm-primary-hover: {{ $gmPrimaryHover }};
        --gm-primary-soft: rgba({{ $pr }}, {{ $pg }}, {{ $pb }}, 0.12);
        --gm-primary-border: rgba({{ $pr }}, {{ $pg }}, {{ $pb }}, 0.34);
        --gm-primary-ring: rgba({{ $pr }}, {{ $pg }}, {{ $pb }}, 0.24);
        --gm-primary-ink: {{ $gmPrimaryInk }};
        --gm-surface: {{ $gmSecondary }};
        --gm-surface-elevated: {{ $gmSurfaceElevated }};
        --gm-surface-hover: {{ $gmSurfaceHover }};
        --gm-surface-subtle: {{ $gmSurfaceSubtle }};
        --gm-border: {{ $gmBorder }};
        --gm-border-strong: {{ $gmBorderStrong }};
        --gm-accent: {{ $gmAccent }};
        --gm-info: {{ $gmAccent }};
        --gm-info-soft: rgba({{ $ar }}, {{ $ag }}, {{ $ab }}, 0.14);
        --gm-info-border: rgba({{ $ar }}, {{ $ag }}, {{ $ab }}, 0.32);
    }
</style>
