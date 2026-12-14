<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseSession extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(CourseRegistration::class);
    }

    /** Sessions people can still sign up for: switched on and not in the past. */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('is_active', true)->whereDate('date', '>=', today())->orderBy('date')->orderBy('start_time');
    }

    /** Adds taken_seats, counting registrations that hold a seat. */
    public function scopeWithTakenSeats(Builder $query): void
    {
        $query->withCount(['registrations as taken_seats' => fn (Builder $q) => $q->whereIn('status', CourseRegistration::HOLDING_STATUSES)]);
    }

    public function seatsLeft(): int
    {
        $taken = $this->taken_seats
            ?? $this->registrations()->whereIn('status', CourseRegistration::HOLDING_STATUSES)->count();

        return max(0, $this->capacity - $taken);
    }

    public function timeRange(): string
    {
        if (! $this->start_time) {
            return '';
        }

        return substr($this->start_time, 0, 5).($this->end_time ? '–'.substr($this->end_time, 0, 5) : '');
    }
}
