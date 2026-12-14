<?php

namespace App\Filament\Support;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Illuminate\Database\Eloquent\Model;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;

/**
 * One field per site language (Thai, English, Chinese) for a value stored as
 * {th, en, zh}. Thai is the main language; the others fall back to Thai when empty.
 */
class TranslatableFields
{
    public const LOCALES = ['th' => 'ไทย', 'en' => 'English', 'zh' => '中文'];

    public static function make(string $key, string $label, bool $textarea = false, bool $required = true, int $maxLength = 255): Fieldset
    {
        $fields = [];
        foreach (self::LOCALES as $locale => $language) {
            $field = $textarea
                ? Textarea::make("{$key}.{$locale}")->rows(4)->autosize()
                : TextInput::make("{$key}.{$locale}");

            $fields[] = $field
                ->label($language)
                ->maxLength($maxLength)
                ->required($required && $locale === 'th')
                ->placeholder($locale === 'th' ? null : 'เว้นว่างได้ จะแสดงภาษาไทยแทน');
        }

        return Fieldset::make($label)
            ->schema($fields)
            ->columns($textarea ? 1 : ['default' => 1, 'lg' => 3]);
    }

    /**
     * A relationship repeater loads and saves its rows itself, bypassing the page's
     * SavesTranslations: decode the stored JSON for the form, and save every
     * language at once so one cleared later disappears too.
     *
     * @param  list<string>  $keys
     */
    public static function inRepeater(Repeater $repeater, array $keys): Repeater
    {
        return $repeater
            ->mutateRelationshipDataBeforeFillUsing(function (array $data) use ($keys) {
                foreach ($keys as $key) {
                    $value = $data[$key] ?? null;
                    $decoded = is_string($value) ? json_decode($value, true) : $value;
                    $data[$key] = is_array($decoded) ? $decoded : (filled($value) ? ['th' => $value] : []);
                }

                return $data;
            })
            ->mutateRelationshipDataBeforeCreateUsing(function (array $data) use ($keys) {
                foreach ($keys as $key) {
                    $data[$key] = self::clean($data[$key] ?? []);
                }

                return $data;
            })
            ->mutateRelationshipDataBeforeSaveUsing(function (array $data, Model $record) use ($keys) {
                foreach ($keys as $key) {
                    $record->replaceTranslations($key, self::clean($data[$key] ?? []));
                    unset($data[$key]);
                }

                return $data;
            });
    }

    /** Drop empty languages so the site falls back to Thai instead of showing blanks. */
    public static function clean(mixed $value): array
    {
        return array_filter(
            array_map(fn ($text) => is_string($text) ? trim($text) : $text, (array) $value),
            fn ($text) => filled($text),
        );
    }
}
