<?php

namespace App\Support;

use App\Models\Setting;

/**
 * How the stories page lays out its cards: cards per row on a wide screen and stories
 * per page. Set by the owner from the stories list in admin (Setting pages.stories).
 */
class StoryDisplay
{
    public const PER_ROW_OPTIONS = [2, 3, 4];

    public const PER_ROW_DEFAULT = 3;

    public const PER_PAGE_DEFAULT = 10;

    public const PER_PAGE_MIN = 1;

    public const PER_PAGE_MAX = 50;

    /** @return array{per_row: int, per_page: int} */
    public static function settings(): array
    {
        $saved = (array) Setting::get('pages', 'stories', []);

        return [
            'per_row' => self::perRow($saved['per_row'] ?? null),
            'per_page' => self::perPage($saved['per_page'] ?? null),
        ];
    }

    public static function save(mixed $perRow, mixed $perPage): void
    {
        // Merge so keys added here later survive.
        Setting::put('pages', 'stories', [
            'per_row' => self::perRow($perRow),
            'per_page' => self::perPage($perPage),
        ] + (array) Setting::get('pages', 'stories', []));
    }

    private static function perRow(mixed $value): int
    {
        $value = is_numeric($value) ? (int) $value : 0;

        return in_array($value, self::PER_ROW_OPTIONS, true) ? $value : self::PER_ROW_DEFAULT;
    }

    private static function perPage(mixed $value): int
    {
        $value = is_numeric($value) ? (int) $value : 0;

        return $value >= self::PER_PAGE_MIN && $value <= self::PER_PAGE_MAX ? $value : self::PER_PAGE_DEFAULT;
    }
}
