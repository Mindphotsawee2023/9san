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
 * not already started today, and with a seat left: an area shares its seats among
 * bookings up to its capacity, unless it is exclusive (one booking takes it whole).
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
     * Availability of every slot in every given area on one date: whether it can be
     * booked, and how many seats are left in it.
     *
     * @param  Collection<int, Area>  $areas
     * @return array<int, array{reason: ?string, slots: array<int, bool>, seats: array<int, int>}> keyed by area id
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
            $seats = [];
            foreach ($slots as $slot) {
                $bookable = $reason === null
                    && ($startedBefore === null || $slot->start_time > $startedBefore)
                    && ! $closures->contains(fn ($c) => $c->time_slot_id === $slot->id && ($c->area_id === null || $c->area_id === $area->id));
                $left = $bookable ? $this->seatsLeft($area, $slot, $areaBookings) : 0;

                $open[$slot->id] = $left > 0;
                $seats[$slot->id] = $left;
            }

            $result[$area->id] = ['reason' => $reason, 'slots' => $open, 'seats' => $seats];
        }

        return $result;
    }

    /** Seats still free in the slot, 0 when it cannot take one more person. */
    public function seatsLeftFor(Area $area, Carbon $date, TimeSlot $slot): int
    {
        return $this->forDate($date, collect([$area]))[$area->id]['seats'][$slot->id] ?? 0;
    }

    /**
     * Slots of different lengths overlap (an hour inside a half day), so the people
     * counted are the most who are there at the same moment during the slot.
     * An exclusive area is taken whole by any overlapping booking.
     *
     * @param  Collection<int, Booking>  $bookings  holding bookings of this area on the date
     */
    private function seatsLeft(Area $area, TimeSlot $slot, Collection $bookings): int
    {
        $overlapping = $bookings->map(function (Booking $booking) use ($slot) {
            [$start, $end] = $booking->occupiedRange();

            return $slot->start_time < $end && $start < $slot->end_time
                ? ['start' => max($start, $slot->start_time), 'end' => $end, 'guests' => max(1, (int) $booking->guests)]
                : null;
        })->filter();

        if ($area->exclusive) {
            return $overlapping->isEmpty() ? $area->capacity : 0;
        }

        // The number present only rises when a booking starts, so the peak is at one of those moments.
        $peak = $overlapping->map(fn (array $at) => $overlapping
            ->filter(fn (array $b) => $b['start'] <= $at['start'] && $at['start'] < $b['end'])
            ->sum('guests'))->max() ?? 0;

        return max(0, $area->capacity - $peak);
    }
}
