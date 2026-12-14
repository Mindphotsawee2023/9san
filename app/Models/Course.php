<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class Course extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    public array $translatable = ['title', 'description', 'outline', 'audience', 'venue'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'price' => 'decimal:2',
            'hours' => 'decimal:1',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
        ];
    }

    public function agendaItems(): HasMany
    {
        return $this->hasMany(CourseAgendaItem::class)->orderBy('sort_order');
    }

    public function samples(): HasMany
    {
        return $this->hasMany(CourseSample::class)->orderBy('sort_order');
    }

    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(Instructor::class)->withPivot('is_primary');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(CourseSession::class)->orderBy('date');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(CourseRegistration::class);
    }

    public function isFree(): bool
    {
        return (float) $this->price <= 0;
    }

    /** A paid course can only take sign-ups once the owner has set a bank account. */
    public function acceptsPayment(): bool
    {
        return filled($this->bank_name) && filled($this->bank_account);
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }

    public function mapUrl(): ?string
    {
        if ($this->lat === null || $this->lng === null) {
            return null;
        }

        return 'https://www.google.com/maps/search/?api=1&query='.$this->lat.','.$this->lng;
    }

    /**
     * First names of paid, verified learners who agreed to be listed;
     * the surname is shortened to its first letter (V455 rule).
     *
     * @return list<string>
     */
    public function publicPaidNames(): array
    {
        return $this->registrations()
            ->where('payment_status', 'verified')
            ->where('public_name_consent', true)
            ->whereIn('status', CourseRegistration::HOLDING_STATUSES)
            ->orderBy('payment_checked_at')
            ->pluck('name')
            ->map(fn (string $name) => short_name($name))
            ->all();
    }
}
