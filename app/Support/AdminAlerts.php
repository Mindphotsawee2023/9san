<?php

namespace App\Support;

use App\Filament\Resources\AppOrders\AppOrderResource;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\CourseRegistrations\CourseRegistrationResource;
use App\Models\AppOrder;
use App\Models\Booking;
use App\Models\CourseRegistration;
use App\Models\SlipCheck;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Bell notifications in the admin (Filament database notifications) for new
 * bookings, course sign-ups and app orders, with the slip result in one line.
 * Only people who may handle the item are told. Never throws: a customer's
 * request must not fail because a notification could not be saved.
 */
class AdminAlerts
{
    public static function newBooking(Booking $booking): void
    {
        self::safely(function () use ($booking) {
            $booking->loadMissing(['area', 'timeSlot']);
            [$slip, $tone] = self::slipLine($booking, 'ยืนยันการจองอัตโนมัติแล้ว');

            self::send(
                self::people(fn (User $u) => $u->hasAbility('bookings.confirm') || $u->hasAbility('slips.verify')),
                'การจองใหม่ '.$booking->code,
                collect([
                    $booking->customer_name,
                    $booking->area?->name,
                    display_date($booking->date, 'D j M', false).' '.$booking->timeRange(),
                    $booking->guests.' คน',
                    (float) $booking->amount > 0 ? number_format((float) $booking->amount).' ฿' : null,
                    $slip,
                ])->filter()->implode(' · '),
                $tone,
                BookingResource::getUrl('view', ['record' => $booking], panel: 'admin'),
            );
        });
    }

    public static function newRegistration(CourseRegistration $registration): void
    {
        self::safely(function () use ($registration) {
            $registration->loadMissing(['course', 'session']);
            $interest = $registration->status === 'waitlist';
            [$slip, $tone] = $registration->payment_required
                ? self::slipLine($registration, 'ยืนยันที่นั่งอัตโนมัติแล้ว')
                : [null, 'info'];

            self::send(
                self::people(fn (User $u) => $u->hasAbility('requests.read') || $u->hasAbility('slips.verify')),
                ($interest ? 'แจ้งความสนใจคอร์ส ' : 'สมัครเรียนใหม่ ').$registration->code,
                collect([
                    $registration->name,
                    $registration->course?->title,
                    $registration->session ? display_date($registration->session->date, 'D j M', false) : null,
                    $registration->isGroup() ? 'กลุ่ม '.$registration->seats.' ท่าน' : null,
                    $registration->payment_required ? money_text($registration->amount).' ฿' : null,
                    $slip,
                ])->filter()->implode(' · '),
                $tone,
                CourseRegistrationResource::getUrl('view', ['record' => $registration], panel: 'admin'),
            );
        });
    }

    public static function newAppOrder(AppOrder $order): void
    {
        self::safely(function () use ($order) {
            [$slip, $tone] = self::slipLine($order, 'บันทึกว่าชำระแล้ว');

            self::send(
                self::people(fn (User $u) => $u->isOwner()),
                'คำสั่งซื้อแอปใหม่ '.$order->code,
                collect([$order->customer_name, $order->app_title, number_format((float) $order->amount).' ฿', $slip])->filter()->implode(' · '),
                $tone,
                AppOrderResource::getUrl('view', ['record' => $order], panel: 'admin'),
            );
        });
    }

    /** A slip checked again by the schedule came back passed or failed. */
    public static function slipRechecked(Model $record, SlipCheck $check): void
    {
        if (! in_array($check->status, ['passed', 'failed'], true)) {
            return;
        }

        self::safely(function () use ($record) {
            [$people, $url] = match (true) {
                $record instanceof Booking => [
                    self::people(fn (User $u) => $u->hasAbility('bookings.confirm') || $u->hasAbility('slips.verify')),
                    BookingResource::getUrl('view', ['record' => $record], panel: 'admin'),
                ],
                $record instanceof CourseRegistration => [
                    self::people(fn (User $u) => $u->hasAbility('requests.read') || $u->hasAbility('slips.verify')),
                    CourseRegistrationResource::getUrl('view', ['record' => $record], panel: 'admin'),
                ],
                default => [
                    self::people(fn (User $u) => $u->isOwner()),
                    AppOrderResource::getUrl('view', ['record' => $record], panel: 'admin'),
                ],
            };
            [$slip, $tone] = self::slipLine($record, $record instanceof AppOrder ? 'บันทึกว่าชำระแล้ว' : 'ยืนยันอัตโนมัติแล้ว');

            self::send($people, 'ผลตรวจสลิปล่าสุด '.$record->slipRecordLabel(), $slip, $tone, $url);
        });
    }

    /**
     * The slip result as one line, and the notification colour.
     *
     * @return array{0: ?string, 1: string}
     */
    private static function slipLine(Model $record, string $passedText): array
    {
        $check = $record->latestSlipCheck()->first();

        return match ($check?->status) {
            'passed' => ['สลิปผ่าน SlipOK '.$passedText, 'success'],
            'failed' => ['สลิปไม่ผ่าน: '.$check->badgeLabel(), 'danger'],
            'error' => ['ตรวจสลิปไม่ได้ชั่วคราว: '.$check->badgeLabel(), 'warning'],
            'skipped' => ['ต้องตรวจสลิปเอง: '.$check->badgeLabel(), 'warning'],
            default => filled($record->slip_path)
                ? ['รอตรวจสลิป', 'info']
                : [(float) $record->amount > 0 ? 'ยังไม่ได้แนบสลิป' : null, 'info'],
        };
    }

    /** @return Collection<int, User> */
    private static function people(callable $may): Collection
    {
        return User::where('is_active', true)->get()->filter($may)->values();
    }

    private static function send(Collection $people, string $title, ?string $body, string $tone, string $url): void
    {
        if ($people->isEmpty()) {
            return;
        }

        $notification = Notification::make()
            ->title($title)
            ->body($body)
            ->status($tone)
            ->actions([
                Action::make('view')->label('ดูรายการ')->url($url)->markAsRead(),
            ]);

        // Saved right away, not queued: the host runs no queue worker (sendToDatabase() would queue it).
        foreach ($people as $person) {
            $person->notifyNow($notification->toDatabase());
        }
    }

    private static function safely(callable $work): void
    {
        try {
            $work();
        } catch (Throwable $e) {
            report($e);
        }
    }
}
