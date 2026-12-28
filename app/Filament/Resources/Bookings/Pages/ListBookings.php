<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Concerns\RefreshesLive;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListBookings extends ListRecords
{
    use RefreshesLive;

    protected static string $resource = BookingResource::class;

    public function getTabs(): array
    {
        $count = fn (callable $scope) => ($n = $scope(Booking::query())->count()) ? $n : null;

        $upcoming = fn (Builder $query) => $query->holding()->whereDate('date', '>=', today());
        $today = fn (Builder $query) => $query->holding()->whereDate('date', today());
        $pending = fn (Builder $query) => $query->where('status', 'pending')->whereDate('date', '>=', today());
        $slips = fn (Builder $query) => $query->awaitingSlipCheck();

        return [
            'upcoming' => Tab::make('ที่จะมาถึง')->modifyQueryUsing($upcoming),
            'today' => Tab::make('วันนี้')->modifyQueryUsing($today)->badge($count($today)),
            'pending' => Tab::make('รอยืนยัน')->modifyQueryUsing($pending)->badge($count($pending))->badgeColor('warning'),
            'slips' => Tab::make('สลิปรอตรวจ')->modifyQueryUsing($slips)->badge($count($slips))->badgeColor('warning'),
            'past' => Tab::make('ผ่านมาแล้ว')->modifyQueryUsing(
                fn (Builder $query) => $query->whereDate('date', '<', today())->where('status', '!=', 'cancelled')->reorder()->orderByDesc('date')
            ),
            'cancelled' => Tab::make('ยกเลิก')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'cancelled')->reorder()->orderByDesc('date')),
            'all' => Tab::make('ทั้งหมด')->modifyQueryUsing(fn (Builder $query) => $query->reorder()->orderByDesc('date')),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'upcoming';
    }
}
