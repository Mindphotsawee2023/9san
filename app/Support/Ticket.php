<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\CourseRegistration;
use Illuminate\Support\Carbon;

/**
 * One booking or course registration, flattened for display, the "keep your code"
 * buttons, and the "check my booking" cards (track()).
 */
final class Ticket
{
    /** @return array<string, mixed> */
    public static function fromBooking(Booking $booking): array
    {
        $slot = $booking->timeSlot;

        return [
            'kind' => 'booking',
            'kind_label' => __('จองพื้นที่นั่งทำงาน'),
            'code' => $booking->code,
            'title' => (string) ($booking->area?->name ?? __('พื้นที่นั่งทำงาน')),
            'date' => $booking->date->toDateString(),
            'date_text' => display_date($booking->date),
            'time_text' => $slot ? (string) $slot->label : (string) $booking->legacy_slot,
            'start' => $slot ? self::iso($booking->date, $slot->start_time) : null,
            'end' => $slot ? self::iso($booking->date, $slot->end_time) : null,
            'guests' => $booking->guests,
            'amount' => (float) $booking->amount,
            'status' => $booking->status,
            'status_label' => $booking->statusLabel(),
            'status_state' => $booking->statusState(),
            'payment_label' => $booking->paymentLabel(),
            'name' => short_name($booking->customer_name),
        ];
    }

    /** @return array<string, mixed> */
    public static function fromRegistration(CourseRegistration $registration): array
    {
        $session = $registration->session;

        return [
            'kind' => 'course',
            'kind_label' => __('สมัครเรียน'),
            'code' => $registration->code,
            'title' => (string) ($registration->course?->title ?? __('คอร์สเรียน')),
            'date' => $session?->date->toDateString(),
            'date_text' => $session ? display_date($session->date) : '',
            'time_text' => $session?->timeRange() ?? '',
            'start' => $session?->start_time ? self::iso($session->date, $session->start_time) : null,
            'end' => $session?->end_time ? self::iso($session->date, $session->end_time) : null,
            'guests' => $registration->isGroup() ? $registration->seats : null,
            'amount' => (float) $registration->amount,
            'status' => $registration->status,
            'status_label' => $registration->statusLabel(),
            'status_state' => $registration->statusState(),
            'payment_label' => $registration->paymentLabel(),
            'name' => short_name($registration->name),
        ];
    }

    /**
     * A booking or registration as a "check my booking" card: what it is, its four steps
     * with the time each was reached, what happens next, and the person masked.
     *
     * @return array<string, mixed>
     */
    public static function track(Booking|CourseRegistration $record): array
    {
        $isBooking = $record instanceof Booking;
        $ticket = $isBooking ? self::fromBooking($record) : self::fromRegistration($record);
        $cancelled = $record->status === 'cancelled';
        $free = $isBooking ? (float) $record->amount <= 0 : $record->payment_status === 'not_required';
        $paid = $record->payment_status === 'verified';
        $confirmed = in_array($record->status, ['confirmed', 'completed'], true);
        $completed = $record->status === 'completed';

        $steps = [
            ['label' => __('ส่งคำขอ'), 'done' => true, 'at' => $record->created_at],
            ['label' => $free ? __('ไม่มีค่าใช้จ่าย') : __('ตรวจสลิปแล้ว'), 'done' => $free || $paid, 'at' => $free ? null : $record->payment_checked_at],
            ['label' => $isBooking ? __('ยืนยันแล้ว') : __('ยืนยันที่นั่งแล้ว'), 'done' => $confirmed, 'at' => $record->confirmed_at],
            ['label' => $isBooking ? __('ใช้บริการแล้ว') : __('เรียนจบแล้ว'), 'done' => $completed, 'at' => $record->completed_at],
        ];

        // The first step not reached yet is the one being worked on, unless the booking stopped.
        // The last step only waits for the day itself, so it is never "in progress".
        $current = $cancelled || $completed ? null : collect($steps)->search(fn ($s) => ! $s['done']);
        $last = count($steps) - 1;
        $steps = array_map(fn (array $s, int $i) => [
            'label' => $s['label'],
            'state' => $s['done'] ? 'done' : ($i === $current && $i < $last ? 'now' : 'todo'),
            'note' => match (true) {
                $s['done'] => $s['at']?->translatedFormat('j M H:i') ?? '',
                $cancelled => '—',
                $i === $current && $i < $last => __('กำลังดำเนินการ'),
                $i === $last => __('รอถึงวัน'),
                default => '—',
            },
        ], $steps, array_keys($steps));

        return array_merge($ticket, [
            'cancelled' => $cancelled,
            'steps' => $steps,
            'next' => self::nextStep($record, $current, $cancelled),
            'name' => self::maskName($isBooking ? $record->customer_name : $record->name),
            'phone_masked' => self::maskPhone($record->phone),
        ]);
    }

    private static function nextStep(Booking|CourseRegistration $record, int|false|null $current, bool $cancelled): string
    {
        if ($cancelled) {
            return __('รายการนี้ถูกยกเลิกแล้ว หากมีข้อสงสัย กรุณาติดต่อเจ้าของสวน');
        }
        if ($record->status === 'waitlist') {
            return __('เจ้าของสวนจะติดต่อกลับเมื่อเปิดรอบเรียนใหม่');
        }

        return match ($current) {
            1 => match (true) {
                $record->payment_status === 'rejected' => __('สลิปไม่ผ่านการตรวจสอบ กรุณาติดต่อเจ้าของสวน'),
                filled($record->slip_path) => __('เจ้าของสวนกำลังตรวจสลิป'),
                default => __('ยังไม่ได้แนบหลักฐานการชำระเงิน ส่งให้เจ้าของสวนทาง LINE ได้'),
            },
            2 => __('เจ้าของสวนจะยืนยันและติดต่อกลับทางโทรศัพท์'),
            3 => __('ยืนยันเรียบร้อย มาถึงก่อนเวลาประมาณ 10 นาที'),
            default => __('ขอบคุณที่มาใช้บริการ'),
        };
    }

    /** "สมใจ ใ***": the first word, then only the first letter of each other word. */
    public static function maskName(?string $name): string
    {
        $words = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
        if (! $words) {
            return '';
        }
        $first = array_shift($words);

        return trim($first.' '.implode(' ', array_map(fn ($w) => mb_substr($w, 0, 1).'***', $words)));
    }

    /** "•••-•••-5678": only the last four digits. */
    public static function maskPhone(?string $phone): string
    {
        $digits = phone_digits($phone);

        return strlen($digits) >= 4 ? '•••-•••-'.substr($digits, -4) : '';
    }

    private static function iso(Carbon $date, string $time): string
    {
        return Carbon::parse($date->toDateString().' '.$time, config('app.timezone'))->toIso8601String();
    }
}
