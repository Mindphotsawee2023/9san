<?php

namespace App\Models\Concerns;

use App\Models\PaymentAccount;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bookings, course sign-ups and app orders remember the account the customer paid into:
 * its id, and a copy of its details so the record stays right if the account
 * is later edited or deleted.
 */
trait RecordsPaymentAccount
{
    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(PaymentAccount::class);
    }

    /** Columns to store for the chosen account (both null when there is none). */
    public static function paymentAccountColumns(?PaymentAccount $account): array
    {
        return [
            'payment_account_id' => $account?->id,
            'payment_account_label' => $account ? mb_substr($account->label(), 0, 255) : null,
        ];
    }
}
