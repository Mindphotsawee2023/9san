<?php

namespace App\Models\Concerns;

use App\Models\SlipCheck;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Bookings, course sign-ups and app orders can have their slip checked by SlipOK.
 * Each model says how much is due, whether its slip still needs checking and
 * what "paid" means for it (App\Services\SlipVerifier).
 */
trait HasSlipChecks
{
    public static function bootHasSlipChecks(): void
    {
        static::deleted(fn ($model) => $model->slipChecks()->delete());
    }

    public function slipChecks(): MorphMany
    {
        return $this->morphMany(SlipCheck::class, 'checkable');
    }

    public function latestSlipCheck(): MorphOne
    {
        return $this->morphOne(SlipCheck::class, 'checkable')->latestOfMany();
    }

    /** The amount the slip must show. */
    public function slipExpectedAmount(): float
    {
        return (float) $this->amount;
    }

    /** Code shown to admins when one slip is used twice, e.g. "BK-261225-K7Q2M". */
    public function slipRecordLabel(): string
    {
        return (string) $this->code;
    }

    /** A slip is attached and the payment has not been settled yet. */
    abstract public function slipNeedsCheck(): bool;

    /** The slip passed: mark it paid (and confirm, where that applies). */
    abstract public function markPaidBySlip(): void;
}
