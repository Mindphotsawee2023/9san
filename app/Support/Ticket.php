<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\CourseRegistration;
use Illuminate\Support\Carbon;

/**
 * One booking or course registration, flattened for display, the "keep your code"
 * buttons, the lookup page and the on-device "my bookings" list.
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
            'guests' => null,
            'amount' => (float) $registration->amount,
            'status' => $registration->status,
            'status_label' => $registration->statusLabel(),
            'status_state' => $registration->statusState(),
            'payment_label' => $registration->paymentLabel(),
            'name' => short_name($registration->name),
        ];
    }

    private static function iso(Carbon $date, string $time): string
    {
        return Carbon::parse($date->toDateString().' '.$time, config('app.timezone'))->toIso8601String();
    }
}
