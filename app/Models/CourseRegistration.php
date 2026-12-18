<?php

namespace App\Models;

use App\Models\Concerns\KeepsPhoneDigits;
use App\Models\Concerns\RecordsPaymentAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class CourseRegistration extends Model
{
    use KeepsPhoneDigits;
    use RecordsPaymentAccount;

    /** waitlist = "interested" request when no open session has a seat; it holds no seat. */
    public const STATUSES = ['pending', 'confirmed', 'cancelled', 'completed', 'waitlist'];

    /** Statuses that take a seat in the session. */
    public const HOLDING_STATUSES = ['pending', 'confirmed', 'completed'];

    public const PAYMENT_STATUSES = ['not_required', 'pending', 'verified', 'rejected'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_required' => 'boolean',
            'public_name_consent' => 'boolean',
            'payment_checked_at' => 'datetime',
            'consent_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    public function statusLabel(): string
    {
        return __([
            'pending' => 'รอผู้จัดยืนยัน',
            'confirmed' => 'ยืนยันที่นั่งแล้ว',
            'completed' => 'เรียนจบแล้ว',
            'cancelled' => 'ยกเลิกแล้ว',
            'waitlist' => 'แจ้งความสนใจ',
        ][$this->status] ?? $this->status);
    }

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
        return match ($this->payment_status) {
            'pending' => __('รอตรวจสอบสลิป'),
            'verified' => __('ตรวจสอบการชำระเงินแล้ว'),
            'rejected' => __('สลิปไม่ผ่านการตรวจสอบ กรุณาติดต่อผู้จัด'),
            default => null,
        };
    }

    // ---------------------------------------------------------------- admin steps

    public function canBeConfirmed(): bool
    {
        return $this->status === 'pending' && $this->course_session_id !== null;
    }

    public function canBeCompleted(): bool
    {
        return $this->status === 'confirmed';
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['pending', 'confirmed', 'waitlist'], true);
    }

    public function canCheckPayment(): bool
    {
        return $this->payment_required
            && in_array($this->payment_status, ['pending', 'rejected'], true)
            && $this->status !== 'cancelled';
    }

    public function confirm(User $by): void
    {
        $this->update(['status' => 'confirmed', 'confirmed_by' => $by->id, 'confirmed_at' => now()]);
    }

    public function verifyPayment(User $by): void
    {
        $this->update(['payment_status' => 'verified', 'payment_checked_by' => $by->id, 'payment_checked_at' => now()]);
    }

    /** The slip does not match; the learner sees "please contact the organiser". */
    public function rejectPayment(User $by): void
    {
        $this->update(['payment_status' => 'rejected', 'payment_checked_by' => $by->id, 'payment_checked_at' => now()]);
    }

    public function unverifyPayment(): void
    {
        $this->update(['payment_status' => 'pending', 'payment_checked_by' => null, 'payment_checked_at' => null]);
    }

    public function markCompleted(): void
    {
        $this->update(['status' => 'completed', 'completed_at' => now()]);
    }

    public function cancel(): void
    {
        $this->update(['status' => 'cancelled']);
    }

    public function markRead(): void
    {
        if ($this->read_at === null) {
            $this->forceFill(['read_at' => now()])->saveQuietly();
        }
    }

    /**
     * Give someone who registered interest a seat in a session. The seat count is
     * checked under a lock, as on the public sign-up form.
     */
    public function placeInSession(CourseSession $session): bool
    {
        return DB::transaction(function () use ($session) {
            $locked = CourseSession::whereKey($session->id)->lockForUpdate()->first();
            if (! $locked || $locked->seatsLeft() < 1) {
                return false;
            }

            $paid = ! $locked->course->isFree();
            $this->update([
                'course_session_id' => $locked->id,
                'course_id' => $locked->course_id,
                'status' => 'pending',
                'amount' => $paid ? $locked->course->price : 0,
                'payment_required' => $paid,
                'payment_status' => $paid ? 'pending' : 'not_required',
            ]);

            return true;
        });
    }

    public function scopeUnread(Builder $query): void
    {
        $query->whereNull('read_at');
    }

    public function scopeAwaitingSlipCheck(Builder $query): void
    {
        $query->whereNotNull('slip_path')->where('payment_status', 'pending')->where('status', '!=', 'cancelled');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CourseSession::class, 'course_session_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function paymentChecker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_checked_by');
    }
}
