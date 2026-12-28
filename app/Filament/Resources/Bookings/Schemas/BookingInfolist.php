<?php

namespace App\Filament\Resources\Bookings\Schemas;

use App\Filament\Resources\Bookings\BookingBadges;
use App\Filament\Support\SlipCheckUi;
use App\Filament\Support\SlipPreview;
use App\Models\Booking;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class BookingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make('รายละเอียดการจอง')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        TextEntry::make('code')->label('รหัสการจอง')->copyable()->copyMessage('คัดลอกรหัสแล้ว')->weight('bold'),
                        TextEntry::make('status')
                            ->label('สถานะ')
                            ->badge()
                            ->formatStateUsing(fn ($state) => BookingBadges::STATUS_LABELS[$state] ?? $state)
                            ->color(fn ($state) => BookingBadges::statusColor($state)),
                        TextEntry::make('date')->label('วันที่ใช้บริการ')->formatStateUsing(fn ($state) => display_date($state)),
                        TextEntry::make('slot')->label('ช่วงเวลา')->state(fn (Booking $record) => $record->slotLabel()),
                        TextEntry::make('area.name')->label('พื้นที่')->placeholder('—'),
                        TextEntry::make('guests')
                            ->label('จำนวนผู้ใช้บริการ')
                            ->formatStateUsing(fn ($state, Booking $record) => $state.' คน'
                                .($record->actual_guests !== null ? ' (มาจริง '.$record->actual_guests.' คน)' : '')),
                        TextEntry::make('pets')
                            ->label('สัตว์เลี้ยง')
                            ->state(fn (Booking $record) => $record->pet_count
                                ? $record->pet_count.' ตัว'.($record->pet_type ? ' · '.$record->pet_type : '')
                                : 'ไม่มี'),
                        TextEntry::make('source')
                            ->label('ที่มา')
                            ->formatStateUsing(fn ($state) => $state === 'legacy' ? 'ระบบเดิม (V455)' : 'หน้าเว็บ'),
                    ]),

                Section::make('ผู้จอง')
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        TextEntry::make('customer_name')->label('ชื่อ'),
                        TextEntry::make('phone')
                            ->label('โทรศัพท์')
                            ->url(fn (Booking $record) => 'tel:'.preg_replace('/[^\d+]/', '', $record->phone))
                            ->color('primary')
                            ->copyable(),
                        TextEntry::make('note')->label('หมายเหตุจากผู้จอง')->placeholder('—'),
                    ]),

                Section::make('การชำระเงิน')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        TextEntry::make('amount')->label('ค่าบริการรวม')->formatStateUsing(fn ($state) => number_format((float) $state).' บาท'),
                        TextEntry::make('payment')
                            ->label('สถานะการชำระ')
                            ->state(fn (Booking $record) => $record->paymentState())
                            ->badge()
                            ->formatStateUsing(fn ($state) => BookingBadges::PAYMENT_LABELS[$state] ?? $state)
                            ->color(fn ($state) => BookingBadges::paymentColor($state)),
                        TextEntry::make('payment_account_label')
                            ->label('โอนเข้าบัญชี')
                            ->placeholder('ไม่ได้ระบุ'),
                        TextEntry::make('payment_checked_at')
                            ->label('ตรวจโดย')
                            ->placeholder('—')
                            ->formatStateUsing(fn ($state, Booking $record) => SlipCheckUi::byWhom($record->paymentChecker, $state)),
                        SlipCheckUi::entry()
                            ->visible(fn (Booking $record) => filled($record->slip_path) && auth()->user()?->hasAbility('slips.verify')),
                        TextEntry::make('slip_path')
                            ->label('สลิป')
                            ->placeholder('ยังไม่ได้แนบ')
                            ->columnSpanFull()
                            ->visible(fn () => auth()->user()?->hasAbility('slips.verify'))
                            ->formatStateUsing(fn ($state, Booking $record) => self::slipPreview($record)),
                    ]),

                Section::make('ประวัติ')
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        TextEntry::make('created_at')->label('ส่งคำขอ')->formatStateUsing(fn ($state) => self::dateTime($state)),
                        TextEntry::make('confirmed_at')
                            ->label('ยืนยันโดย')
                            ->placeholder('—')
                            ->formatStateUsing(fn ($state, Booking $record) => SlipCheckUi::byWhom($record->confirmer, $state)),
                        TextEntry::make('completed_at')->label('ใช้บริการแล้ว')->placeholder('—')->formatStateUsing(fn ($state) => self::dateTime($state)),
                        TextEntry::make('cancelled_at')->label('ยกเลิกเมื่อ')->placeholder('—')->formatStateUsing(fn ($state) => self::dateTime($state)),
                        TextEntry::make('cancellation_accepted_at')
                            ->label('ยอมรับนโยบายการยกเลิก')
                            ->placeholder('—')
                            ->formatStateUsing(fn ($state) => self::dateTime($state))
                            ->helperText(fn (Booking $record) => $record->cancellation_policy_snapshot),
                    ]),
            ]);
    }

    private static function dateTime($value): string
    {
        return $value ? display_date($value, 'j M').' '.$value->format('H:i') : '—';
    }

    private static function slipPreview(Booking $record): HtmlString
    {
        return SlipPreview::html(route('admin.slips.booking', $record), $record->slip_path);
    }
}
