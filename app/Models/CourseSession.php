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

    /** Adds taken_seats: seats held by sign-ups, a group counting each of its people. */
    public function scopeWithTakenSeats(Builder $query): void
    {
        $query->addSelect(['taken_seats' => CourseRegistration::seatsHeldQuery()->whereColumn('course_session_id', 'course_sessions.id')]);
    }

    public function takenSeats(): int
    {
        return array_key_exists('taken_seats', $this->attributes)
            ? (int) $this->taken_seats
            : (int) $this->registrations()->whereIn('status', CourseRegistration::HOLDING_STATUSES)->sum('seats');
    }

    public function seatsLeft(): int
    {
        return max(0, $this->capacity - $this->takenSeats());
    }

    public function timeRange(): string
    {
        if (! $this->start_time) {
            return '';
        }

        return substr($this->start_time, 0, 5).($this->end_time ? '–'.substr($this->end_time, 0, 5) : '');
    }
}
