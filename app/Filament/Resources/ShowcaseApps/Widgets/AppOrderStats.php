<?php

namespace App\Filament\Resources\ShowcaseApps\Widgets;

use App\Filament\Resources\AppOrders\AppOrderResource;
use App\Models\ShowcaseApp;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Orders for one app, above its edit form. Visible to the owner only (the whole menu is). */
class AppOrderStats extends StatsOverviewWidget
{
    public ?ShowcaseApp $record = null;

    protected ?string $heading = 'สถิติการสั่งซื้อ';

    protected function getStats(): array
    {
        if (! $this->record) {
            return [];
        }

        $orders = $this->record->orders();
        $total = (clone $orders)->count();
        $paid = (clone $orders)->where('status', 'paid');
        $paidCount = (clone $paid)->count();
        $pending = (clone $orders)->where('status', 'pending')->count();
        $listUrl = AppOrderResource::getUrl('index', ['filters' => ['showcase_app_id' => ['value' => $this->record->id]], 'tab' => 'all']);

        return [
            Stat::make('คำสั่งซื้อทั้งหมด', number_format($total))
                ->description($pending ? 'รอตรวจสลิป '.$pending.' รายการ' : 'ไม่มีรายการรอตรวจ')
                ->descriptionIcon(Heroicon::OutlinedShoppingBag)
                ->color($pending ? 'warning' : 'gray')
                ->url($total ? $listUrl : null),
            Stat::make('ชำระแล้ว', number_format($paidCount))
                ->description('ยกเลิก '.number_format((clone $orders)->where('status', 'cancelled')->count()).' รายการ')
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->color('primary'),
            Stat::make('รายได้รวม', number_format((float) (clone $paid)->sum('amount')).' ฿')
                ->description('จากคำสั่งซื้อที่ชำระแล้ว')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success'),
        ];
    }
}
