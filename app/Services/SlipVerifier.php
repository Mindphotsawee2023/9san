<?php

namespace App\Services;

use App\Models\Concerns\HasSlipChecks;
use App\Models\PaymentAccount;
use App\Models\SlipCheck;
use App\Models\User;
use App\Support\AdminAlerts;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Checks the slip of a booking, course sign-up or app order with SlipOK and
 * judges it here, against this site's own records:
 *
 *   - the amount must equal what is due,
 *   - the receiving account must be the one the customer chose,
 *   - the slip must not have been used for anything else on this site,
 *   - the transfer must not be from long before the request.
 *
 * A slip that passes marks the record paid (and confirms it where that applies).
 * Anything else only leaves a note for the admin: the customer is never blocked,
 * and nothing here ever throws to the caller.
 */
class SlipVerifier
{
    /** A transfer this long before the request is flagged as an old slip. */
    public const OLD_SLIP_DAYS = 3;

    /** Automatic retries stop after this many temporary errors, or this many days. */
    public const MAX_RETRIES = 12;

    public const RETRY_DAYS = 3;

    public function __construct(private SlipOk $client) {}

    /**
     * Check the record's slip. Returns the saved check, or null when nothing was
     * checked (SlipOK off, no slip, already paid) or something unexpected failed.
     *
     * @param  Model&HasSlipChecks  $record
     */
    public function verify(Model $record, ?User $by = null): ?SlipCheck
    {
        try {
            return $this->run($record, $by);
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    private function run(Model $record, ?User $by): ?SlipCheck
    {
        if (! SlipOk::ready()) {
            return null;
        }
        // A record just created does not hold its database defaults (e.g. status) yet.
        if ($record->exists) {
            $record->refresh();
        }
        if (! $record->slipNeedsCheck()) {
            return null;
        }

        $path = (string) $record->slip_path;
        $base = ['checked_by' => $by?->id, 'expected_amount' => $record->slipExpectedAmount()];

        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf') {
            return $this->save($record, $base + [
                'status' => 'skipped', 'reason' => 'pdf',
                'message' => 'สลิปเป็นไฟล์ PDF ระบบตรวจอัตโนมัติไม่ได้ กรุณาตรวจกับบัญชีธนาคารเอง',
            ]);
        }

        $disk = Storage::disk('local');
        if (str_contains($path, '..') || ! $disk->exists($path)) {
            return $this->save($record, $base + [
                'status' => 'skipped', 'reason' => 'missing_file',
                'message' => 'ไม่พบไฟล์สลิปในเครื่อง',
            ]);
        }

        try {
            $response = $this->client->checkImage($disk->path($path));
        } catch (ConnectionException $e) {
            return $this->save($record, $base + [
                'status' => 'error', 'reason' => 'network',
                'message' => 'เชื่อมต่อ SlipOK ไม่ได้ ระบบจะลองตรวจใหม่อัตโนมัติ',
                'retry_after' => now()->addMinutes(15),
            ]);
        }

        Cache::forget(SlipOk::QUOTA_CACHE_KEY);
        $body = (array) ($response->json() ?? []);

        if ($response->successful() && ($body['success'] ?? false) === true && is_array($body['data'] ?? null)) {
            return $this->judge($record, $body['data'], $base);
        }

        return $this->apiError($record, (int) ($body['code'] ?? 0), $body, $base);
    }

    /** SlipOK read the slip: compare it with what this record expects. */
    private function judge(Model $record, array $data, array $base): SlipCheck
    {
        $ref = trim((string) ($data['transRef'] ?? ''));
        $amount = round((float) ($data['amount'] ?? 0), 2);
        $expected = round($record->slipExpectedAmount(), 2);
        $transAt = $this->transAt($data);

        $fields = $base + [
            'trans_ref' => $ref !== '' ? mb_substr($ref, 0, 64) : null,
            'amount' => $amount,
            'sender_name' => $this->personName($data['sender'] ?? null),
            'sender_bank' => $this->short($data['sendingBank'] ?? null, 10),
            'receiver_name' => $this->personName($data['receiver'] ?? null),
            'receiver_bank' => $this->short($data['receivingBank'] ?? null, 10),
            'receiver_account' => $this->short(data_get($data, 'receiver.account.value') ?: data_get($data, 'receiver.proxy.value'), 64),
            'trans_at' => $transAt,
            'payload' => $data,
        ];

        $issues = [];

        if ($ref !== '' && ($other = $this->otherUse($record, $ref))) {
            $issues['duplicate'] = 'สลิปนี้ถูกใช้แล้วกับ '.$other;
        }

        $account = $record->paymentAccount;
        $match = $this->receiverMatches($account, $data);
        if ($match === null) {
            $issues['unknown_account'] = $account
                ? 'ยืนยันบัญชีรับเงินในสลิปไม่ได้ ('.($fields['receiver_account'] ?: $fields['receiver_name'] ?: 'ไม่มีข้อมูล').') กรุณาตรวจกับบัญชี '.$account->label()
                : 'ไม่ทราบบัญชีที่ลูกค้าเลือก จึงตรวจบัญชีรับเงินไม่ได้';
        } elseif ($match === false) {
            $issues['wrong_account'] = 'บัญชีรับเงินในสลิป ('.($fields['receiver_account'] ?: '—').') ไม่ตรงกับบัญชีที่เลือก ('.$account->label().')';
        }

        if (abs($amount - $expected) >= 0.005) {
            // Paying more is not accepted either: the extra may have to be refunded, so an admin decides.
            $short = $amount < $expected;
            $issues[$short ? 'underpaid' : 'overpaid'] = 'ยอดในสลิป '.number_format($amount, 2).' บาท ต้องชำระ '.number_format($expected, 2).' บาท '
                .($short ? 'โอนขาด ' : 'โอนเกิน ').number_format(abs($amount - $expected), 2).' บาท';
        }

        $requested = $record->created_at ?? now();
        if ($transAt && $transAt->lt($requested->copy()->subDays(self::OLD_SLIP_DAYS))) {
            $issues['old_slip'] = 'โอนเมื่อ '.$transAt->format('d/m/Y H:i').' ก่อนส่งคำขอเกิน '.self::OLD_SLIP_DAYS.' วัน';
        }

        if ($issues !== []) {
            return $this->save($record, $fields + [
                'status' => 'failed',
                'reason' => array_key_first($issues),
                'issues' => array_keys($issues),
                'message' => mb_substr(implode(' · ', $issues), 0, 500),
            ]);
        }

        // Claim the reference, so the same slip cannot pay for something else,
        // unless this record already holds it (a check run again after an undo).
        $alreadyMine = $ref !== '' && SlipCheck::where('claimed_ref', $fields['trans_ref'])->exists();

        try {
            return DB::transaction(function () use ($record, $fields, $alreadyMine) {
                $check = $this->save($record, $fields + [
                    'status' => 'passed',
                    'claimed_ref' => $alreadyMine ? null : $fields['trans_ref'],
                    'message' => 'ยอด บัญชีรับเงิน และสลิปถูกต้อง',
                ]);
                $record->markPaidBySlip();

                return $check;
            });
        } catch (UniqueConstraintViolationException) {
            // Someone else claimed the same slip a moment ago.
            return $this->save($record, $fields + [
                'status' => 'failed', 'reason' => 'duplicate',
                'message' => 'สลิปนี้ถูกใช้แล้วกับ '.($this->otherUse($record, $fields['trans_ref']) ?? 'รายการอื่น'),
            ]);
        }
    }

    /** SlipOK answered with an error code. */
    private function apiError(Model $record, int $code, array $body, array $base): SlipCheck
    {
        $label = $code ? ' (รหัส '.$code.')' : '';

        [$status, $reason, $message, $retryMinutes] = match ($code) {
            1000, 1005, 1006, 1007, 1008 => ['failed', 'not_slip', 'SlipOK อ่าน QR ในรูปไม่ได้ หรือไม่ใช่สลิปโอนเงิน'.$label, null],
            1011 => ['failed', 'not_slip', 'ไม่พบรายการโอนนี้ที่ธนาคาร หรือ QR ในสลิปหมดอายุแล้ว'.$label, null],
            1012 => ['failed', 'duplicate', 'SlipOK แจ้งว่าสลิปนี้เคยตรวจแล้ว'.$label, null],
            1013 => ['failed', 'amount_mismatch', 'SlipOK แจ้งว่ายอดไม่ตรง'.$label, null],
            1014 => ['failed', 'wrong_account', 'SlipOK แจ้งว่าบัญชีรับเงินไม่ตรง'.$label, null],
            1009 => ['error', 'bank_down', 'ระบบธนาคารปิดปรับปรุงชั่วคราว ระบบจะลองตรวจใหม่อัตโนมัติ'.$label, 15],
            1010 => ['error', 'delayed', 'ธนาคารยังไม่ส่งข้อมูลรายการนี้ ระบบจะลองตรวจใหม่อัตโนมัติ'.$label, max(1, (int) data_get($body, 'data.delay', 5)) + 1],
            1003, 1004, 1015 => ['error', 'quota', 'แพ็กเกจ SlipOK หมดอายุหรือโควตาหมด กรุณาต่ออายุที่ slipok.com'.$label, 60],
            1001, 1002 => ['error', 'config', 'Branch ID หรือ API Key ของ SlipOK ไม่ถูกต้อง กรุณาตรวจที่หน้าตั้งค่า'.$label, 60],
            default => ['error', 'unknown', 'SlipOK ตอบกลับผิดปกติ ระบบจะลองตรวจใหม่อัตโนมัติ'.$label, 15],
        };

        return $this->save($record, $base + [
            'status' => $status,
            'reason' => $reason,
            'message' => mb_substr($message, 0, 500),
            'retry_after' => $retryMinutes ? now()->addMinutes($retryMinutes) : null,
            'payload' => $body ?: null,
        ]);
    }

    private function save(Model $record, array $fields): SlipCheck
    {
        $check = $record->slipChecks()->create($fields);
        $record->setRelation('latestSlipCheck', $check);

        return $check;
    }

    /** "การจอง BK-…" when another record already used this slip, else null. */
    private function otherUse(Model $record, ?string $ref): ?string
    {
        if (blank($ref)) {
            return null;
        }

        $check = SlipCheck::where('trans_ref', $ref)
            ->whereNot(fn ($q) => $q->where('checkable_type', $record->getMorphClass())->where('checkable_id', $record->getKey()))
            ->with('checkable')
            ->oldest('id')
            ->first();

        if (! $check) {
            return null;
        }

        $kind = match (class_basename($check->checkable_type)) {
            'Booking' => 'การจอง',
            'CourseRegistration' => 'การสมัครเรียน',
            'AppOrder' => 'คำสั่งซื้อแอป',
            default => 'รายการ',
        };

        return $kind.' '.($check->checkable?->slipRecordLabel() ?? '(ลบแล้ว)');
    }

    /**
     * Does the slip's receiver match the chosen account?
     * true = yes, false = a clearly different account, null = cannot tell.
     */
    public function receiverMatches(?PaymentAccount $account, array $data): ?bool
    {
        if (! $account) {
            return null;
        }

        $ours = array_values(array_filter([
            self::digits($account->account_number),
            self::phoneDigits($account->promptpay),
        ]));
        $theirs = array_values(array_filter([
            self::masked(data_get($data, 'receiver.account.value')),
            self::phoneDigits(data_get($data, 'receiver.proxy.value'), keepMask: true),
        ]));

        $seenMismatch = false;
        foreach ($ours as $number) {
            foreach ($theirs as $masked) {
                $result = self::sameNumber($number, $masked);
                if ($result === true) {
                    return true;
                }
                $seenMismatch = $seenMismatch || $result === false;
            }
        }
        if ($seenMismatch) {
            return false;
        }

        // No number to compare (QR-only account, or fully masked): fall back to the name.
        return $this->nameMatches($account->holder, $data) ? true : null;
    }

    /**
     * Compare our full number with SlipOK's masked one ("xxx-x-x3109-x"), digit by
     * digit; "x" matches anything. null when fewer than 3 digits are visible.
     */
    public static function sameNumber(string $ours, string $masked): ?bool
    {
        $length = min(strlen($ours), strlen($masked));
        if (strlen($ours) !== strlen($masked)) {
            // Different lengths: line them up from the right.
            $ours = substr($ours, -$length);
            $masked = substr($masked, -$length);
        }

        $visible = 0;
        for ($i = 0; $i < $length; $i++) {
            if ($masked[$i] === 'x') {
                continue;
            }
            if ($masked[$i] !== $ours[$i]) {
                return false;
            }
            $visible++;
        }

        return $visible >= 3 ? true : null;
    }

    private function nameMatches(?string $holder, array $data): bool
    {
        $holder = self::plainName($holder);
        if (mb_strlen($holder) < 3) {
            return false;
        }

        foreach (['receiver.displayName', 'receiver.name'] as $key) {
            $name = self::plainName(data_get($data, $key));
            if (mb_strlen($name) >= 3 && (str_contains($holder, $name) || str_contains($name, $holder))) {
                return true;
            }
        }

        return false;
    }

    /** Name without titles, company words, spaces or dots, lower case. */
    public static function plainName(mixed $name): string
    {
        $name = mb_strtolower(trim((string) $name));
        $name = preg_replace('/^(นางสาว|นาง|นาย|น\.ส\.|ด\.ช\.|ด\.ญ\.|mrs\.?|mr\.?|ms\.?|miss)\s*/u', '', $name);
        $name = preg_replace('/(บริษัท|บจก\.?|หจก\.?|จำกัด|\(มหาชน\)|มหาชน|co\.,?\s*ltd\.?|company limited|limited)/u', '', $name);

        return (string) preg_replace('/[\s.,\-()]+/u', '', $name);
    }

    private static function digits(?string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);

        return $digits === '' ? null : $digits;
    }

    /** Masked number with only digits and "x" left. */
    private static function masked(mixed $value): ?string
    {
        $masked = preg_replace('/[^0-9x]+/', '', strtolower((string) $value));

        return $masked === '' ? null : $masked;
    }

    /** A PromptPay phone as 0XXXXXXXXX (also from 66XXXXXXXXX); other numbers unchanged. */
    private static function phoneDigits(mixed $value, bool $keepMask = false): ?string
    {
        $number = $keepMask ? self::masked($value) : self::digits((string) $value);
        if ($number !== null && strlen($number) === 11 && str_starts_with($number, '66')) {
            $number = '0'.substr($number, 2);
        }

        return $number;
    }

    private function transAt(array $data): ?Carbon
    {
        try {
            if (filled($data['transTimestamp'] ?? null)) {
                return Carbon::parse($data['transTimestamp'])->setTimezone(config('app.timezone'));
            }
            if (preg_match('/^\d{8}$/', (string) ($data['transDate'] ?? ''))) {
                return Carbon::createFromFormat('Ymd H:i:s', $data['transDate'].' '.($data['transTime'] ?? '00:00:00'), 'Asia/Bangkok')
                    ->setTimezone(config('app.timezone'));
            }
        } catch (Throwable) {
            // An unreadable date is left out; the other checks still run.
        }

        return null;
    }

    private function personName(mixed $person): ?string
    {
        if (! is_array($person)) {
            return null;
        }

        return $this->short(($person['displayName'] ?? null) ?: ($person['name'] ?? null), 150);
    }

    private function short(mixed $value, int $length): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $length);
    }

    /**
     * Check again the records whose last check hit a temporary error and is due.
     * One that no longer qualifies (paid meanwhile, too old, too many tries) is
     * taken off the list. Returns how many were sent to SlipOK.
     */
    public function retryDue(int $limit = 20): int
    {
        if (! SlipOk::ready()) {
            return 0;
        }

        $latestIds = SlipCheck::selectRaw('MAX(id)')->groupBy('checkable_type', 'checkable_id');
        $due = SlipCheck::whereIn('id', $latestIds)
            ->where('status', 'error')
            ->whereNotNull('retry_after')
            ->where('retry_after', '<=', now())
            ->with('checkable')
            ->orderBy('retry_after')
            ->limit($limit * 5)
            ->get();

        $sent = 0;
        foreach ($due as $check) {
            $record = $check->checkable;
            $eligible = $record
                && $record->created_at?->gte(now()->subDays(self::RETRY_DAYS))
                && $record->slipNeedsCheck()
                && $record->slipChecks()->where('status', 'error')->count() < self::MAX_RETRIES;

            if (! $eligible) {
                $check->update(['retry_after' => null]);

                continue;
            }
            if ($sent >= $limit) {
                break;
            }
            if ($result = $this->verify($record)) {
                AdminAlerts::slipRechecked($record, $result);
            }
            $sent++;
        }

        return $sent;
    }
}
