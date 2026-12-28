<?php

namespace App\Filament\Resources\Bookings\Tables;

use App\Filament\Resources\Bookings\BookingActions;
use App\Filament\Resources\Bookings\BookingBadges;
use App\Filament\Support\SlipCheckUi;
use App\Models\Area;
use App\Models\Booking;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Enums\Size;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(self::columns())
            ->defaultSort('date')
            ->filters(self::filters())
            ->recordActions([
                BookingActions::confirm()->button()->size(Size::Small)->label('ยืนยัน'),
                ActionGroup::make([
                    ViewAction::make()->label('ดูรายละเอียด'),
                    BookingActions::viewSlip(),
                    BookingActions::verifyPayment(),
                    SlipCheckUi::recheckAction(),
                    BookingActions::complete(),
                    BookingActions::unverifyPayment(),
                    BookingActions::cancel(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([BookingActions::bulkConfirm()]),
            ])
            ->emptyStateHeading('ไม่มีการจองในรายการนี้')
            ->emptyStateDescription('การจองจากหน้าเว็บจะแสดงที่นี่ทันทีที่มีคนส่งคำขอ');
    }

    /** Columns shared with the dashboard tables. */
    public static function columns(bool $withCreatedAt = true): array
    {
        return array_values(array_filter([
            TextColumn::make('date')
                ->label('วันที่')
                ->sortable()
                ->formatStateUsing(fn ($state) => display_date($state, 'D j M', false))
                ->description(fn (Booking $record) => $record->timeRange()),
            TextColumn::make('customer_name')
                ->label('ผู้จอง')
                ->searchable(['customer_name', 'phone'])
                ->description(fn (Booking $record) => $record->phone)
                ->wrap(),
            TextColumn::make('status')
                ->label('สถานะ')
                ->badge()
                ->formatStateUsing(fn ($state) => BookingBadges::STATUS_LABELS[$state] ?? $state)
                ->color(fn ($state) => BookingBadges::statusColor($state)),
            TextColumn::make('payment')
                ->label('ชำระเงิน')
                ->state(fn (Booking $record) => $record->paymentState())
                ->badge()
                ->formatStateUsing(fn ($state) => BookingBadges::PAYMENT_LABELS[$state] ?? $state)
                ->color(fn ($state) => BookingBadges::paymentColor($state))
                ->visibleFrom('md'),
            SlipCheckUi::column()->visibleFrom('lg'),
            TextColumn::make('code')
                ->label('รหัส')
                ->searchable()
                ->copyable()
                ->copyMessage('คัดลอกรหัสแล้ว')
                ->visibleFrom('md'),
            TextColumn::make('area.name')
                ->label('พื้นที่')
                ->visibleFrom('2xl'),
            TextColumn::make('guests')
                ->label('คน')
                ->alignCenter()
                ->visibleFrom('xl'),
            TextColumn::make('amount')
                ->label('ยอด')
                ->formatStateUsing(fn ($state) => number_format((float) $state).' ฿')
                ->alignEnd()
                ->sortable()
                ->visibleFrom('md'),
            $withCreatedAt ? TextColumn::make('created_at')
                ->label('ส่งคำขอเมื่อ')
                ->since()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true) : null,
        ]));
    }

    private static function filters(): array
    {
        return [
            SelectFilter::make('status')
                ->label('สถานะ')
                ->multiple()
                ->options(BookingBadges::STATUS_LABELS),
            SelectFilter::make('area_id')
                ->label('พื้นที่')
                ->options(fn () => Area::orderBy('sort_order')->get()->mapWithKeys(fn (Area $a) => [$a->id => $a->name])->all()),
            SelectFilter::make('payment')
                ->label('การชำระเงิน')
                ->options(BookingBadges::PAYMENT_LABELS)
                ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                    'verified' => $query->where('payment_status', 'verified'),
                    'waiting' => $query->awaitingSlipCheck(),
                    'none' => $query->whereNull('slip_path')->where('payment_status', '!=', 'verified'),
                    default => $query,
                }),
            SlipCheckUi::filter(),
            Filter::make('date_range')
                ->label('ช่วงวันที่')
                ->schema([
                    DatePicker::make('from')->label('ตั้งแต่วันที่'),
                    DatePicker::make('until')->label('ถึงวันที่'),
                ])
                ->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('date', '>=', $date))
                    ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('date', '<=', $date)))
                ->indicateUsing(function (array $data): array {
                    $indicators = [];
                    if ($data['from'] ?? null) {
                        $indicators[] = 'ตั้งแต่ '.display_date(Carbon::parse($data['from']), 'j M');
                    }
                    if ($data['until'] ?? null) {
                        $indicators[] = 'ถึง '.display_date(Carbon::parse($data['until']), 'j M');
                    }

                    return $indicators;
                }),
        ];
    }
}
