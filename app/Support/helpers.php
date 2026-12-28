<?php

use Illuminate\Support\Carbon;

if (! function_exists('localized')) {
    /**
     * Pick the current-language text from a {th, en, zh} array stored in settings.
     * Falls back to Thai, then to the first non-empty language.
     */
    function localized(mixed $value, ?string $locale = null): string
    {
        if (! is_array($value)) {
            return (string) ($value ?? '');
        }

        $locale ??= app()->getLocale();
        foreach ([$locale, 'th', ...array_keys($value)] as $key) {
            if (filled($value[$key] ?? null)) {
                return (string) $value[$key];
            }
        }

        return '';
    }
}

if (! function_exists('display_date')) {
    /**
     * A date in the current language; Thai uses the Buddhist year (2569).
     * $format uses Carbon translatedFormat letters, without the year.
     */
    function display_date(DateTimeInterface $date, string $format = 'l j F', bool $withYear = true): string
    {
        $date = Carbon::instance($date);
        $text = $date->translatedFormat($format);
        if (! $withYear) {
            return $text;
        }

        return $text.' '.(app()->getLocale() === 'th' ? $date->year + 543 : $date->year);
    }
}

if (! function_exists('phone_digits')) {
    /** Digits of a Thai phone number, with +66 turned back into a leading 0. */
    function phone_digits(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if (str_starts_with($digits, '66') && strlen($digits) === 11) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits;
    }
}

if (! function_exists('short_name')) {
    /** First name plus the first letter of the surname, e.g. "สมใจ ใ." */
    function short_name(?string $name): string
    {
        $parts = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
        if (! $parts) {
            return '';
        }
        $first = array_shift($parts);

        return $parts ? $first.' '.mb_substr($parts[0], 0, 1).'.' : $first;
    }
}

if (! function_exists('money_text')) {
    /** "1,250" or "119.50": baht with satang only when there are some. */
    function money_text(float|int|string|null $amount): string
    {
        $amount = round((float) $amount, 2);

        return number_format($amount, fmod($amount, 1.0) == 0.0 ? 0 : 2);
    }
}

if (! function_exists('media_url')) {
    /** Public URL of an uploaded file (storage) or a bundled image (images/...). */
    function media_url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return str_starts_with($path, 'images/') ? asset($path) : asset('storage/'.ltrim($path, '/'));
    }
}

if (! function_exists('safe_url')) {
    /** The URL when it is http(s), otherwise null (blocks javascript: and similar). */
    function safe_url(?string $url): ?string
    {
        $url = trim((string) $url);
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) && filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }
}
