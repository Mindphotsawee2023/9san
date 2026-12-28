<?php

namespace App\Models;

use App\Models\Concerns\HasSlipChecks;
use App\Models\Concerns\KeepsPhoneDigits;
use App\Models\Concerns\RecordsPaymentAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class CourseRegistration extends Model
{
    use HasSlipChecks;
    use KeepsPhoneDigits;
    use RecordsPaymentAccount;

    /** waitlist = "interested" request when no open session has a seat; it holds no seat. */
    public const STATUSES = ['pending', 'confirmed', 'cancelled', 'completed', 'waitlist'];

    /** Statuses that take a seat in the session. */
    public const HOLDING_STATUSES = ['pending', 'confirmed', 'completed'];

    public const PAYMENT_STATUSES = ['not_required', 'pending', 'verified', 'rejected'];

    /** single = one person; group = one group at the course's group price (seats = its people). */
    public const PRICINGS = ['single', 'group'];

    protected $guarded = ['id'];

    protected $attributes = ['pricing' => 'single', 'seats' => 1];

    /**
     * Seats held (statuses that hold one), never null; constrain it with whereColumn
     * to put it in a select as a subquery.
     */
    public static function seatsHeldQuery(): Builder
    {
        return static::query()->selectRaw('coalesce(sum(seats), 0)')->whereIn('status', self::HOLDING_STATUSES);
    }

    public function isGroup(): bool
    {
        return $this->pricing === 'group';
    }

    /** "เดี่ยว" or "กลุ่ม 4 ท่าน". */
    public function pricingLabel(): string
    {
        return $this->isGroup() ? __('กลุ่ม :count ท่าน', ['count' => $this->seats]) : __('เดี่ยว');
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'seats' => 'integer',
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

    /** $by is null when the system did it (a slip that passed SlipOK). */
    public function confirm(?User $by): void
    {
        $this->update(['status' => 'confirmed', 'confirmed_by' => $by?->id, 'confirmed_at' => now()]);
    }

    public function verifyPayment(?User $by): void
    {
        $this->update(['payment_status' => 'verified', 'payment_checked_by' => $by?->id, 'payment_checked_at' => now()]);
    }

    /** Waiting for a check; a slip an admin already rejected is left to the admin. */
    public function slipNeedsCheck(): bool
    {
        return $this->payment_required && filled($this->slip_path)
            && $this->payment_status === 'pending' && $this->status !== 'cancelled';
    }

    public function markPaidBySlip(): void
    {
        $this->verifyPayment(null);
        if ($this->canBeConfirmed()) {
            $this->confirm(null);
        }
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
     * Give someone who registered interest a seat in a session, at the course's usual
     * price (single when offered, else one group). The seats are checked under a lock,
     * as on the public sign-up form.
     */
    public function placeInSession(CourseSession $session): bool
    {
        return DB::transaction(function () use ($session) {
            $locked = CourseSession::whereKey($session->id)->lockForUpdate()->first();
            // Only a session of the course this person asked about.
            if (! $locked || ($this->course_id && $locked->course_id !== $this->course_id)) {
                return false;
            }
            $course = $locked->course;
            $offer = $course?->offer($course->defaultPricing());
            // Only someone waiting: a sign-up already in a session keeps its seat and price.
            if ($this->status !== 'waitlist') {
                return false;
            }
            if (! $offer || $locked->seatsLeft() < $offer['seats']) {
                return false;
            }

            $paid = $offer['amount'] > 0;
            $this->update([
                'course_session_id' => $locked->id,
                'course_id' => $locked->course_id,
                'status' => 'pending',
                'pricing' => $offer['pricing'],
                'seats' => $offer['seats'],
                'amount' => $offer['amount'],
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
