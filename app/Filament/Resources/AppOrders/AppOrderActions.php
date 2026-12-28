<?php

namespace App\Filament\Resources\AppOrders;

use App\Filament\Support\SlipCheckUi;
use App\Models\AppOrder;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** What the owner can do with an app order. The app itself is delivered by hand. */
class AppOrderActions
{
    public static function statusColor(?string $status): string
    {
        return match ($status) {
            'pending' => 'warning',
            'paid' => 'success',
            'cancelled' => 'danger',
            default => 'gray',
        };
    }

    public static function all(): array
    {
        // The orders page is owner-only, so "check again" needs no extra permission.
        return [self::markPaid(), self::viewSlip(), SlipCheckUi::recheckAction(''), self::cancel(), self::reopen()];
    }

    public static function viewSlip(): Action
    {
        return Action::make('viewSlip')
            ->label('ดูสลิป')
            ->icon(Heroicon::OutlinedDocumentMagnifyingGlass)
            ->color('gray')
            ->visible(fn (AppOrder $record) => filled($record->slip_path))
            ->url(fn (AppOrder $record) => route('admin.slips.app-order', $record), shouldOpenInNewTab: true);
    }

    public static function markPaid(): Action
    {
        return Action::make('markPaid')
            ->label('ยืนยันชำระแล้ว')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (AppOrder $record) => $record->status === 'pending')
            ->requiresConfirmation()
            ->modalHeading(fn (AppOrder $record) => 'ยืนยันว่าได้รับเงิน '.number_format((float) $record->amount).' บาท')
            ->modalDescription(fn (AppOrder $record) => 'ตรวจยอดในสลิปกับบัญชี'
                .($record->payment_account_label ? ' ('.$record->payment_account_label.')' : '')
                .' ให้ตรงกันก่อน แล้วติดต่อ '.$record->customer_name.' เพื่อส่งมอบแอป "'.$record->app_title.'"')
            ->modalSubmitActionLabel('ได้รับเงินแล้ว')
            ->action(function (AppOrder $record) {
                $record->markPaid(auth()->user());
                Notification::make()->title('บันทึกการชำระเงินของ '.$record->customer_name.' แล้ว')->body('อย่าลืมส่งมอบแอปให้ลูกค้า')->success()->send();
            });
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label('ยกเลิกคำสั่งซื้อ')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (AppOrder $record) => $record->status !== 'cancelled')
            ->modalHeading(fn (AppOrder $record) => 'ยกเลิกคำสั่งซื้อ '.$record->code)
            ->modalDescription(fn (AppOrder $record) => $record->status === 'paid'
                ? 'คำสั่งซื้อนี้ชำระแล้ว กรุณาติดต่อลูกค้าเรื่องการคืนเงินด้วย'
                : 'เช่น สลิปไม่ตรงยอด หรือลูกค้าขอยกเลิก')
            ->schema([
                TextInput::make('reason')->label('เหตุผล (ถ้ามี)')->maxLength(255),
            ])
            ->modalSubmitActionLabel('ยกเลิกคำสั่งซื้อ')
            ->action(function (AppOrder $record, array $data) {
                $record->cancel(auth()->user(), $data['reason'] ?? null);
                Notification::make()->title('ยกเลิกคำสั่งซื้อ '.$record->code.' แล้ว')->success()->send();
            });
    }

    public static function reopen(): Action
    {
        return Action::make('reopen')
            ->label('กลับเป็นรอตรวจสลิป')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (AppOrder $record) => $record->status !== 'pending')
            ->requiresConfirmation()
            ->modalHeading('ย้อนสถานะคำสั่งซื้อ')
            ->modalDescription('ใช้เมื่อกดผิด สถานะจะกลับเป็น "รอตรวจสลิป"')
            ->action(function (AppOrder $record) {
                $record->reopen();
                Notification::make()->title('ย้อนสถานะของ '.$record->code.' แล้ว')->success()->send();
            });
    }
}
