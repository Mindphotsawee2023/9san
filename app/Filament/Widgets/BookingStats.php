<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\RefreshesLive;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use App\Models\PageVisit;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Work for today: bookings, requests to confirm, slips to check, visitors. */
class BookingStats extends StatsOverviewWidget
{
    use RefreshesLive;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $today = Booking::holding()->whereDate('date', today())->count();
        $week = Booking::holding()->whereBetween('date', [today(), today()->addDays(6)])->count();
        $pending = Booking::where('status', 'pending')->whereDate('date', '>=', today())->count();
        $slips = Booking::awaitingSlipCheck()->count();

        $visits = PageVisit::where('visited_on', '>=', today()->subDays(6))
            ->selectRaw('visited_on, count(*) as total')
            ->groupBy('visited_on')
            ->pluck('total', 'visited_on')
            ->mapWithKeys(fn ($total, $day) => [substr((string) $day, 0, 10) => (int) $total]);
        $visitSeries = collect(range(6, 0))->map(fn (int $ago) => $visits[today()->subDays($ago)->toDateString()] ?? 0);

        return [
            Stat::make('การจองวันนี้', $today)
                ->description('7 วันข้างหน้า '.$week.' รายการ')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color('primary')
                ->url(BookingResource::getUrl('index', ['tab' => 'today'])),
            Stat::make('รอยืนยัน', $pending)
                ->description($pending ? 'กดเพื่อยืนยันการจอง' : 'ไม่มีรายการค้าง')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($pending ? 'warning' : 'success')
                ->url(BookingResource::getUrl('index', ['tab' => 'pending'])),
            Stat::make('สลิปรอตรวจ', $slips)
                ->description($slips ? 'ตรวจยอดกับบัญชีธนาคาร' : 'ตรวจครบแล้ว')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color($slips ? 'warning' : 'success')
                ->url(BookingResource::getUrl('index', ['tab' => 'slips'])),
            Stat::make('ผู้เข้าชมวันนี้', $visitSeries->last())
                ->description('7 วัน รวม '.number_format($visitSeries->sum()).' คน')
                ->descriptionIcon(Heroicon::OutlinedUserGroup)
                ->chart($visitSeries->all())
                ->color('gray'),
        ];
    }
}
