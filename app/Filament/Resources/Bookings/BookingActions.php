<?php

namespace App\Filament\Resources\Bookings;

use App\Filament\Support\SlipCheckUi;
use App\Models\Booking;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

/**
 * Booking status actions, shared by the bookings table, the booking page and
 * the dashboard. Who may do what (agreed with the owner):
 *   staff  – confirm bookings, check payment slips
 *   owner  – everything, including "completed" and cancelling
 */
class BookingActions
{
    private static function user(): ?User
    {
        return auth()->user();
    }

    private static function can(string $ability): bool
    {
        return (bool) self::user()?->hasAbility($ability);
    }

    private static function isOwner(): bool
    {
        return (bool) self::user()?->isOwner();
    }

    /** All row actions, in display order. */
    public static function all(): array
    {
        return [
            self::confirm(),
            self::viewSlip(),
            self::verifyPayment(),
            SlipCheckUi::recheckAction(),
            self::complete(),
            self::unverifyPayment(),
            self::cancel(),
        ];
    }

    public static function confirm(): Action
    {
        return Action::make('confirm')
            ->label('ยืนยันการจอง')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (Booking $record) => $record->canBeConfirmed() && self::can('bookings.confirm'))
            ->requiresConfirmation()
            ->modalHeading(fn (Booking $record) => 'ยืนยันการจอง '.$record->code)
            ->modalDescription(fn (Booking $record) => $record->customer_name.' · '.display_date($record->date, 'D j M').' · '.$record->slotLabel()
                .' — กรุณาติดต่อผู้จองเพื่อแจ้งยืนยันด้วย')
            ->modalSubmitActionLabel('ยืนยันการจอง')
            ->action(function (Booking $record) {
                $record->confirm(self::user());
                Notification::make()->title('ยืนยันการจอง '.$record->code.' แล้ว')->success()->send();
            });
    }

    public static function viewSlip(): Action
    {
        return Action::make('viewSlip')
            ->label('ดูสลิป')
            ->icon(Heroicon::OutlinedDocumentMagnifyingGlass)
            ->color('gray')
            ->visible(fn (Booking $record) => filled($record->slip_path) && self::can('slips.verify'))
            ->url(fn (Booking $record) => route('admin.slips.booking', $record), shouldOpenInNewTab: true);
    }

    public static function verifyPayment(): Action
    {
        return Action::make('verifyPayment')
            ->label('ตรวจชำระเงินแล้ว')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('info')
            ->visible(fn (Booking $record) => $record->canVerifyPayment() && self::can('slips.verify'))
            ->requiresConfirmation()
            ->modalHeading(fn (Booking $record) => 'ยืนยันว่าได้รับเงิน '.number_format((float) $record->amount).' บาท')
            ->modalDescription(fn (Booking $record) => filled($record->slip_path)
                ? 'ตรวจยอดในสลิปกับบัญชีธนาคาร'.($record->payment_account_label ? ' ('.$record->payment_account_label.')' : '').' ให้ตรงกันก่อนกดยืนยัน'
                : 'การจองนี้ยังไม่มีสลิป ใช้เมื่อได้รับเงินทางอื่น เช่น เงินสด')
            ->modalSubmitActionLabel('ได้รับเงินแล้ว')
            ->action(function (Booking $record) {
                $record->verifyPayment(self::user());
                Notification::make()->title('บันทึกการชำระเงินของ '.$record->code.' แล้ว')->success()->send();
            });
    }

    public static function unverifyPayment(): Action
    {
        return Action::make('unverifyPayment')
            ->label('ยกเลิกการตรวจชำระ')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (Booking $record) => $record->payment_status === 'verified' && self::isOwner())
            ->requiresConfirmation()
            ->modalHeading('ยกเลิกการตรวจชำระเงิน')
            ->modalDescription('ใช้เมื่อกดตรวจผ่านโดยไม่ได้ตั้งใจ สถานะจะกลับเป็น "ยังไม่ตรวจ"')
            ->action(function (Booking $record) {
                $record->unverifyPayment();
                Notification::make()->title('ยกเลิกการตรวจชำระของ '.$record->code.' แล้ว')->success()->send();
            });
    }

    public static function complete(): Action
    {
        return Action::make('complete')
            ->label('ใช้บริการแล้ว')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('primary')
            ->visible(fn (Booking $record) => $record->canBeCompleted() && self::isOwner())
            ->modalHeading(fn (Booking $record) => 'บันทึกว่า '.$record->code.' มาใช้บริการแล้ว')
            ->schema([
                TextInput::make('actual_guests')
                    ->label('จำนวนผู้มาจริง (คน)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(50)
                    ->default(fn (Booking $record) => $record->guests),
            ])
            ->modalSubmitActionLabel('บันทึก')
            ->action(function (Booking $record, array $data) {
                $record->markCompleted(isset($data['actual_guests']) ? (int) $data['actual_guests'] : null);
                Notification::make()->title('บันทึกการใช้บริการของ '.$record->code.' แล้ว')->success()->send();
            });
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label('ยกเลิกการจอง')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Booking $record) => $record->canBeCancelled() && self::isOwner())
            ->requiresConfirmation()
            ->modalHeading(fn (Booking $record) => 'ยกเลิกการจอง '.$record->code)
            ->modalDescription('ช่วงเวลานี้จะว่างให้คนอื่นจองได้ทันที และย้อนกลับไม่ได้ หากผู้จองชำระเงินแล้ว ให้ดำเนินการตามนโยบายการยกเลิก')
            ->modalSubmitActionLabel('ยกเลิกการจอง')
            ->action(function (Booking $record) {
                $record->cancel();
                Notification::make()->title('ยกเลิกการจอง '.$record->code.' แล้ว')->success()->send();
            });
    }

    /** Confirm several pending bookings at once. */
    public static function bulkConfirm(): BulkAction
    {
        return BulkAction::make('bulkConfirm')
            ->label('ยืนยันที่เลือก')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn () => self::can('bookings.confirm'))
            ->requiresConfirmation()
            ->modalHeading('ยืนยันการจองที่เลือก')
            ->modalDescription('ยืนยันเฉพาะรายการที่ยังรอยืนยัน รายการอื่นจะถูกข้าม')
            ->action(function (Collection $records) {
                $pending = $records->filter(fn (Booking $b) => $b->canBeConfirmed());
                $pending->each(fn (Booking $b) => $b->confirm(self::user()));
                Notification::make()->title('ยืนยันแล้ว '.$pending->count().' รายการ')->success()->send();
            })
            ->deselectRecordsAfterCompletion();
    }
}
