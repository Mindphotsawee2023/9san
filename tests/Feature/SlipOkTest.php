<?php

namespace Tests\Feature;

use App\Filament\Pages\SlipOkSettings;
use App\Filament\Resources\AppOrders\Pages\ViewAppOrder;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Resources\CourseRegistrations\Pages\ViewCourseRegistration;
use App\Models\AppOrder;
use App\Models\Area;
use App\Models\Booking;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\PaymentAccount;
use App\Models\Setting;
use App\Models\ShowcaseApp;
use App\Models\SlipCheck;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\SlipOk;
use App\Services\SlipVerifier;
use Database\Seeders\DemoCourseSeeder;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SlipOkTest extends TestCase
{
    use RefreshDatabase;

    private const OPEN_DAY = '2027-01-07';

    private PaymentAccount $account;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2027-01-06 08:00', 'Asia/Bangkok'));
        $this->seed([StarterDataSeeder::class, DemoCourseSeeder::class]);

        $this->owner = User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]);
        $this->account = PaymentAccount::create([
            'bank_code' => 'kbank', 'holder' => 'นายสวน เก้าแสน', 'account_number' => '123-4-56789-0', 'promptpay' => '081-234-5678',
        ]);
        $this->enable();
        $this->fakeSlipOk();
    }

    private function enable(bool $on = true): void
    {
        Setting::put('slipok', 'enabled', $on);
        Setting::put('slipok', 'branch_id', '12345');
        SlipOk::saveApiKey('test-key-abcd');
    }

    /** A slip as SlipOK reports it; the account value is masked like the real API. */
    private function slip(array $override = []): array
    {
        return array_replace_recursive([
            'success' => true,
            'message' => '✅',
            'transRef' => 'REF'.random_int(100000, 999999),
            'sendingBank' => '014',
            'receivingBank' => '004',
            'transDate' => '20270106',
            'transTime' => '07:55:00',
            'transTimestamp' => '2027-01-06T00:55:00.000Z',
            'sender' => ['displayName' => 'นาย ลูกค้า ด', 'name' => 'Mr. Customer D', 'account' => ['value' => 'xxx-x-x1111-x']],
            'receiver' => ['displayName' => 'นาย สวน เ', 'name' => 'MR. SUAN K', 'account' => ['value' => 'xxx-x-x6789-x']],
            'amount' => 80,
        ], $override);
    }

    /** What the fake SlipOK answers next (one fake for the whole test, so it can change). */
    private mixed $answer = null;

    private function fakeSlipOk(): void
    {
        Http::fake(fn () => is_callable($this->answer) ? ($this->answer)() : $this->answer);
    }

    private function fakeSlip(array $data): void
    {
        $this->answer = fn () => Http::response(['success' => true, 'data' => $data]);
    }

    private function fakeError(int $code, array $extra = []): void
    {
        $this->answer = fn () => Http::response(['code' => $code, 'message' => 'error'] + $extra, 400);
    }

    private function policyHash(): string
    {
        preg_match('/name="policy_hash" value="([a-f0-9]+)"/', $this->get('/reserve')->getContent(), $m);

        return $m[1];
    }

    private function book(array $override = []): Booking
    {
        $this->post('/reserve', array_merge([
            'area_id' => Area::where('code', 'w1')->value('id'),
            'date' => self::OPEN_DAY,
            'time_slot_id' => TimeSlot::where('code', 'h10')->value('id'),
            'guests' => 1,
            'has_pets' => 'no',
            'customer_name' => 'คุณสมใจ ใจดี',
            'phone' => '081-234-5678',
            'consent' => '1',
            'cancellation_accepted' => '1',
            'policy_hash' => $this->policyHash(),
            'payment_account_id' => $this->account->id,
            'slip' => UploadedFile::fake()->image('slip.jpg'),
        ], $override))->assertRedirect('/reserve/done');

        return Booking::latest('id')->firstOrFail();
    }

    // ------------------------------------------------------------ bookings

    public function test_a_correct_slip_marks_the_booking_paid_and_confirmed(): void
    {
        $this->fakeSlip($this->slip(['transRef' => 'REF-OK-1']));

        $booking = $this->book();

        $this->assertSame('80.00', $booking->amount);
        $this->assertSame('verified', $booking->payment_status);
        $this->assertSame('confirmed', $booking->status);
        $this->assertNull($booking->confirmed_by);
        $this->assertNull($booking->payment_checked_by);
        $this->assertNotNull($booking->confirmed_at);

        $check = $booking->latestSlipCheck;
        $this->assertSame('passed', $check->status);
        $this->assertSame('REF-OK-1', $check->claimed_ref);
        $this->assertSame('xxx-x-x6789-x', $check->receiver_account);
        $this->assertSame('2027-01-06 07:55', $check->trans_at->format('Y-m-d H:i'));

        Http::assertSent(fn (Request $request) => $request->url() === SlipOk::BASE_URL.'12345'
            && $request->hasHeader('x-authorization', 'test-key-abcd')
            && $request->isMultipart());

        $this->get('/reserve/done')->assertOk()->assertSee('จองสำเร็จ ชำระเงินเรียบร้อยแล้ว')->assertSee('ยืนยันแล้ว');

        // The admins are told, with the slip result.
        $note = $this->owner->notifications()->sole()->data;
        $this->assertSame('การจองใหม่ '.$booking->code, $note['title']);
        $this->assertStringContainsString('สลิปผ่าน SlipOK ยืนยันการจองอัตโนมัติแล้ว', $note['body']);
    }

    public function test_a_wrong_amount_is_left_for_the_admin_and_the_customer_is_not_blocked(): void
    {
        $this->fakeSlip($this->slip(['amount' => 50]));

        $booking = $this->book();

        $this->assertSame('pending', $booking->status);
        $this->assertSame('unverified', $booking->payment_status);
        $check = $booking->latestSlipCheck;
        $this->assertSame('failed', $check->status);
        $this->assertSame('underpaid', $check->reason);
        $this->assertSame('ยอดในสลิป 50.00 บาท ต้องชำระ 80.00 บาท โอนขาด 30.00 บาท', $check->message);
        $this->assertSame('โอนขาด 30 ฿', $check->badgeLabel());

        $this->get('/reserve/done')->assertOk()
            ->assertSee('ส่งคำขอจองเรียบร้อยแล้ว')
            ->assertSee('รอตรวจสอบสลิป')
            ->assertDontSee('โอนขาด')
            ->assertDontSee('SlipOK');
    }

    public function test_paying_too_much_also_waits_for_the_admin(): void
    {
        $this->fakeSlip($this->slip(['amount' => 100.5]));

        $booking = $this->book();

        $this->assertSame('pending', $booking->status);
        $check = $booking->latestSlipCheck;
        $this->assertSame(['failed', 'overpaid'], [$check->status, $check->reason]);
        $this->assertSame('โอนเกิน 20.50 ฿', $check->badgeLabel());
        $this->assertStringEndsWith('โอนเกิน 20.50 บาท', $check->message);
    }

    public function test_checks_saved_before_the_split_still_say_how_much(): void
    {
        $check = new SlipCheck(['status' => 'failed', 'reason' => 'amount_mismatch', 'amount' => 70, 'expected_amount' => 80]);
        $this->assertSame('โอนขาด 10 ฿', $check->badgeLabel());

        // SlipOK's own "amount mismatch" (1013) carries no amounts: the general label stays.
        $this->assertSame('ยอดไม่ตรง', (new SlipCheck(['status' => 'failed', 'reason' => 'amount_mismatch']))->badgeLabel());
    }

    public function test_a_transfer_to_another_account_fails(): void
    {
        $this->fakeSlip($this->slip(['receiver' => ['account' => ['value' => 'xxx-x-x4321-x']]]));

        $check = $this->book()->latestSlipCheck;

        $this->assertSame('failed', $check->status);
        $this->assertSame('wrong_account', $check->reason);
    }

    public function test_one_slip_cannot_pay_for_two_bookings(): void
    {
        $this->fakeSlip($this->slip(['transRef' => 'REF-SAME']));
        $first = $this->book();
        $second = $this->book(['time_slot_id' => TimeSlot::where('code', 'afternoon')->value('id')]);

        $this->assertSame('verified', $first->payment_status);
        $this->assertSame('unverified', $second->payment_status);
        $this->assertSame('duplicate', $second->latestSlipCheck->reason);
        $this->assertStringContainsString($first->code, $second->latestSlipCheck->message);
    }

    public function test_several_problems_are_all_listed(): void
    {
        $this->fakeSlip($this->slip(['amount' => 10, 'receiver' => ['account' => ['value' => 'xxx-x-x4321-x']]]));

        $check = $this->book()->latestSlipCheck;

        $this->assertSame(['wrong_account', 'underpaid'], $check->issues);
        $this->assertTrue($check->hasIssue('underpaid'));
    }

    public function test_an_old_slip_is_flagged(): void
    {
        $this->fakeSlip($this->slip(['transTimestamp' => '2026-12-20T03:00:00.000Z']));

        $this->assertSame('old_slip', $this->book()->latestSlipCheck->reason);
    }

    public function test_an_image_without_a_payment_qr_fails(): void
    {
        $this->fakeError(1007);

        $booking = $this->book();

        $this->assertSame('failed', $booking->latestSlipCheck->status);
        $this->assertSame('not_slip', $booking->latestSlipCheck->reason);
        $this->assertSame('pending', $booking->status);
    }

    public function test_bank_down_is_retried_later_by_the_schedule(): void
    {
        $this->fakeError(1009);
        $booking = $this->book();

        $check = $booking->latestSlipCheck;
        $this->assertSame('error', $check->status);
        $this->assertSame('bank_down', $check->reason);
        $this->assertSame(15, (int) round(now()->diffInMinutes($check->retry_after)));

        // Not due yet: nothing is sent.
        $this->fakeSlip($this->slip());
        $this->artisan('slipok:retry')->assertSuccessful();
        Http::assertSentCount(1);

        $this->travel(16)->minutes();
        $this->artisan('slipok:retry')->assertSuccessful();

        $booking->refresh();
        $this->assertSame('verified', $booking->payment_status);
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame(2, $booking->slipChecks()->count());
        $this->assertSame('ผลตรวจสลิปล่าสุด '.$booking->code, $this->owner->notifications()->latest()->first()->data['title']);
    }

    public function test_a_delayed_slip_waits_as_long_as_the_bank_says(): void
    {
        $this->fakeError(1010, ['data' => ['delay' => 3]]);

        $check = $this->book()->latestSlipCheck;

        $this->assertSame('delayed', $check->reason);
        $this->assertSame(4, (int) round(now()->diffInMinutes($check->retry_after)));
    }

    public function test_quota_and_config_problems_are_temporary_errors(): void
    {
        $this->fakeError(1004);
        $this->assertSame(['error', 'quota'], [$this->book()->latestSlipCheck->status, Booking::latest('id')->first()->latestSlipCheck->reason]);

        $this->fakeError(1002);
        $check = $this->book(['time_slot_id' => TimeSlot::where('code', 'afternoon')->value('id')])->latestSlipCheck;
        $this->assertSame('config', $check->reason);
    }

    public function test_a_network_failure_never_stops_the_booking(): void
    {
        $this->answer = fn () => throw new ConnectionException('timeout');

        $booking = $this->book();

        $this->assertSame('pending', $booking->status);
        $this->assertSame('network', $booking->latestSlipCheck->reason);
        $this->get('/reserve/done')->assertOk()->assertSee($booking->code);
    }

    public function test_an_odd_answer_is_a_temporary_error(): void
    {
        $this->answer = fn () => Http::response('<html>bad gateway</html>', 502);

        $this->assertSame('unknown', $this->book()->latestSlipCheck->reason);
    }

    public function test_nothing_is_sent_when_slipok_is_off(): void
    {
        $this->enable(false);

        $booking = $this->book();

        Http::assertNothingSent();
        $this->assertSame(0, SlipCheck::count());
        $this->assertSame('pending', $booking->status);
    }

    public function test_a_booking_without_a_slip_is_not_checked(): void
    {

        $this->book(['slip' => null]);

        Http::assertNothingSent();
        $this->assertSame(0, SlipCheck::count());
    }

    // ------------------------------------------------------------ receiver matching

    public function test_a_promptpay_transfer_matches_by_phone(): void
    {
        $this->fakeSlip($this->slip(['receiver' => ['account' => ['value' => ''], 'proxy' => ['type' => 'MSISDN', 'value' => '081-xxx-5678']]]));

        $this->assertSame('passed', $this->book()->latestSlipCheck->status);
    }

    public function test_numbers_are_compared_digit_by_digit(): void
    {
        $this->assertTrue(SlipVerifier::sameNumber('1234567890', 'xxxxx6789x'));
        $this->assertFalse(SlipVerifier::sameNumber('1234567890', 'xxxxx4321x'));
        $this->assertNull(SlipVerifier::sameNumber('1234567890', 'xxxxxxxx9x'));
        // Different lengths line up from the right.
        $this->assertTrue(SlipVerifier::sameNumber('0001234567890', 'xxxxx6789x'));
    }

    public function test_a_qr_only_account_is_matched_by_name_or_left_to_the_admin(): void
    {
        $verifier = app(SlipVerifier::class);
        $qrOnly = new PaymentAccount(['holder' => 'นางสาว พรรณี ขอนแก่น']);

        $this->assertTrue($verifier->receiverMatches($qrOnly, ['receiver' => ['displayName' => 'น.ส. พรรณี ข']]));
        $this->assertNull($verifier->receiverMatches($qrOnly, ['receiver' => ['displayName' => 'MS. PANNEE K']]));
        $this->assertNull($verifier->receiverMatches(null, []));
    }

    // ------------------------------------------------------------ courses and apps

    public function test_a_course_slip_that_passes_confirms_the_seat(): void
    {
        $course = Course::where('slug', 'life-story-ai')->firstOrFail();
        $course->update(['price' => 1500, 'badge' => 'none']);
        $course->paymentAccounts()->attach($this->account);
        $this->fakeSlip($this->slip(['amount' => 1500]));

        $this->post('/courses/life-story-ai/register', [
            'course_session_id' => $course->sessions()->orderBy('date')->value('id'),
            'name' => 'สมใจ ใจดี',
            'phone' => '0812345678',
            'consent' => '1',
            'payment_account_id' => $this->account->id,
            'slip' => UploadedFile::fake()->image('slip.png'),
        ])->assertRedirect('/courses/registered');

        $reg = CourseRegistration::sole();
        $this->assertSame('verified', $reg->payment_status);
        $this->assertSame('confirmed', $reg->status);
        $this->get('/courses/registered')->assertSee('สมัครเรียนสำเร็จ ชำระเงินเรียบร้อยแล้ว');
        $this->get('/courses/registered?lang=en')->assertSee('Registration confirmed and paid');
    }

    public function test_a_pdf_slip_is_left_for_the_admin_without_calling_slipok(): void
    {
        $course = Course::where('slug', 'life-story-ai')->firstOrFail();
        $course->update(['price' => 1500, 'badge' => 'none']);

        $this->post('/courses/life-story-ai/register', [
            'course_session_id' => $course->sessions()->orderBy('date')->value('id'),
            'name' => 'สมใจ ใจดี',
            'phone' => '0812345678',
            'consent' => '1',
            'payment_account_id' => $this->account->id,
            'slip' => UploadedFile::fake()->create('slip.pdf', 100, 'application/pdf'),
        ])->assertRedirect('/courses/registered');

        Http::assertNothingSent();
        $reg = CourseRegistration::sole();
        $this->assertSame('pending', $reg->payment_status);
        $this->assertSame(['skipped', 'pdf'], [$reg->latestSlipCheck->status, $reg->latestSlipCheck->reason]);
        $this->get('/courses/registered')->assertSee('รอตรวจสอบสลิป');
    }

    public function test_an_app_order_slip_that_passes_marks_the_order_paid(): void
    {
        $app = ShowcaseApp::create(['title' => ['th' => 'แอปขาย'], 'price' => 990, 'is_published' => true]);
        $this->fakeSlip($this->slip(['amount' => 990]));

        $this->post(route('apps.order.store', $app), [
            'payment_account_id' => $this->account->id,
            'customer_name' => 'สมชาย ใจดี',
            'phone' => '081-234-5678',
            'email' => 'buyer@example.com',
            'slip' => UploadedFile::fake()->image('slip.jpg'),
            'consent' => '1',
        ])->assertRedirect(route('apps.order.done', $app));

        $order = AppOrder::sole();
        $this->assertSame('paid', $order->status);
        $this->assertNull($order->checked_by);
        $this->get(route('apps.order.done', $app))->assertSee('สั่งซื้อสำเร็จ ชำระเงินเรียบร้อยแล้ว')->assertSee('ชำระแล้ว');

        // Deleting the order removes its checks too.
        $order->delete();
        $this->assertSame(0, SlipCheck::count());
    }

    // ------------------------------------------------------------ admin

    public function test_admin_sees_the_result_and_can_check_again(): void
    {
        $this->fakeSlip($this->slip(['amount' => 50]));
        $booking = $this->book();

        $this->actingAs($this->owner);
        Livewire::test(ListBookings::class)
            ->assertSee('ผลตรวจสลิป')
            ->assertSee('โอนขาด 30 ฿')
            ->filterTable('slip_check', 'underpaid')
            ->assertCanSeeTableRecords([$booking])
            ->filterTable('slip_check', 'overpaid')
            ->assertCanNotSeeTableRecords([$booking])
            ->filterTable('slip_check', 'failed')
            ->assertCanSeeTableRecords([$booking])
            ->filterTable('slip_check', 'passed')
            ->assertCanNotSeeTableRecords([$booking]);

        $this->get('/admin/bookings/'.$booking->id)->assertOk()
            ->assertSee('ผลตรวจสลิปอัตโนมัติ (SlipOK)')
            ->assertSee('ยอดในสลิป 50.00 บาท ต้องชำระ 80.00 บาท โอนขาด 30.00 บาท');

        // The customer sent the right amount in the end; checking again passes.
        $this->fakeSlip($this->slip(['amount' => 80]));
        Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
            ->assertActionVisible('recheckSlip')
            ->callAction('recheckSlip')
            ->assertNotified('สลิปผ่าน บันทึกว่าชำระแล้ว');

        $booking->refresh();
        $this->assertSame('verified', $booking->payment_status);
        $this->assertSame($this->owner->id, $booking->latestSlipCheck->checked_by);
        $this->get('/admin/bookings/'.$booking->id)->assertSee('ระบบ (SlipOK)');

        Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])->assertActionHidden('recheckSlip');
    }

    public function test_recheck_is_offered_on_sign_ups_and_orders(): void
    {
        $this->actingAs($this->owner);
        $course = Course::where('slug', 'life-story-ai')->firstOrFail();
        Storage::disk('local')->put('slips/courses/a.jpg', 'x');
        $reg = CourseRegistration::create([
            'code' => 'CB-TEST-1', 'course_id' => $course->id, 'course_session_id' => $course->sessions()->value('id'),
            'name' => 'ก', 'phone' => '0812345678', 'amount' => 1500, 'payment_required' => true,
            'payment_status' => 'pending', 'slip_path' => 'slips/courses/a.jpg', 'status' => 'pending',
        ]);
        Livewire::test(ViewCourseRegistration::class, ['record' => $reg->getRouteKey()])->assertActionVisible('recheckSlip');

        $order = AppOrder::create([
            'code' => 'APP-TEST-1', 'app_title' => 'แอป', 'amount' => 990, 'customer_name' => 'ข',
            'phone' => '0812345678', 'email' => 'b@example.com', 'slip_path' => 'slips/apps/a.jpg', 'status' => 'pending',
        ]);
        Livewire::test(ViewAppOrder::class, ['record' => $order->getRouteKey()])->assertActionVisible('recheckSlip');

        $this->enable(false);
        Livewire::test(ViewAppOrder::class, ['record' => $order->getRouteKey()])->assertActionHidden('recheckSlip');
    }

    public function test_settings_keep_the_key_encrypted_and_blank_keeps_it(): void
    {
        $this->actingAs($this->owner);
        $this->answer = fn () => Http::response(['success' => true, 'data' => ['quota' => 420, 'specialQuota' => 0, 'endDate' => '2027-06-30T00:00:00.000Z']]);

        Livewire::test(SlipOkSettings::class)
            ->assertSee('••••abcd')
            ->assertSee('420 ครั้ง')
            ->fillForm(['enabled' => true, 'branch_id' => '777', 'api_key' => 'new-secret-key-9999'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertSet('data.api_key', null);

        $this->assertSame('777', SlipOk::branchId());
        $this->assertSame('new-secret-key-9999', SlipOk::apiKey());
        $this->assertStringNotContainsString('new-secret-key-9999', (string) Setting::where('key', 'api_key')->first()->getRawOriginal('value'));

        Livewire::test(SlipOkSettings::class)
            ->fillForm(['enabled' => true, 'branch_id' => '777', 'api_key' => ''])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('new-secret-key-9999', SlipOk::apiKey());

        Livewire::test(SlipOkSettings::class)
            ->call('testConnection')
            ->assertNotified('เชื่อมต่อได้');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/777/quota') && $r->hasHeader('x-authorization', 'new-secret-key-9999'));
    }

    public function test_settings_need_branch_and_key_when_switched_on(): void
    {
        Setting::where('group', 'slipok')->delete();
        $this->actingAs($this->owner);

        Livewire::test(SlipOkSettings::class)
            ->fillForm(['enabled' => true, 'branch_id' => '', 'api_key' => ''])
            ->call('save')
            ->assertHasFormErrors(['branch_id' => 'required', 'api_key' => 'required']);

        Livewire::test(SlipOkSettings::class)
            ->fillForm(['enabled' => false])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertFalse(SlipOk::ready());
    }

    public function test_staff_cannot_open_the_settings(): void
    {
        $staff = User::factory()->create(['username' => 'staff', 'role' => User::ROLE_STAFF, 'is_active' => true]);

        $this->actingAs($staff)->get('/admin/slipok-settings')->assertForbidden();
        $this->actingAs($this->owner)->get('/admin/slipok-settings')->assertOk();
    }
}
