<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One automatic slip check (SlipOK) of a booking, course sign-up or app order.
 *
 *   passed  – the slip is real, the amount and receiving account match: marked paid
 *   failed  – the slip was read but something is wrong: an admin decides
 *   error   – SlipOK could not check it right now (bank down, quota, network): retried
 *   skipped – not checked, e.g. a PDF slip: an admin checks it by hand
 */
class SlipCheck extends Model
{
    public const STATUSES = ['passed', 'failed', 'error', 'skipped'];

    /** Short labels for badges and filters. */
    public const STATUS_LABELS = [
        'passed' => 'SlipOK ผ่าน',
        'failed' => 'SlipOK ไม่ผ่าน',
        'error' => 'ตรวจไม่ได้ชั่วคราว',
        'skipped' => 'ต้องตรวจเอง',
    ];

    /** What went wrong, in words an admin understands. */
    public const REASON_LABELS = [
        'amount_mismatch' => 'ยอดไม่ตรง',
        'underpaid' => 'โอนขาด',
        'overpaid' => 'โอนเกิน',
        'wrong_account' => 'โอนผิดบัญชี',
        'unknown_account' => 'ตรวจบัญชีรับเงินไม่ได้',
        'duplicate' => 'สลิปซ้ำ',
        'old_slip' => 'สลิปเก่า',
        'not_slip' => 'ไม่ใช่สลิปโอนเงิน',
        'bank_down' => 'ธนาคารปิดปรับปรุง',
        'delayed' => 'ธนาคารยังไม่ส่งข้อมูล',
        'quota' => 'โควตา SlipOK หมด',
        'config' => 'ตั้งค่า SlipOK ไม่ถูกต้อง',
        'network' => 'เชื่อมต่อ SlipOK ไม่ได้',
        'unknown' => 'SlipOK ตอบกลับผิดปกติ',
        'pdf' => 'สลิปเป็น PDF',
        'missing_file' => 'ไม่พบไฟล์สลิป',
    ];

    /** Bank codes SlipOK uses (sendingBank / receivingBank). */
    public const BANKS = [
        '002' => 'BBL', '004' => 'KBANK', '006' => 'KTB', '011' => 'TTB', '014' => 'SCB',
        '017' => 'CITI', '022' => 'CIMBT', '024' => 'UOBT', '025' => 'BAY', '030' => 'GSB',
        '033' => 'GHB', '034' => 'BAAC', '066' => 'ISBT', '067' => 'TISCO', '069' => 'KKP',
        '070' => 'ICBC', '071' => 'TCRB', '073' => 'LHFG', '098' => 'SME D',
    ];

    public static function bankName(?string $code): ?string
    {
        return $code === null ? null : (self::BANKS[$code] ?? $code);
    }

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expected_amount' => 'decimal:2',
            'trans_at' => 'datetime',
            'retry_after' => 'datetime',
            'payload' => 'array',
            'issues' => 'array',
        ];
    }

    /** Did this check find the given problem (a REASON_LABELS key)? */
    public function hasIssue(string $reason): bool
    {
        return $this->reason === $reason || in_array($reason, (array) $this->issues, true);
    }

    public function checkable(): MorphTo
    {
        return $this->morphTo();
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function passed(): bool
    {
        return $this->status === 'passed';
    }

    /** Badge text: "SlipOK ผ่าน", or the reason, e.g. "โอนขาด 30 ฿" or "โอนผิดบัญชี". */
    public function badgeLabel(): string
    {
        if ($this->status === 'passed') {
            return self::STATUS_LABELS['passed'];
        }
        if (in_array($this->reason, ['amount_mismatch', 'underpaid', 'overpaid'], true) && ($gap = $this->amountGap()) !== null) {
            return ($gap < 0 ? 'โอนขาด ' : 'โอนเกิน ').self::baht(abs($gap)).' ฿';
        }

        return self::REASON_LABELS[$this->reason] ?? self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** Slip amount minus the amount due: below 0 = paid too little, above 0 = too much, null = unknown or equal. */
    public function amountGap(): ?float
    {
        if ($this->amount === null || $this->expected_amount === null) {
            return null;
        }
        $gap = round((float) $this->amount - (float) $this->expected_amount, 2);

        return abs($gap) < 0.005 ? null : $gap;
    }

    /** "30" or "30.50": decimals only when there are satang. */
    public static function baht(float $value): string
    {
        $value = round($value, 2);

        return number_format($value, fmod($value, 1.0) === 0.0 ? 0 : 2);
    }

    public function badgeColor(): string
    {
        return self::statusColor($this->status);
    }

    public static function statusColor(?string $status): string
    {
        return match ($status) {
            'passed' => 'success',
            'failed' => 'danger',
            'error' => 'warning',
            default => 'gray',
        };
    }

    public function badgeIcon(): string
    {
        return match ($this->status) {
            'passed' => '✓',
            'failed' => '✗',
            'error' => '⏱',
            default => '•',
        };
    }
}
