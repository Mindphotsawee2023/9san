<?php

namespace App\Models;

use App\Models\Concerns\HasPaymentAccounts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class Area extends Model
{
    use HasPaymentAccounts;
    use HasTranslations;

    protected $guarded = ['id'];

    public array $translatable = ['name', 'description'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'exclusive' => 'boolean',
            'capacity' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    public function images(): HasMany
    {
        return $this->hasMany(AreaImage::class)->orderBy('sort_order');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }

    /** Areas that customers can book now: switched on and not archived. */
    public function scopeBookable(Builder $query): void
    {
        $query->where('is_active', true)->whereNull('archived_at')->orderBy('sort_order');
    }
}
