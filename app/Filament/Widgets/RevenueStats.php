<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\RefreshesLive;
use App\Models\Booking;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Money figures; only the owner sees them (staff do not handle revenue). */
class RevenueStats extends StatsOverviewWidget
{
    use RefreshesLive;

    protected static ?int $sort = 2;

    protected ?string $heading = 'รายได้จากการจองพื้นที่';

    protected ?string $description = 'นับตามวันที่ใช้บริการ ไม่รวมรายการที่ยกเลิก';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    protected function getStats(): array
    {
        $thisMonth = [today()->startOfMonth(), today()->endOfMonth()];
        $lastMonth = [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()];

        $received = fn (array $range) => (float) Booking::holding()->where('payment_status', 'verified')->whereBetween('date', $range)->sum('amount');
        $receivedNow = $received($thisMonth);
        $receivedBefore = $received($lastMonth);

        $booked = (float) Booking::whereIn('status', ['confirmed', 'completed'])->whereBetween('date', $thisMonth)->sum('amount');

        $unpaid = Booking::whereIn('status', ['confirmed', 'completed'])->where('payment_status', '!=', 'verified')->where('amount', '>', 0);
        $unpaidCount = (clone $unpaid)->count();

        $change = $receivedBefore > 0 ? round(($receivedNow - $receivedBefore) / $receivedBefore * 100) : null;

        return [
            Stat::make('ได้รับแล้วเดือนนี้', self::baht($receivedNow))
                ->description($change === null ? 'เดือนก่อน '.self::baht($receivedBefore) : ($change >= 0 ? '+' : '').$change.'% จากเดือนก่อน')
                ->descriptionIcon($change !== null && $change < 0 ? Heroicon::OutlinedArrowTrendingDown : Heroicon::OutlinedArrowTrendingUp)
                ->color('success'),
            Stat::make('ยอดที่ยืนยันแล้วเดือนนี้', self::baht($booked))
                ->description('รวมรายการที่ยังไม่ชำระ')
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->color('primary'),
            Stat::make('ยืนยันแล้วแต่ยังไม่ชำระ', self::baht((float) $unpaid->sum('amount')))
                ->description($unpaidCount.' รายการ')
                ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
                ->color($unpaidCount ? 'warning' : 'gray'),
        ];
    }

    private static function baht(float $amount): string
    {
        return number_format($amount).' ฿';
    }
}
