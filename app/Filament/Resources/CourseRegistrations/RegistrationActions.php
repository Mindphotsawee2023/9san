<?php

namespace App\Filament\Resources\CourseRegistrations;

use App\Filament\Support\SlipCheckUi;
use App\Models\CourseRegistration;
use App\Models\CourseSession;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Course sign-up actions. Who may do what follows the agreement for bookings:
 *   staff – confirm seats, place interested people in a session, check slips
 *   owner – everything, including "finished", cancelling and undoing a slip check
 */
class RegistrationActions
{
    public const STATUS_LABELS = [
        'pending' => 'รอยืนยัน',
        'confirmed' => 'ยืนยันที่นั่งแล้ว',
        'completed' => 'เรียนจบแล้ว',
        'cancelled' => 'ยกเลิกแล้ว',
        'waitlist' => 'แจ้งความสนใจ',
    ];

    public const PAYMENT_LABELS = [
        'not_required' => 'ไม่มีค่าใช้จ่าย',
        'pending' => 'รอตรวจชำระ',
        'verified' => 'ชำระแล้ว',
        'rejected' => 'สลิปไม่ผ่าน',
    ];

    public static function statusColor(?string $status): string
    {
        return match ($status) {
            'pending' => 'warning',
            'confirmed' => 'success',
            'completed' => 'info',
            'cancelled' => 'danger',
            default => 'gray',
        };
    }

    public static function paymentColor(?string $status): string
    {
        return match ($status) {
            'verified' => 'success',
            'pending' => 'warning',
            'rejected' => 'danger',
            default => 'gray',
        };
    }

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

    public static function all(): array
    {
        return [
            self::confirm(),
            self::placeInSession(),
            self::viewSlip(),
            self::verifyPayment(),
            SlipCheckUi::recheckAction(),
            self::rejectPayment(),
            self::complete(),
            self::unverifyPayment(),
            self::cancel(),
        ];
    }

    public static function confirm(): Action
    {
        return Action::make('confirm')
            ->label('ยืนยันที่นั่ง')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (CourseRegistration $record) => $record->canBeConfirmed() && self::can('bookings.confirm'))
            ->requiresConfirmation()
            ->modalHeading(fn (CourseRegistration $record) => 'ยืนยันที่นั่งของ '.$record->name)
            ->modalDescription(fn (CourseRegistration $record) => ($record->course?->title ?? '').' · '.self::sessionLabel($record->session)
                .($record->payment_required && $record->payment_status !== 'verified' ? ' — ยังไม่ได้ตรวจการชำระเงิน' : '')
                .' — กรุณาติดต่อผู้สมัครเพื่อแจ้งยืนยันด้วย')
            ->modalSubmitActionLabel('ยืนยันที่นั่ง')
            ->action(function (CourseRegistration $record) {
                $record->confirm(self::user());
                Notification::make()->title('ยืนยันที่นั่งของ '.$record->name.' แล้ว')->success()->send();
            });
    }

    public static function placeInSession(): Action
    {
        return Action::make('placeInSession')
            ->label('จัดเข้ารอบเรียน')
            ->icon(Heroicon::OutlinedCalendarDays)
            ->color('primary')
            ->visible(fn (CourseRegistration $record) => $record->status === 'waitlist' && $record->course_id && self::can('bookings.confirm'))
            ->modalHeading(fn (CourseRegistration $record) => 'จัด '.$record->name.' เข้ารอบเรียน')
            ->modalDescription('เลือกรอบที่ยังมีที่ว่าง สถานะจะเป็น "รอยืนยัน" แล้วค่อยยืนยันหลังคุยกับผู้สมัคร')
            ->schema([
                Select::make('session_id')
                    ->label('รอบเรียน')
                    ->required()
                    ->options(fn (CourseRegistration $record) => CourseSession::upcoming()->withTakenSeats()
                        ->where('course_id', $record->course_id)->get()
                        ->filter(fn (CourseSession $s) => $s->seatsLeft() >= ($record->course?->minSeats() ?? 1))
                        ->mapWithKeys(fn (CourseSession $s) => [$s->id => self::sessionLabel($s).' · ว่าง '.$s->seatsLeft().' ที่']))
                    ->noOptionsMessage('ยังไม่มีรอบที่ว่าง เพิ่มรอบได้ที่หน้าคอร์สเรียน'),
            ])
            ->modalSubmitActionLabel('จัดเข้ารอบ')
            ->action(function (CourseRegistration $record, array $data) {
                $placed = $record->placeInSession(CourseSession::findOrFail($data['session_id']));
                $placed
                    ? Notification::make()->title('จัด '.$record->name.' เข้ารอบแล้ว')->success()->send()
                    : Notification::make()->title('รอบนี้ที่นั่งไม่พอแล้ว กรุณาเลือกรอบอื่น')->danger()->send();
            });
    }

    public static function viewSlip(): Action
    {
        return Action::make('viewSlip')
            ->label('ดูสลิป')
            ->icon(Heroicon::OutlinedDocumentMagnifyingGlass)
            ->color('gray')
            ->visible(fn (CourseRegistration $record) => filled($record->slip_path) && self::can('slips.verify'))
            ->url(fn (CourseRegistration $record) => route('admin.slips.registration', $record), shouldOpenInNewTab: true);
    }

    public static function verifyPayment(): Action
    {
        return Action::make('verifyPayment')
            ->label('ตรวจชำระเงินแล้ว')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('info')
            ->visible(fn (CourseRegistration $record) => $record->canCheckPayment() && self::can('slips.verify'))
            ->requiresConfirmation()
            ->modalHeading(fn (CourseRegistration $record) => 'ยืนยันว่าได้รับเงิน '.number_format((float) $record->amount).' บาท')
            ->modalDescription(fn (CourseRegistration $record) => filled($record->slip_path)
                ? 'ตรวจยอดในสลิปกับบัญชีธนาคาร'.($record->payment_account_label ? ' ('.$record->payment_account_label.')' : '').' ให้ตรงกันก่อนกดยืนยัน'
                : 'ยังไม่มีสลิป ใช้เมื่อได้รับเงินทางอื่น เช่น เงินสด')
            ->modalSubmitActionLabel('ได้รับเงินแล้ว')
            ->action(function (CourseRegistration $record) {
                $record->verifyPayment(self::user());
                Notification::make()->title('บันทึกการชำระเงินของ '.$record->name.' แล้ว')->success()->send();
            });
    }

    public static function rejectPayment(): Action
    {
        return Action::make('rejectPayment')
            ->label('สลิปไม่ผ่าน')
            ->icon(Heroicon::OutlinedExclamationTriangle)
            ->color('danger')
            ->visible(fn (CourseRegistration $record) => $record->payment_status === 'pending' && filled($record->slip_path)
                && $record->status !== 'cancelled' && self::can('slips.verify'))
            ->requiresConfirmation()
            ->modalHeading('สลิปไม่ตรงกับยอดที่ได้รับ')
            ->modalDescription('ผู้สมัครจะเห็นข้อความ "สลิปไม่ผ่านการตรวจสอบ กรุณาติดต่อผู้จัด" ที่หน้าตรวจสอบการจอง ที่นั่งยังถูกกันไว้จนกว่าจะยกเลิก')
            ->modalSubmitActionLabel('บันทึกว่าไม่ผ่าน')
            ->action(function (CourseRegistration $record) {
                $record->rejectPayment(self::user());
                Notification::make()->title('บันทึกว่าสลิปของ '.$record->name.' ไม่ผ่าน')->warning()->send();
            });
    }

    public static function unverifyPayment(): Action
    {
        return Action::make('unverifyPayment')
            ->label('ยกเลิกการตรวจชำระ')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (CourseRegistration $record) => in_array($record->payment_status, ['verified', 'rejected'], true) && self::isOwner())
            ->requiresConfirmation()
            ->modalHeading('ยกเลิกผลการตรวจชำระเงิน')
            ->modalDescription('ใช้เมื่อกดผิด สถานะจะกลับเป็น "รอตรวจชำระ"')
            ->action(function (CourseRegistration $record) {
                $record->unverifyPayment();
                Notification::make()->title('ยกเลิกผลการตรวจของ '.$record->name.' แล้ว')->success()->send();
            });
    }

    public static function complete(): Action
    {
        return Action::make('complete')
            ->label('เรียนจบแล้ว')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('primary')
            ->visible(fn (CourseRegistration $record) => $record->canBeCompleted() && self::isOwner())
            ->requiresConfirmation()
            ->modalHeading(fn (CourseRegistration $record) => 'บันทึกว่า '.$record->name.' เรียนจบแล้ว')
            ->modalSubmitActionLabel('บันทึก')
            ->action(function (CourseRegistration $record) {
                $record->markCompleted();
                Notification::make()->title('บันทึกแล้ว')->success()->send();
            });
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label('ยกเลิกการสมัคร')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (CourseRegistration $record) => $record->canBeCancelled() && self::isOwner())
            ->requiresConfirmation()
            ->modalHeading(fn (CourseRegistration $record) => 'ยกเลิกการสมัครของ '.$record->name)
            ->modalDescription(fn (CourseRegistration $record) => $record->payment_status === 'verified'
                ? 'ผู้สมัครชำระเงินแล้ว กรุณาติดต่อเรื่องการคืนเงินตามเงื่อนไข ที่นั่งจะว่างให้คนอื่นสมัครได้'
                : 'ที่นั่งจะว่างให้คนอื่นสมัครได้')
            ->modalSubmitActionLabel('ยกเลิกการสมัคร')
            ->action(function (CourseRegistration $record) {
                $record->cancel();
                Notification::make()->title('ยกเลิกการสมัครของ '.$record->name.' แล้ว')->success()->send();
            });
    }

    public static function sessionLabel(?CourseSession $session): string
    {
        if (! $session) {
            return 'ยังไม่ได้เลือกรอบ';
        }

        return display_date($session->date, 'D j M').($session->timeRange() ? ' '.$session->timeRange() : '');
    }
}
