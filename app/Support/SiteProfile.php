<?php

namespace App\Support;

use App\Models\Setting;
use Throwable;

/**
 * The site's profile, set on the admin page "โปรไฟล์เว็บไซต์": name, tagline, logo
 * and which languages are switched on. Thai is the main language and always on.
 */
class SiteProfile
{
    public const DEFAULT_NAME = 'Moments along the way';

    public const DEFAULT_TAGLINE = 'GARDEN & SLOW LIVING';

    public const DEFAULT_LOGO = 'images/logo.webp';

    /** Every language the site can show, with its short label for the language menu. */
    public const LOCALES = ['th' => 'TH', 'en' => 'EN', 'zh' => '中文'];

    /** Full names, as shown in the language menu and in admin. */
    public const LOCALE_NAMES = ['th' => 'ไทย', 'en' => 'English', 'zh' => '中文'];

    /** Stored values, read once per request. */
    public static function data(): array
    {
        $request = app()->bound('request') ? request() : null;
        if ($request && $request->attributes->has('site_profile')) {
            return $request->attributes->get('site_profile');
        }

        try {
            $stored = Setting::get('site', 'profile', []);
        } catch (Throwable) {
            $stored = []; // e.g. before the settings table exists
        }
        $data = is_array($stored) ? $stored : [];
        $request?->attributes->set('site_profile', $data);

        return $data;
    }

    /** Forget the per-request copy after the profile is saved. */
    public static function forget(): void
    {
        if (app()->bound('request')) {
            request()->attributes->remove('site_profile');
        }
    }

    public static function name(): string
    {
        return filled(self::data()['name'] ?? null) ? self::data()['name'] : self::DEFAULT_NAME;
    }

    public static function tagline(): string
    {
        $tagline = self::data()['tagline'] ?? null;

        return $tagline === null ? self::DEFAULT_TAGLINE : (string) $tagline;
    }

    public static function logoUrl(): string
    {
        $logo = self::data()['logo'] ?? null;

        return filled($logo) ? (media_url($logo) ?? asset(self::DEFAULT_LOGO)) : asset(self::DEFAULT_LOGO);
    }

    public static function hasCustomLogo(): bool
    {
        return filled(self::data()['logo'] ?? null);
    }

    /** Languages switched on, Thai first: ['th' => 'TH', ...]. */
    public static function locales(): array
    {
        $off = (array) (self::data()['disabled_locales'] ?? []);

        return array_filter(self::LOCALES, fn (string $code) => $code === 'th' || ! in_array($code, $off, true), ARRAY_FILTER_USE_KEY);
    }

    public static function isEnabled(string $locale): bool
    {
        return array_key_exists($locale, self::locales());
    }
}
