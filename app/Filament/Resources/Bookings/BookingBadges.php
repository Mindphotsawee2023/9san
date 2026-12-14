<?php

namespace App\Filament\Resources\Bookings;

/** Labels and colours for booking status / payment badges in the admin panel. */
class BookingBadges
{
    public const STATUS_LABELS = [
        'pending' => 'รอยืนยัน',
        'confirmed' => 'ยืนยันแล้ว',
        'completed' => 'ใช้บริการแล้ว',
        'cancelled' => 'ยกเลิกแล้ว',
    ];

    public const PAYMENT_LABELS = [
        'none' => 'ยังไม่แนบสลิป',
        'waiting' => 'สลิปรอตรวจ',
        'verified' => 'ชำระแล้ว',
    ];

    public static function statusColor(?string $status): string
    {
        return match ($status) {
            'pending' => 'warning',
            'confirmed' => 'success',
            'completed' => 'info',
            'cancelled' => 'danger',
            default => 'gray',
        };
    }

    public static function paymentColor(?string $state): string
    {
        return match ($state) {
            'verified' => 'success',
            'waiting' => 'warning',
            default => 'gray',
        };
    }
}
