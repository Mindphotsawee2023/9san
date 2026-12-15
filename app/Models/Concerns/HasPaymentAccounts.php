<?php

namespace App\Models\Concerns;

use App\Models\PaymentAccount;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/** For things people pay for (courses, areas, apps): the accounts they accept. */
trait HasPaymentAccounts
{
    /** @var Collection<int, PaymentAccount>|null */
    private ?Collection $offeredAccounts = null;

    /** Morph links have no foreign key, so remove them with the record. */
    public static function bootHasPaymentAccounts(): void
    {
        static::deleted(fn ($model) => $model->paymentAccounts()->detach());
    }

    public function paymentAccounts(): MorphToMany
    {
        return $this->morphToMany(PaymentAccount::class, 'payable', 'payment_accountables')
            ->orderBy('sort_order')
            ->orderBy('payment_accounts.id');
    }

    /**
     * Accounts shown to the customer (see PaymentAccount::forPayable), looked up once per request.
     *
     * @return Collection<int, PaymentAccount>
     */
    public function offeredPaymentAccounts(): Collection
    {
        return $this->offeredAccounts ??= PaymentAccount::forPayable($this);
    }

    public function acceptsPayment(): bool
    {
        return $this->offeredPaymentAccounts()->isNotEmpty();
    }

    /** The offered account with this id, or null: customers cannot pick anything else. */
    public function findOfferedPaymentAccount(mixed $id): ?PaymentAccount
    {
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? null : $this->offeredPaymentAccounts()->firstWhere('id', $id);
    }
}
