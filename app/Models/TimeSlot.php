<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

class TimeSlot extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    public array $translatable = ['label'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'hours' => 'decimal:1',
            'price' => 'decimal:2',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function closures(): HasMany
    {
        return $this->hasMany(ClosedDate::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order');
    }

    /** Whether two slots share any time, e.g. "morning" (9–12) and "h10" (10–11). */
    public function overlaps(self $other): bool
    {
        return $this->start_time < $other->end_time && $other->start_time < $this->end_time;
    }

    /**
     * Open for booking on the given date and area: the slot is switched on and
     * no closure covers that whole day, that slot, or that area.
     */
    public function isOpenOn(Carbon|string $date, ?int $areaId = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return ! ClosedDate::covering($date, $this->id, $areaId)->exists();
    }
}
