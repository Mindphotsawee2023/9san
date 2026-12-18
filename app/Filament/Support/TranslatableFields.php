<?php

namespace App\Filament\Support;

use App\Support\SiteProfile;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Illuminate\Database\Eloquent\Model;

/**
 * One field per site language (Thai, English, Chinese) for a value stored as
 * {th, en, zh}. Thai is the main language; the others fall back to Thai when empty.
 *
 * Languages switched off in the site profile are hidden, but their stored text is
 * kept and saved back unchanged, so switching a language on again shows it as before.
 */
class TranslatableFields
{
    public const LOCALES = SiteProfile::LOCALE_NAMES;

    /**
     * With $counter, the limit is checked on save instead of by the browser's maxlength,
     * which silently cuts pasted text; a live "used / limit" count shows under each field.
     * $maxLength may then be a closure, so the limit can come from another field.
     */
    public static function make(string $key, string $label, bool $textarea = false, bool $required = true, int|Closure $maxLength = 255, bool $counter = false): Fieldset
    {
        $enabled = SiteProfile::locales();
        $fields = [];
        foreach (self::LOCALES as $locale => $language) {
            $field = $textarea
                ? Textarea::make("{$key}.{$locale}")->rows(4)->autosize()
                : TextInput::make("{$key}.{$locale}");

            $field = $counter ? self::withCounter($field, $maxLength) : $field->maxLength($maxLength);

            $fields[] = $field
                ->label($language)
                ->required($required && $locale === 'th')
                ->placeholder($locale === 'th' ? null : 'เว้นว่างได้ จะแสดงภาษาไทยแทน')
                ->hidden(! array_key_exists($locale, $enabled))
                ->dehydratedWhenHidden();
        }

        return Fieldset::make($label)
            ->schema($fields)
            ->columns($textarea ? 1 : ['default' => 1, 'lg' => count($enabled)]);
    }

    private static function withCounter(Textarea|TextInput $field, int|Closure $maxLength): Textarea|TextInput
    {
        $limit = fn (): int => (int) value($maxLength);
        $length = fn (?string $state): int => mb_strlen((string) $state);

        return $field
            ->live(debounce: 700)
            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail) use ($limit, $length): void {
                if (is_string($value) && $length($value) > $limit()) {
                    $fail('ข้อความยาวเกินกำหนด ('.number_format($limit()).' ตัวอักษร) กรุณาตัดให้สั้นลง หรือเพิ่มจำนวนตัวอักษรสูงสุด');
                }
            })
            ->hint(fn (?string $state) => 'ใช้ไป '.number_format($length($state)).' / '.number_format($limit()).' ตัวอักษร')
            ->hintColor(fn (?string $state) => $length($state) > $limit() ? 'danger' : 'gray');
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
