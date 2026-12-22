<?php

namespace App\Support;

use Filament\Support\Colors\Color;

/**
 * Per-person look of the admin panel. Several admins are older, so the
 * defaults are the easy-to-read ones: light, large text, high contrast.
 */
class AdminDisplay
{
    public const MODES = ['light' => 'สว่าง', 'dark' => 'มืด'];

    /** Root font size; every Filament size is in rem, so the whole panel scales. */
    public const SIZES = ['m' => 'ปกติ', 'l' => 'ใหญ่', 'xl' => 'ใหญ่มาก'];

    public const SIZE_SCALE = ['m' => '100%', 'l' => '112.5%', 'xl' => '125%'];

    public const CONTRASTS = ['normal' => 'ปกติ', 'high' => 'สูง'];

    /** The same three palettes as the public site (mood board A, B, C). */
    public const TONES = ['a' => 'A เขียวสวน', 'b' => 'B ดินอุ่น', 'c' => 'C ฟ้าทะเล'];

    public const TONE_COLORS = ['a' => '#2d5845', 'b' => '#56644a', 'c' => '#17766b'];

    public const DEFAULTS = ['mode' => 'light', 'size' => 'l', 'contrast' => 'high', 'tone' => 'a'];

    /** Keep only known choices, so a stale or hand-edited value can never break the panel. */
    public static function resolve(array $saved): array
    {
        $options = ['mode' => self::MODES, 'size' => self::SIZES, 'contrast' => self::CONTRASTS, 'tone' => self::TONES];
        $resolved = [];

        foreach (self::DEFAULTS as $key => $default) {
            $value = $saved[$key] ?? null;
            $resolved[$key] = is_string($value) && array_key_exists($value, $options[$key]) ? $value : $default;
        }

        return $resolved;
    }

    /**
     * Shades 50–950 around the garden colour. Filament's own generator keeps only
     * the hue and makes every tone a bright mint; here shade 600, which Filament
     * uses for buttons and links in light mode, is the exact brand colour.
     */
    public static function palette(string $hex): array
    {
        [$lightness, $chroma, $hue] = sscanf(Color::convertToOklch($hex), 'oklch(%f %f %f)');

        $ladder = [
            50 => [0.97, 0.15], 100 => [0.94, 0.3], 200 => [0.89, 0.5], 300 => [0.82, 0.75], 400 => [0.73, 0.95],
            500 => [0.63, 1.05], 600 => [$lightness, 1], 700 => [$lightness - 0.06, 0.95],
            800 => [$lightness - 0.11, 0.85], 900 => [$lightness - 0.16, 0.75], 950 => [$lightness - 0.23, 0.6],
        ];

        return array_map(
            fn ($step) => sprintf('oklch(%.3f %.3f %.2f)', max($step[0], 0.15), $chroma * $step[1], $hue),
            $ladder,
        );
    }

    /** CSS that overrides Filament's own variables; printed after its styles. */
    public static function css(array $preferences): string
    {
        $p = self::resolve($preferences);
        $rules = ['html.fi{font-size:'.self::SIZE_SCALE[$p['size']].'}', '.fi-theme-switcher{display:none}'];

        $primary = collect(self::palette(self::TONE_COLORS[$p['tone']]))
            ->map(fn ($value, $shade) => "--primary-{$shade}:{$value}")
            ->join(';');
        $rules[] = ":root{{$primary}}";
        // Filament prefers a pale shade with dark text for filled buttons; use the
        // garden colour with white text instead, which reads more clearly.
        // Choice buttons only take it when chosen, so the choice stays obvious: in Filament 5
        // they are <button aria-pressed>, earlier a radio + label.
        $filled = 'button.fi-btn.fi-color-primary:not(.fi-outlined):not([aria-pressed="false"]),a.fi-btn.fi-color-primary:not(.fi-outlined),.fi-fo-toggle-buttons-input:checked+.fi-btn.fi-color-primary';
        $rules[] = ":is({$filled}){background-color:var(--primary-600);color:#fff}";
        $rules[] = ":is({$filled}):hover{background-color:var(--primary-700)}";
        $rules[] = ":is({$filled}) .fi-icon{color:inherit}";
        // A switched-on toggle must be clearly darker than a switched-off one.
        $rules[] = '.fi-toggle.fi-toggle-on.fi-color-primary{background-color:var(--primary-600)}';

        if ($p['contrast'] === 'high') {
            $stone = Color::Stone;
            // Grey helper text and icons get the next darker (or, at night, lighter) shades.
            $rules[] = "html.fi:not(.dark){--gray-400:{$stone[600]};--gray-500:{$stone[700]};--gray-600:{$stone[800]};--gray-700:{$stone[900]}}";
            $rules[] = "html.fi.dark{--gray-400:{$stone[200]};--gray-500:{$stone[300]}}";
            // Card, table and field outlines become clearly visible lines.
            $outlined = '.fi-section,.fi-ta-ctn,.fi-wi-stats-overview-stat,.fi-wi-chart,.fi-input-wrp,.fi-dropdown-panel,.fi-modal-window';
            $rules[] = "html.fi:not(.dark) :is({$outlined}){--tw-ring-color:{$stone[400]}}";
            $rules[] = "html.fi.dark :is({$outlined}){--tw-ring-color:{$stone[500]}}";
        }

        return implode("\n", $rules);
    }
}
