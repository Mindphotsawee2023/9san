<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * A closure for one date. Empty time_slot_id closes the whole day;
 * empty area_id closes every area.
 */
class ClosedDate extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Bookings still holding a place that this closure now blocks, so the
     * owner knows whom to contact. A slot closure also hits overlapping slots.
     */
    public function affectedBookings(): Collection
    {
        $closedSlot = $this->timeSlot;

        return Booking::query()
            ->holding()
            ->whereDate('date', $this->date)
            ->when($this->area_id, fn (Builder $q) => $q->where('area_id', $this->area_id))
            ->with(['timeSlot', 'area'])
            ->orderBy('code')
            ->get()
            ->filter(function (Booking $booking) use ($closedSlot) {
                if (! $closedSlot) {
                    return true;
                }

                [$start, $end] = $booking->occupiedRange();

                return $closedSlot->start_time < $end && $start < $closedSlot->end_time;
            })
            ->values();
    }

    /** Closures that block the given date, and optionally a slot and an area. */
    public function scopeCovering(Builder $query, Carbon|string $date, ?int $timeSlotId = null, ?int $areaId = null): void
    {
        $query->whereDate('date', $date)
            ->where(fn (Builder $q) => $q->whereNull('time_slot_id')->when($timeSlotId, fn ($q) => $q->orWhere('time_slot_id', $timeSlotId)))
            ->where(fn (Builder $q) => $q->whereNull('area_id')->when($areaId, fn ($q) => $q->orWhere('area_id', $areaId)));
    }
}
