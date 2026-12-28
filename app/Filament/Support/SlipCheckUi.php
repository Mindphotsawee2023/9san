<?php

namespace App\Filament\Support;

use App\Models\SlipCheck;
use App\Services\SlipOk;
use App\Services\SlipVerifier;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

/**
 * SlipOK results in the admin: the table badge and filter, the result block on
 * a record's page, and "check again with SlipOK". Shared by bookings, course
 * sign-ups and app orders.
 */
class SlipCheckUi
{
    /** Who checked the payment / confirmed: a person, or the system when SlipOK did it. */
    public static function byWhom(?Model $user, $at): string
    {
        $when = $at ? display_date($at, 'j M').' '.$at->format('H:i') : '—';

        return ($user?->name ?? ($at ? 'ระบบ (SlipOK)' : '—')).' · '.$when;
    }

    public static function column(): TextColumn
    {
        return TextColumn::make('slip_check')
            ->label('ผลตรวจสลิป')
            ->state(fn (Model $record) => $record->latestSlipCheck?->badgeLabel())
            ->formatStateUsing(fn ($state, Model $record) => $record->latestSlipCheck?->badgeIcon().' '.$state)
            ->badge()
            ->color(fn (Model $record) => $record->latestSlipCheck?->badgeColor() ?? 'gray')
            ->tooltip(fn (Model $record) => $record->latestSlipCheck?->message)
            ->placeholder('—')
            ->toggleable();
    }

    public static function filter(): SelectFilter
    {
        return SelectFilter::make('slip_check')
            ->label('ผลตรวจสลิป (SlipOK)')
            ->options([
                ...SlipCheck::STATUS_LABELS,
                'underpaid' => 'ไม่ผ่าน: โอนขาด',
                'overpaid' => 'ไม่ผ่าน: โอนเกิน',
            ])
            ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                null, '' => $query,
                // By the amounts, so checks saved before the split ("ยอดไม่ตรง") are found too.
                'underpaid', 'overpaid' => $query->whereHas('latestSlipCheck', fn (Builder $q) => $q
                    ->where('status', 'failed')
                    ->whereNotNull('amount')
                    ->whereNotNull('expected_amount')
                    ->whereRaw($data['value'] === 'underpaid' ? 'amount < expected_amount - 0.004' : 'amount > expected_amount + 0.004')),
                default => $query->whereHas('latestSlipCheck', fn (Builder $q) => $q->where('status', $data['value'])),
            });
    }

    /** Result block for the payment section of a record's page. */
    public static function entry(): TextEntry
    {
        return TextEntry::make('slip_check_result')
            ->label('ผลตรวจสลิปอัตโนมัติ (SlipOK)')
            ->columnSpanFull()
            ->state(fn (Model $record) => $record->latestSlipCheck ? 'yes' : null)
            ->placeholder(fn () => SlipOk::ready() ? 'ยังไม่ได้ตรวจ' : 'ยังไม่ได้เปิดใช้ (ตั้งค่าที่ ระบบ → ตรวจสลิปอัตโนมัติ)')
            ->formatStateUsing(fn ($state, Model $record) => new HtmlString(
                view('filament.slip-check-result', ['check' => $record->latestSlipCheck])->render()
            ));
    }

    public static function recheckAction(string $ability = 'slips.verify'): Action
    {
        return Action::make('recheckSlip')
            ->label('ตรวจซ้ำกับ SlipOK')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->visible(fn (Model $record) => SlipOk::ready() && $record->slipNeedsCheck()
                && ($ability === '' || auth()->user()?->hasAbility($ability)))
            ->requiresConfirmation()
            ->modalHeading('ตรวจสลิปนี้กับ SlipOK อีกครั้ง')
            ->modalDescription('ถ้าสลิปถูกต้อง ระบบจะบันทึกว่าชำระแล้ว (และยืนยันให้อัตโนมัติ) ถ้าไม่ผ่านจะแสดงเหตุผลให้ตัดสินใจต่อ')
            ->modalSubmitActionLabel('ตรวจเลย')
            ->action(function (Model $record) {
                $check = app(SlipVerifier::class)->verify($record, auth()->user());

                $notice = Notification::make()->title(match ($check?->status) {
                    'passed' => 'สลิปผ่าน บันทึกว่าชำระแล้ว',
                    'failed' => 'สลิปไม่ผ่าน: '.$check->badgeLabel(),
                    'error' => 'ตรวจไม่ได้ชั่วคราว: '.$check->badgeLabel(),
                    'skipped' => 'ตรวจอัตโนมัติไม่ได้: '.$check->badgeLabel(),
                    default => 'ตรวจไม่สำเร็จ กรุณาลองใหม่',
                })->body($check?->message);

                match ($check?->status) {
                    'passed' => $notice->success(),
                    'failed' => $notice->danger(),
                    default => $notice->warning(),
                };
                $notice->send();
            });
    }
}
