<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\RefreshesLive;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Bookings\Tables\BookingsTable;
use App\Models\Booking;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Who is coming in the next 7 days, so the garden can be prepared. */
class UpcomingSchedule extends TableWidget
{
    use RefreshesLive;

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'ตารางการจอง 7 วันข้างหน้า';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Booking::query()
                ->with(['area', 'timeSlot'])
                ->holding()
                ->whereBetween('date', [today(), today()->addDays(6)])
                ->orderBy('date'))
            ->columns(BookingsTable::columns(withCreatedAt: false))
            ->recordUrl(fn (Booking $record) => BookingResource::getUrl('view', ['record' => $record]))
            ->paginated([10, 25])
            ->emptyStateHeading('ยังไม่มีการจองใน 7 วันข้างหน้า');
    }
}
