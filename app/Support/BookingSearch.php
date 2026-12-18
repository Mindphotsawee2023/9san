<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\CourseRegistration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * "Check my booking": one box takes a booking code, a phone number or a name.
 *
 * A code or a phone must be typed in full (a part would list other people's
 * bookings); a name needs 3 letters and only finds bookings from the last 30 days
 * on. Every column searched is indexed, and at most 10 cards come back.
 */
final class BookingSearch
{
    public const MAX_RESULTS = 10;

    public const NAME_MIN_LENGTH = 3;

    public const NAME_DAYS_BACK = 30;

    /** code | phone | name, or null when there is too little to tell. */
    public static function detect(string $query): ?string
    {
        $query = trim($query);

        return match (true) {
            (bool) preg_match('/^[A-Za-z]{2,4}-/', $query) => 'code',
            (bool) preg_match('/^[+\d\s().\-]+$/', $query) => 'phone',
            mb_strlen($query) >= self::NAME_MIN_LENGTH => 'name',
            default => null,
        };
    }

    /**
     * @return array{type: ?string, hint: ?string, items: Collection<int, array<string, mixed>>}
     */
    public static function find(string $query): array
    {
        $query = trim($query);
        $type = self::detect($query);
        $none = fn (?string $hint) => ['type' => $type, 'hint' => $hint, 'items' => collect()];

        if ($type === 'code') {
            if (! preg_match('/^[A-Za-z]{2,4}-\d{6}-[A-Za-z0-9]{5}$/', $query)) {
                return $none(__('พิมพ์รหัสจองให้ครบ เช่น WS-261219-K7M3Q'));
            }
            $code = strtoupper($query);

            return ['type' => $type, 'hint' => null, 'items' => self::collect(
                fn (Builder $q) => $q->where('code', $code),
                fn (Builder $q) => $q->where('code', $code),
            )];
        }

        if ($type === 'phone') {
            $digits = phone_digits($query);
            if (strlen($digits) < 9 || strlen($digits) > 10) {
                return $none(__('พิมพ์เบอร์โทรให้ครบ 9–10 หลัก'));
            }

            return ['type' => $type, 'hint' => null, 'items' => self::collect(
                fn (Builder $q) => $q->where('phone_digits', $digits),
                fn (Builder $q) => $q->where('phone_digits', $digits),
            )];
        }

        if ($type === 'name') {
            $since = today()->subDays(self::NAME_DAYS_BACK);
            $starts = fn (string $column) => fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where($column, 'like', self::likePrefix($query))
                ->orWhere($column, 'like', self::likePrefix('คุณ'.$query)));

            return ['type' => $type, 'hint' => null, 'items' => self::collect(
                fn (Builder $q) => $starts('customer_name')($q)->whereDate('date', '>=', $since),
                fn (Builder $q) => $starts('name')($q)->where(fn (Builder $w) => $w
                    ->whereHas('session', fn (Builder $s) => $s->whereDate('date', '>=', $since))
                    ->orWhere(fn (Builder $n) => $n->whereNull('course_session_id')->where('created_at', '>=', $since))),
            )];
        }

        return $none(__('พิมพ์อย่างน้อย :count ตัวอักษร', ['count' => self::NAME_MIN_LENGTH]));
    }

    /**
     * Bookings and registrations matching the two filters, newest date first, as cards.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private static function collect(\Closure $bookings, \Closure $registrations): Collection
    {
        $found = $bookings(Booking::query()->with(['area', 'timeSlot']))
            ->orderByDesc('date')->limit(self::MAX_RESULTS)->get()
            ->concat($registrations(CourseRegistration::query()->with(['course', 'session']))
                ->latest()->limit(self::MAX_RESULTS)->get());

        return $found->map(fn ($record) => Ticket::track($record))
            ->sortByDesc(fn (array $card) => $card['date'] ?? '')
            ->take(self::MAX_RESULTS)
            ->values();
    }

    /** "q%" with LIKE's own wildcards escaped. */
    private static function likePrefix(string $text): string
    {
        return addcslashes($text, '%_\\').'%';
    }
}
