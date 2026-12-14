<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Booking;
use App\Models\ClosedDate;
use App\Models\Setting;
use App\Models\TimeSlot;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Decides which time slots can still be booked, following the V455 rules:
 * within the booking window, on an open weekday, not closed by the owner,
 * not already started today, and not overlapping a booking that holds the area.
 */
class BookingAvailability
{
    public function windowDays(): int
    {
        return (int) Setting::get('booking', 'booking_window_days', 90);
    }

    /** @return list<int> weekdays, 0 = Sunday */
    public function openDays(): array
    {
        return array_map('intval', Setting::get('booking', 'open_days', [0, 4, 5, 6]));
    }

    public function firstDate(): Carbon
    {
        return today();
    }

    public function lastDate(): Carbon
    {
        return today()->addDays($this->windowDays());
    }

    /** Why the whole day cannot be booked, or null when it is open. */
    public function dayClosedReason(Carbon $date): ?string
    {
        if ($date->lt($this->firstDate()) || $date->gt($this->lastDate())) {
            return __('เลือกวันภายใน :days วันนับจากวันนี้', ['days' => $this->windowDays()]);
        }

        if (! in_array($date->dayOfWeek, $this->openDays(), true)) {
            return __('วันนี้ปิดให้บริการ');
        }

        $closedAllDay = ClosedDate::whereDate('date', $date)->whereNull('time_slot_id')->whereNull('area_id')->exists();

        return $closedAllDay ? __('วันนี้ปิดให้บริการ') : null;
    }

    /**
     * Open dates from today, for the quick date buttons.
     *
     * @return list<Carbon>
     */
    public function nextOpenDates(int $count): array
    {
        $dates = [];
        for ($date = $this->firstDate(); $date->lte($this->lastDate()) && count($dates) < $count; $date = $date->copy()->addDay()) {
            if ($this->dayClosedReason($date) === null) {
                $dates[] = $date->copy();
            }
        }

        return $dates;
    }

    /**
     * Availability of every slot in every given area on one date.
     *
     * @param  Collection<int, Area>  $areas
     * @return array<int, array{reason: ?string, slots: array<int, bool>}> keyed by area id
     */
    public function forDate(Carbon $date, Collection $areas): array
    {
        $dayReason = $this->dayClosedReason($date);
        $slots = TimeSlot::active()->get();
        $closures = ClosedDate::whereDate('date', $date)->get();
        $bookings = Booking::whereDate('date', $date)
            ->whereIn('status', Booking::HOLDING_STATUSES)
            ->with('timeSlot')
            ->get();
        $startedBefore = $date->isToday() ? now()->format('H:i:s') : null;

        $result = [];
        foreach ($areas as $area) {
            $areaClosed = $closures->contains(fn ($c) => $c->time_slot_id === null && $c->area_id === $area->id);
            $reason = $dayReason ?? ($areaClosed ? __('พื้นที่นี้ปิดในวันที่เลือก') : null);
            $areaBookings = $bookings->where('area_id', $area->id);

            $open = [];
            foreach ($slots as $slot) {
                $open[$slot->id] = $reason === null
                    && ($startedBefore === null || $slot->start_time > $startedBefore)
                    && ! $closures->contains(fn ($c) => $c->time_slot_id === $slot->id && ($c->area_id === null || $c->area_id === $area->id))
                    && ! $areaBookings->contains(function (Booking $booking) use ($slot) {
                        [$start, $end] = $booking->occupiedRange();

                        return $slot->start_time < $end && $start < $slot->end_time;
                    });
            }

            $result[$area->id] = ['reason' => $reason, 'slots' => $open];
        }

        return $result;
    }

    public function isAvailable(Area $area, Carbon $date, TimeSlot $slot): bool
    {
        return $this->forDate($date, collect([$area]))[$area->id]['slots'][$slot->id] ?? false;
    }
}
