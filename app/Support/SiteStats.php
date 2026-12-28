<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\CourseRegistration;
use App\Models\PageVisit;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Visitor and booking counts for the home page hero. Counted at most every
 * 10 minutes so busy days do not slow the page, and the owner can switch them off
 * or show them only once visits reach a minimum.
 */
class SiteStats
{
    public const CACHE_KEY = 'site-stats';

    public const DEFAULTS = ['enabled' => true, 'min_visitors' => 0];

    /** @return array{enabled: bool, min_visitors: int} */
    public static function settings(): array
    {
        $saved = Setting::get('pages', 'home_stats', []);

        return [
            'enabled' => (bool) ($saved['enabled'] ?? self::DEFAULTS['enabled']),
            'min_visitors' => max(0, (int) ($saved['min_visitors'] ?? self::DEFAULTS['min_visitors'])),
        ];
    }

    /** @return array{visitors: int, bookings: int, learners: int, today: int} */
    public static function counts(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(10), fn () => self::count());
    }

    /** @return array{visitors: int, bookings: int, learners: int, today: int} */
    public static function count(): array
    {
        return [
            // One row per visitor per day, so this is "visits by different people per day", summed.
            'visitors' => PageVisit::count(),
            // Space bookings that still stand.
            'bookings' => Booking::whereIn('status', Booking::HOLDING_STATUSES)->count(),
            // Learners holding a seat (a group counts each of its people); waitlist is interest, not a place.
            'learners' => (int) CourseRegistration::whereIn('status', CourseRegistration::HOLDING_STATUSES)->sum('seats'),
            'today' => PageVisit::whereDate('visited_on', today())->count(),
        ];
    }

    /** The counts to show on the home page, or null while they should stay hidden. */
    public static function forHome(): ?array
    {
        $settings = self::settings();
        if (! $settings['enabled']) {
            return null;
        }

        $counts = self::counts();

        return $counts['visitors'] >= $settings['min_visitors'] ? $counts : null;
    }
}
