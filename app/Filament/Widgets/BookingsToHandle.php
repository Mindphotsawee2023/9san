<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\RefreshesLive;
use App\Filament\Resources\Bookings\BookingActions;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Bookings\Tables\BookingsTable;
use App\Models\Booking;
use Filament\Actions\ActionGroup;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** Upcoming bookings that still need someone: waiting for confirmation or a slip check. */
class BookingsToHandle extends TableWidget
{
    use RefreshesLive;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'งานที่รอจัดการ';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Booking::query()
                ->with(['area', 'timeSlot'])
                ->where(fn (Builder $q) => $q
                    ->where(fn (Builder $q) => $q->where('status', 'pending')->whereDate('date', '>=', today()))
                    ->orWhere(fn (Builder $q) => $q->awaitingSlipCheck()))
                ->orderBy('date'))
            ->columns(BookingsTable::columns(withCreatedAt: false))
            ->recordActions([
                BookingActions::confirm()->iconButton()->tooltip('ยืนยันการจอง'),
                ActionGroup::make([
                    BookingActions::viewSlip(),
                    BookingActions::verifyPayment(),
                    BookingActions::cancel(),
                ]),
            ])
            ->recordUrl(fn (Booking $record) => BookingResource::getUrl('view', ['record' => $record]))
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('ไม่มีงานค้าง')
            ->emptyStateDescription('การจองทุกรายการได้รับการยืนยันและตรวจสลิปแล้ว');
    }
}
