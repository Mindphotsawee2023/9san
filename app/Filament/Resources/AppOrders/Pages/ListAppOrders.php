<?php

namespace App\Filament\Resources\AppOrders\Pages;

use App\Filament\Concerns\RefreshesLive;
use App\Filament\Resources\AppOrders\AppOrderResource;
use App\Models\AppOrder;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAppOrders extends ListRecords
{
    use RefreshesLive;

    protected static string $resource = AppOrderResource::class;

    public function getTabs(): array
    {
        $pending = AppOrder::pending()->count();

        return [
            'pending' => Tab::make('รอตรวจสลิป')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'pending'))
                ->badge($pending ?: null)
                ->badgeColor('warning'),
            'paid' => Tab::make('ชำระแล้ว')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'paid')),
            'cancelled' => Tab::make('ยกเลิก')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'cancelled')),
            'all' => Tab::make('ทั้งหมด'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'pending';
    }
}
