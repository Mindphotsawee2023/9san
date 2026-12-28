<?php

namespace App\Models;

use App\Models\Concerns\HasPaymentAccounts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * A paid course takes sign-ups only while it has an account to pay into (HasPaymentAccounts).
 * The old bank_* / payment_qr_url columns are kept for history but no longer used:
 * the migration of 2026-12-17 turned them into payment accounts.
 */
class Course extends Model
{
    use HasPaymentAccounts;
    use HasTranslations;

    protected $guarded = ['id'];

    /** As the column defaults, so a course just made in code prices like one read back. */
    protected $attributes = ['price_mode' => 'single', 'group_price' => 0];

    public array $translatable = ['title', 'description', 'outline', 'audience', 'venue'];

    /** Stored course documents to delete once the row is gone. */
    private array $documentsToForget = [];

    protected static function booted(): void
    {
        // A price the mode does not use is cleared, so it cannot come back by a mode change.
        static::saving(function (Course $course) {
            if (! array_key_exists((string) $course->price_mode, self::PRICE_MODES)) {
                $course->price_mode = 'single';
            }
            // A price set on its own on a free course makes it paid, as before modes existed.
            if ($course->price_mode === 'free' && (float) $course->price > 0 && $course->isDirty('price') && ! $course->isDirty('price_mode')) {
                $course->price_mode = 'single';
            }
            // The mode says what is really on offer (as the migration set it for old courses).
            if (in_array($course->price_mode, ['single', 'both'], true) && (float) $course->price <= 0) {
                $course->price_mode = $course->price_mode === 'both' ? 'group' : 'free';
            }
            if (in_array($course->price_mode, ['group', 'both'], true) && ((float) $course->group_price <= 0 || (int) $course->group_size < 2)) {
                $course->price_mode = $course->price_mode === 'both' ? 'single' : 'free';
            }
            if (in_array($course->price_mode, ['free', 'group'], true)) {
                $course->price = 0;
            }
            if (in_array($course->price_mode, ['free', 'single'], true)) {
                $course->group_price = 0;
                $course->group_size = null;
            }
        });

        // The database drops the document rows with the course; their files go too.
        static::deleting(function (Course $course) {
            $course->documentsToForget = $course->documents()->pluck('file_path')->all();
        });
        static::deleted(function (Course $course) {
            foreach (array_unique($course->documentsToForget) as $path) {
                CourseDocument::forgetFile($path);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'price' => 'decimal:2',
            'group_price' => 'decimal:2',
            'group_size' => 'integer',
            'hours' => 'decimal:1',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'view_count' => 'integer',
            'share_count' => 'integer',
            'like_count' => 'integer',
        ];
    }

    /** The cover shown whole (on a blurred copy of itself) instead of cropped to the frame; choices as for area photos. */
    public function isImageWhole(): bool
    {
        return $this->image_fit === 'contain';
    }

    /** CSS object-position of the cropped cover (AreaImage::FOCUSES); anything unknown is the centre. */
    public function imagePosition(): string
    {
        return AreaImage::positionOf($this->image_focus);
    }

    public function agendaItems(): HasMany
    {
        return $this->hasMany(CourseAgendaItem::class)->orderBy('sort_order');
    }

    public function samples(): HasMany
    {
        return $this->hasMany(CourseSample::class)->orderBy('sort_order');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CourseDocument::class)->orderBy('sort_order');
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

    public function likes(): HasMany
    {
        return $this->hasMany(CourseLike::class);
    }

    /**
     * People signed up (seats held by sign-ups that are not cancelled; a group counts
     * each of its people) and interest notes, as registrants_count and interested_count.
     */
    public function scopeWithSignUpCounts(Builder $query): void
    {
        $query->addSelect(['registrants_count' => CourseRegistration::seatsHeldQuery()->whereColumn('course_id', 'courses.id')])
            ->withCount(['registrations as interested_count' => fn (Builder $q) => $q->where('status', 'waitlist')]);
    }

    /** The same two counts for one course already loaded. */
    public function loadSignUpCounts(): static
    {
        $this->setAttribute('registrants_count', (int) $this->registrations()->whereIn('status', CourseRegistration::HOLDING_STATUSES)->sum('seats'));
        $this->setAttribute('interested_count', $this->registrations()->where('status', 'waitlist')->count());

        return $this;
    }

    // ---------------------------------------------------------------- prices

    /** price is the single price (per person); group_price buys one group of group_size people. */
    public const PRICE_MODES = ['free' => 'เรียนฟรี', 'single' => 'ราคาเดี่ยว', 'group' => 'ราคากลุ่ม', 'both' => 'ทั้งเดี่ยวและกลุ่ม'];

    public function offersSingle(): bool
    {
        return in_array($this->price_mode, ['single', 'both'], true) && (float) $this->price > 0;
    }

    public function offersGroup(): bool
    {
        return in_array($this->price_mode, ['group', 'both'], true)
            && (float) $this->group_price > 0 && (int) $this->group_size >= 2;
    }

    /** Free unless a price is actually offered, so a half-filled price never charges anyone. */
    public function isFree(): bool
    {
        return ! $this->offersSingle() && ! $this->offersGroup();
    }

    /** Both prices on offer: the sign-up form asks which one. */
    public function offersChoice(): bool
    {
        return $this->offersSingle() && $this->offersGroup();
    }

    /** The choice made when none is asked for: single if offered, else group. */
    public function defaultPricing(): string
    {
        return $this->offersSingle() || ! $this->offersGroup() ? 'single' : 'group';
    }

    /**
     * What a sign-up of this kind costs and how many seats it takes; null when the
     * course does not offer it. A free course is one person, no charge.
     *
     * @return array{pricing: string, amount: float, seats: int}|null
     */
    public function offer(string $pricing): ?array
    {
        if ($this->isFree()) {
            return $pricing === 'single' ? ['pricing' => 'single', 'amount' => 0.0, 'seats' => 1] : null;
        }

        return match (true) {
            $pricing === 'single' && $this->offersSingle() => ['pricing' => 'single', 'amount' => (float) $this->price, 'seats' => 1],
            $pricing === 'group' && $this->offersGroup() => ['pricing' => 'group', 'amount' => (float) $this->group_price, 'seats' => (int) $this->group_size],
            default => null,
        };
    }

    /** One line for admin lists: "119 บาท/ท่าน · 400 บาท/กลุ่ม 4 ท่าน" or "เรียนฟรี". */
    public function priceSummary(): string
    {
        $parts = [];
        if ($this->offersSingle()) {
            $parts[] = money_text($this->price).' บาท/ท่าน';
        }
        $group = $this->offer('group');
        if ($group) {
            $parts[] = money_text($group['amount']).' บาท/กลุ่ม '.$group['seats'].' ท่าน';
        }

        return $parts ? implode(' · ', $parts) : 'เรียนฟรี';
    }

    /** Fewest seats a sign-up takes: a session with fewer left cannot take one. */
    public function minSeats(): int
    {
        return $this->offer('single') ? 1 : (int) ($this->offer('group')['seats'] ?? 1);
    }

    /** Whole percent a group saves against everyone paying the single price; null when it saves nothing. */
    public function groupSavingPercent(): ?int
    {
        if (! $this->offersChoice()) {
            return null;
        }
        $full = (float) $this->price * (int) $this->group_size;
        $percent = (int) floor((1 - (float) $this->group_price / $full) * 100);

        return $percent >= 1 ? $percent : null;
    }

    /** Times the course documents were opened and downloaded, all files together. */
    public function documentTotals(): array
    {
        $documents = $this->relationLoaded('documents') ? $this->documents : $this->documents()->get();

        return ['views' => (int) $documents->sum('view_count'), 'downloads' => (int) $documents->sum('download_count')];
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
