<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\RefreshesLive;
use App\Filament\Resources\AppOrders\AppOrderResource;
use App\Models\AppOrder;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** App sales on the dashboard; owner only, like the apps themselves. */
class AppSalesStats extends StatsOverviewWidget
{
    use RefreshesLive;

    protected static ?int $sort = 6;

    protected ?string $heading = 'รายได้จากการขายแอป';

    protected ?string $description = 'นับตามวันที่ยืนยันการชำระเงิน';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    protected function getStats(): array
    {
        $thisMonth = [now()->startOfMonth(), now()->endOfMonth()];
        $lastMonth = [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()];

        $paid = fn (array $range) => AppOrder::paid()->whereBetween('paid_at', $range);
        $revenueNow = (float) $paid($thisMonth)->sum('amount');
        $revenueBefore = (float) $paid($lastMonth)->sum('amount');
        $countNow = $paid($thisMonth)->count();
        $pending = AppOrder::pending()->count();

        $change = $revenueBefore > 0 ? round(($revenueNow - $revenueBefore) / $revenueBefore * 100) : null;

        return [
            Stat::make('ขายได้เดือนนี้', number_format($revenueNow).' ฿')
                ->description($change === null ? 'เดือนก่อน '.number_format($revenueBefore).' ฿' : ($change >= 0 ? '+' : '').$change.'% จากเดือนก่อน')
                ->descriptionIcon($change !== null && $change < 0 ? Heroicon::OutlinedArrowTrendingDown : Heroicon::OutlinedArrowTrendingUp)
                ->color('success'),
            Stat::make('คำสั่งซื้อที่ชำระแล้วเดือนนี้', number_format($countNow))
                ->description('รวมทั้งหมด '.number_format(AppOrder::paid()->count()).' รายการ')
                ->descriptionIcon(Heroicon::OutlinedShoppingBag)
                ->color('primary'),
            Stat::make('รอตรวจสลิป', number_format($pending))
                ->description($pending ? 'กดเพื่อตรวจ' : 'ไม่มีรายการค้าง')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($pending ? 'warning' : 'gray')
                ->url($pending ? AppOrderResource::getUrl('index') : null),
        ];
    }
}
