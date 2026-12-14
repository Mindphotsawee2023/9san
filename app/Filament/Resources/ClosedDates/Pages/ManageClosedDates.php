<?php

namespace App\Filament\Resources\ClosedDates\Pages;

use App\Filament\Resources\ClosedDates\ClosedDateResource;
use App\Models\Booking;
use App\Models\ClosedDate;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageClosedDates extends ManageRecords
{
    protected static string $resource = ClosedDateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('closeToday')
                ->label('ปิดวันนี้ทั้งวัน')
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('danger')
                ->visible(fn () => ClosedDate::whereDate('date', today())->whereNull('area_id')->whereNull('time_slot_id')->doesntExist())
                ->modalHeading('ปิดสวนวันนี้ทุกพื้นที่ทั้งวัน')
                ->modalDescription('ลูกค้าจะจองวันนี้ไม่ได้ทันที')
                ->modalSubmitActionLabel('ปิดวันนี้')
                ->schema([
                    TextInput::make('reason')
                        ->label('เหตุผล (เห็นเฉพาะทีมงาน)')
                        ->placeholder('เช่น ฝนตกหนัก')
                        ->maxLength(255),
                ])
                ->action(function (array $data) {
                    static::announce(ClosedDate::create([
                        'date' => today(),
                        'reason' => $data['reason'] ?? null,
                        'created_by' => auth()->id(),
                    ]));
                }),
            CreateAction::make()
                ->label('เพิ่มวันปิด')
                ->modalHeading('ปิดรับจอง')
                ->createAnother(false)
                ->mutateDataUsing(fn (array $data) => [...$data, 'created_by' => auth()->id()])
                ->successNotification(null)
                ->after(fn (ClosedDate $record) => static::announce($record)),
        ];
    }

    /** Confirm the closure and warn about bookings that now fall on it. */
    protected static function announce(ClosedDate $closure): void
    {
        $affected = $closure->affectedBookings();

        if ($affected->isEmpty()) {
            Notification::make()->title('ปิดรับจองแล้ว')->body('ไม่มีการจองค้างอยู่ในช่วงนี้')->success()->send();

            return;
        }

        Notification::make()
            ->title('ปิดรับจองแล้ว แต่มีการจองค้างอยู่ '.$affected->count().' รายการ')
            ->body('ติดต่อผู้จองเพื่อเลื่อนหรือคืนเงิน: '.$affected->map(fn (Booking $b) => $b->code.' '.$b->customer_name)->join(', '))
            ->warning()
            ->persistent()
            ->send();
    }
}
