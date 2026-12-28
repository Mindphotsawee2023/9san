<?php

namespace App\Models;

use App\Models\Concerns\HasSlipChecks;
use App\Models\Concerns\RecordsPaymentAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** An order for one of "Our Apps", sent with a payment slip and checked by the owner. */
class AppOrder extends Model
{
    use HasSlipChecks;
    use RecordsPaymentAccount;

    public const STATUSES = [
        'pending' => 'รอตรวจสลิป',
        'paid' => 'ชำระแล้ว',
        'cancelled' => 'ยกเลิก',
    ];

    public const SLIP_DIR = 'slips/apps';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'consent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(function (AppOrder $order) {
            if (filled($order->slip_path) && ! str_contains($order->slip_path, '..')) {
                Storage::disk('local')->delete($order->slip_path);
            }
        });
    }

    public function app(): BelongsTo
    {
        return $this->belongsTo(ShowcaseApp::class, 'showcase_app_id');
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', 'pending');
    }

    public function scopePaid(Builder $query): void
    {
        $query->where('status', 'paid');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function slipNeedsCheck(): bool
    {
        return $this->status === 'pending' && filled($this->slip_path);
    }

    public function markPaidBySlip(): void
    {
        $this->markPaid(null);
    }

    public function markPaid(?User $by): void
    {
        $this->update(['status' => 'paid', 'paid_at' => now(), 'checked_by' => $by?->id, 'cancelled_at' => null, 'cancel_reason' => null]);
    }

    public function cancel(?User $by, ?string $reason): void
    {
        $this->update(['status' => 'cancelled', 'cancelled_at' => now(), 'checked_by' => $by?->id, 'cancel_reason' => filled($reason) ? trim($reason) : null]);
    }

    /** Undo a mistaken check: back to "waiting for the slip check". */
    public function reopen(): void
    {
        $this->update(['status' => 'pending', 'paid_at' => null, 'cancelled_at' => null, 'cancel_reason' => null, 'checked_by' => null]);
    }

    /** A new, unused order code such as APP-261215-K7Q2M (no 0/O or 1/I, easy to read out). */
    public static function newCode(): string
    {
        do {
            $suffix = collect(range(1, 5))->map(fn () => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)])->implode('');
            $code = 'APP-'.now()->format('ymd').'-'.$suffix;
        } while (static::where('code', $code)->exists());

        return $code;
    }
}
