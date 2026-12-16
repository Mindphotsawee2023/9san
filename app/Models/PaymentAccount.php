<?php

namespace App\Models;

use App\Support\Banks;
use App\Support\ThaiNumbers;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * An account for receiving money (admin: ระบบ → บัญชีรับชำระเงิน).
 *
 * Courses, areas and apps pick which accounts they accept. One that picked none,
 * or whose picked accounts are all switched off, shows every active account.
 * Customers choose the account they paid into; it is checked on the server
 * against the accounts that item offers.
 */
class PaymentAccount extends Model
{
    public const QR_DIR = 'payments';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PaymentAccount $account) {
            foreach (['bank_name', 'holder', 'account_number', 'promptpay', 'qr_path'] as $field) {
                $value = trim((string) $account->{$field});
                $account->{$field} = $value === '' ? null : $value;
            }
            // Numbers are kept in their usual written form (App\Support\ThaiNumbers).
            $account->account_number = ThaiNumbers::account($account->account_number);
            $account->promptpay = ThaiNumbers::promptPay($account->promptpay);
            // A listed bank always carries its own name; anything else is "another bank".
            if (Banks::has($account->bank_code)) {
                $account->bank_name = Banks::LIST[$account->bank_code]['th'];
            } else {
                $account->bank_code = null;
            }
        });

        // A replaced or removed QR image is deleted, unless something else still uses it.
        static::updated(function (PaymentAccount $account) {
            if ($account->wasChanged('qr_path')) {
                self::forgetQr($account->getOriginal('qr_path'), $account->id);
            }
        });
        static::deleted(fn (PaymentAccount $account) => self::forgetQr($account->qr_path, $account->id));
    }

    public function courses(): MorphToMany
    {
        return $this->morphedByMany(Course::class, 'payable', 'payment_accountables');
    }

    public function areas(): MorphToMany
    {
        return $this->morphedByMany(Area::class, 'payable', 'payment_accountables');
    }

    public function showcaseApps(): MorphToMany
    {
        return $this->morphedByMany(ShowcaseApp::class, 'payable', 'payment_accountables');
    }

    /** Switched on and with some way to pay: an account number, PromptPay or a QR code. */
    public function scopeUsable(Builder $query): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNotNull('account_number')->orWhereNotNull('promptpay')->orWhereNotNull('qr_path'))
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function isUsable(): bool
    {
        return $this->is_active && (filled($this->account_number) || filled($this->promptpay) || filled($this->qr_path));
    }

    /**
     * The accounts a customer may pay into for this course, area or app.
     * Never throws: if the tables are missing (code uploaded before the SQL),
     * the error is logged and no account is offered.
     *
     * @return Collection<int, PaymentAccount>
     */
    public static function forPayable(?Model $payable): Collection
    {
        try {
            if ($payable && method_exists($payable, 'paymentAccounts')) {
                $chosen = $payable->paymentAccounts()->usable()->get();
                if ($chosen->isNotEmpty()) {
                    return $chosen;
                }
            }

            return static::query()->usable()->get();
        } catch (Throwable $e) {
            report($e);

            return new Collection;
        }
    }

    /** True when there is at least one active account anyone can pay into. */
    public static function anyUsable(): bool
    {
        try {
            return static::query()->usable()->exists();
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Logo URL of a listed bank, or null. */
    public function bankLogo(): ?string
    {
        return Banks::logo($this->bank_code);
    }

    /** Short bank code such as "KBank", or null for another bank. */
    public function bankAbbr(): ?string
    {
        return Banks::abbr($this->bank_code);
    }

    /** Bank name for the visitor's language (listed banks); otherwise the name typed by the admin. */
    public function bankDisplayName(): string
    {
        return Banks::name($this->bank_code) ?? (string) $this->bank_name;
    }

    /** Account number as it is usually written (also for accounts saved before formatting existed). */
    public function accountNumberDisplay(): ?string
    {
        return ThaiNumbers::account($this->account_number);
    }

    public function promptPayDisplay(): ?string
    {
        return ThaiNumbers::promptPay($this->promptpay);
    }

    /** Key that groups accounts by bank on the payment pages: the bank code, or the typed name. */
    public function bankGroupKey(): string
    {
        return Banks::has($this->bank_code) ? $this->bank_code : 'name:'.mb_strtolower(trim((string) $this->bank_name));
    }

    /** One line for admin pages and the saved copy, e.g. "ธนาคารกสิกรไทย (KBank) · 123-4-56789-0 · สวนเรา". */
    public function label(): string
    {
        return collect([
            $this->bank_name.($this->bankAbbr() ? ' ('.$this->bankAbbr().')' : ''),
            $this->accountNumberDisplay() ?: ($this->promptpay ? 'พร้อมเพย์ '.$this->promptPayDisplay() : null),
            $this->holder,
        ])->filter(fn ($part) => filled($part))->implode(' · ');
    }

    private static function forgetQr(?string $path, int $exceptId): void
    {
        // Only images uploaded on the accounts page; course QR codes copied in by the migration stay.
        if (blank($path) || ! str_starts_with($path, self::QR_DIR.'/') || str_contains($path, '..')) {
            return;
        }
        if (static::query()->where('qr_path', $path)->whereKeyNot($exceptId)->exists()) {
            return;
        }
        Storage::disk('public')->delete($path);
    }
}
