<?php

namespace App\Models;

use App\Models\Concerns\HasSlipChecks;
use App\Models\Concerns\KeepsPhoneDigits;
use App\Models\Concerns\RecordsPaymentAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Booking extends Model
{
    use HasSlipChecks;
    use KeepsPhoneDigits;
    use RecordsPaymentAccount;

    public const STATUSES = ['pending', 'confirmed', 'completed', 'cancelled'];

    public const PAYMENT_STATUSES = ['unverified', 'verified'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
            'payment_checked_at' => 'datetime',
            'cancellation_accepted_at' => 'datetime',
            'consent_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)->withPivot(['quantity', 'unit_price'])->withTimestamps();
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function paymentChecker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_checked_by');
    }

    public function statusLabel(): string
    {
        return __([
            'pending' => 'รอเจ้าของสวนยืนยัน',
            'confirmed' => 'ยืนยันแล้ว',
            'completed' => 'ใช้บริการแล้ว',
            'cancelled' => 'ยกเลิกแล้ว',
        ][$this->status] ?? $this->status);
    }

    /** Colour of the status chip: pending, open (good) or closed. */
    public function statusState(): string
    {
        return match ($this->status) {
            'confirmed', 'completed' => 'open',
            'cancelled' => 'closed',
            default => 'pending',
        };
    }

    public function paymentLabel(): ?string
    {
        if ($this->payment_status === 'verified') {
            return __('ตรวจสอบการชำระเงินแล้ว');
        }

        return $this->slip_path ? __('รอตรวจสอบสลิป') : __('ยังไม่ได้แนบหลักฐานการชำระเงิน');
    }

    /** Payment state for admin badges: verified, waiting (slip sent) or none. */
    public function paymentState(): string
    {
        return match (true) {
            $this->payment_status === 'verified' => 'verified',
            filled($this->slip_path) => 'waiting',
            default => 'none',
        };
    }

    /** Time slot label, or the V455 half-day name for imported bookings. */
    public function slotLabel(): string
    {
        if ($this->timeSlot) {
            return (string) $this->timeSlot->label;
        }

        return [
            'morning' => 'ช่วงเช้า 09:00–13:00',
            'afternoon' => 'ช่วงบ่าย 13:00–17:00',
            'full' => 'เต็มวัน 09:00–17:00',
        ][$this->legacy_slot] ?? '—';
    }

    /** Short time range for tables, e.g. "09:00–16:00". */
    public function timeRange(): string
    {
        [$start, $end] = $this->occupiedRange();

        return $start === '00:00:00' ? '—' : substr($start, 0, 5).'–'.substr($end, 0, 5);
    }

    // ------------------------------------------------------------------
    // Status changes made from the admin panel.
    // ------------------------------------------------------------------

    public function canBeConfirmed(): bool
    {
        return $this->status === 'pending';
    }

    public function canBeCompleted(): bool
    {
        return $this->status === 'confirmed';
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'], true);
    }

    public function canVerifyPayment(): bool
    {
        return $this->payment_status !== 'verified' && $this->status !== 'cancelled';
    }

    /** $by is null when the system did it (a slip that passed SlipOK). */
    public function confirm(?User $by): void
    {
        $this->update(['status' => 'confirmed', 'confirmed_by' => $by?->id, 'confirmed_at' => now()]);
    }

    public function verifyPayment(?User $by): void
    {
        $this->update(['payment_status' => 'verified', 'payment_checked_by' => $by?->id, 'payment_checked_at' => now()]);
    }

    public function slipNeedsCheck(): bool
    {
        return filled($this->slip_path) && (float) $this->amount > 0 && $this->canVerifyPayment();
    }

    public function markPaidBySlip(): void
    {
        $this->verifyPayment(null);
        if ($this->canBeConfirmed()) {
            $this->confirm(null);
        }
    }

    /** Undo a payment check made by mistake. */
    public function unverifyPayment(): void
    {
        $this->update(['payment_status' => 'unverified', 'payment_checked_by' => null, 'payment_checked_at' => null]);
    }

    public function markCompleted(?int $actualGuests = null): void
    {
        $this->update(['status' => 'completed', 'completed_at' => now(), 'actual_guests' => $actualGuests]);
    }

    /** Cancelling frees the time slot for other people. */
    public function cancel(): void
    {
        $this->update(['status' => 'cancelled', 'cancelled_at' => now()]);
    }

    public function scopeHolding(Builder $query): Builder
    {
        return $query->whereIn('status', self::HOLDING_STATUSES);
    }

    /** Slip sent but not checked yet. */
    public function scopeAwaitingSlipCheck(Builder $query): Builder
    {
        return $query->whereNotNull('slip_path')
            ->where('payment_status', '!=', 'verified')
            ->where('status', '!=', 'cancelled');
    }

    /** Statuses that hold the slot, so nobody else can book it. */
    public const HOLDING_STATUSES = ['pending', 'confirmed', 'completed'];

    /** V455 legacy bookings used wider half-day ranges than the workspace slots. */
    private const LEGACY_RANGES = [
        'morning' => ['09:00:00', '13:00:00'],
        'afternoon' => ['13:00:00', '17:00:00'],
        'full' => ['09:00:00', '17:00:00'],
    ];

    /**
     * The time this booking blocks, as [start, end] "H:i:s" strings.
     * A booking with no known time blocks the whole day.
     *
     * @return array{0: string, 1: string}
     */
    public function occupiedRange(): array
    {
        if ($this->timeSlot) {
            return [$this->timeSlot->start_time, $this->timeSlot->end_time];
        }

        return self::LEGACY_RANGES[$this->legacy_slot] ?? ['00:00:00', '23:59:59'];
    }
}
