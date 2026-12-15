<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\CourseSession;
use App\Models\PaymentAccount;
use Database\Seeders\DemoCourseSeeder;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-01-06 08:00', 'Asia/Bangkok'));
        $this->seed([StarterDataSeeder::class, DemoCourseSeeder::class]);
        $this->course = Course::where('slug', 'life-story-ai')->firstOrFail();
    }

    private function firstSession(): CourseSession
    {
        return $this->course->sessions()->orderBy('date')->firstOrFail();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'course_session_id' => $this->firstSession()->id,
            'name' => 'สมใจ ใจดี',
            'phone' => '0812345678',
            'consent' => '1',
        ], $overrides);
    }

    private function makePaid(): PaymentAccount
    {
        $this->course->update(['price' => 1500, 'badge' => 'none']);
        $account = PaymentAccount::create(['bank_name' => 'กสิกรไทย', 'holder' => 'Pannee Khon', 'account_number' => '123-4-56789-0']);
        $this->course->paymentAccounts()->attach($account);

        return $account;
    }

    public function test_course_list_and_detail_pages(): void
    {
        $this->get('/courses')->assertOk()->assertSee('บางเรื่องราว…มีเพียงคุณเท่านั้นที่เล่าได้')->assertSee('เหลือ 6 ที่');
        $this->get('/courses/life-story-ai')->assertOk()->assertSee('เปิดความทรงจำ')->assertSee('ส่งคำขอสมัครเรียน');
        $this->get('/courses/life-story-ai?lang=en')->assertOk()->assertSee('Some stories only you can tell');
    }

    public function test_unpublished_course_is_hidden(): void
    {
        $this->course->update(['is_published' => false]);

        $this->get('/courses')->assertDontSee('บางเรื่องราว');
        $this->get('/courses/life-story-ai')->assertNotFound();
    }

    public function test_free_registration_is_created(): void
    {
        $this->post('/courses/life-story-ai/register', $this->payload(['line_id' => 'somjai']))
            ->assertRedirect('/courses/registered');

        $reg = CourseRegistration::sole();
        $this->assertSame('pending', $reg->status);
        $this->assertSame('not_required', $reg->payment_status);
        $this->assertFalse($reg->payment_required);
        $this->assertMatchesRegularExpression('/^CB-\d{6}-[A-Z2-9]{5}$/', $reg->code);

        $this->get('/courses/registered')->assertOk()->assertSee($reg->code);
    }

    public function test_full_session_refuses_more_registrations(): void
    {
        $this->firstSession()->update(['capacity' => 1]);

        $this->post('/courses/life-story-ai/register', $this->payload())->assertRedirect('/courses/registered');
        $this->post('/courses/life-story-ai/register', $this->payload(['phone' => '0899999999']))
            ->assertSessionHasErrors('course_session_id');

        $this->assertSame(1, CourseRegistration::count());
    }

    public function test_cancelled_registration_frees_the_seat(): void
    {
        $this->firstSession()->update(['capacity' => 1]);
        $this->post('/courses/life-story-ai/register', $this->payload());
        CourseRegistration::sole()->update(['status' => 'cancelled']);

        $this->post('/courses/life-story-ai/register', $this->payload())->assertRedirect('/courses/registered');
    }

    public function test_past_or_switched_off_session_cannot_be_booked(): void
    {
        $this->firstSession()->update(['is_active' => false]);
        $this->post('/courses/life-story-ai/register', $this->payload())->assertSessionHasErrors('course_session_id');

        $this->firstSession()->update(['is_active' => true, 'date' => '2027-01-01']);
        $this->post('/courses/life-story-ai/register', $this->payload())->assertSessionHasErrors('course_session_id');
    }

    public function test_paid_course_needs_an_account_choice_and_a_slip(): void
    {
        $account = $this->makePaid();

        $this->post('/courses/life-story-ai/register', $this->payload())->assertSessionHasErrors('payment_account_id');
        $this->post('/courses/life-story-ai/register', $this->payload(['payment_account_id' => $account->id]))->assertSessionHasErrors('slip');
        $this->assertSame(0, CourseRegistration::count());
    }

    public function test_paid_registration_stores_slip_privately_and_the_chosen_account(): void
    {
        Storage::fake('local');
        $account = $this->makePaid();

        $this->get('/courses/life-story-ai')->assertSee('123-4-56789-0')->assertSee('เลือกบัญชีที่โอนเงิน');
        $this->post('/courses/life-story-ai/register', $this->payload([
            'payment_account_id' => $account->id,
            'slip' => UploadedFile::fake()->create('slip.pdf', 200, 'application/pdf'),
            'public_name_consent' => '1',
        ]))->assertRedirect('/courses/registered');

        $reg = CourseRegistration::sole();
        $this->assertSame('1500.00', $reg->amount);
        $this->assertSame('pending', $reg->payment_status);
        $this->assertTrue($reg->public_name_consent);
        $this->assertSame($account->id, $reg->payment_account_id);
        $this->assertSame('กสิกรไทย · 123-4-56789-0 · Pannee Khon', $reg->payment_account_label);
        Storage::disk('local')->assertExists($reg->slip_path);
        $this->get('/courses/registered')->assertSee('กสิกรไทย · 123-4-56789-0');

        // The saved copy stays when the account is later deleted.
        $account->delete();
        $reg->refresh();
        $this->assertNull($reg->payment_account_id);
        $this->assertSame('กสิกรไทย · 123-4-56789-0 · Pannee Khon', $reg->payment_account_label);
    }

    public function test_an_account_the_course_does_not_offer_is_refused(): void
    {
        Storage::fake('local');
        $this->makePaid();
        $other = PaymentAccount::create(['bank_name' => 'กรุงเทพ', 'account_number' => '999-9-99999-9']);
        $off = PaymentAccount::create(['bank_name' => 'ปิดแล้ว', 'account_number' => '111', 'is_active' => false]);
        $this->course->paymentAccounts()->attach($off);

        foreach ([$other->id, $off->id, 999999, 'abc', '1e1'] as $id) {
            $this->post('/courses/life-story-ai/register', $this->payload([
                'payment_account_id' => $id,
                'slip' => UploadedFile::fake()->image('s.jpg'),
            ]))->assertSessionHasErrors('payment_account_id');
        }
        $this->assertSame(0, CourseRegistration::count());
        Storage::disk('local')->assertDirectoryEmpty('slips/courses');
    }

    public function test_paid_course_without_bank_account_does_not_take_signups(): void
    {
        $this->course->update(['price' => 500]);

        $this->post('/courses/life-story-ai/register', $this->payload(['slip' => UploadedFile::fake()->image('s.jpg')]))
            ->assertSessionHasErrors('course_session_id');
    }

    public function test_only_verified_consenting_names_are_listed(): void
    {
        $this->makePaid();
        $base = ['course_id' => $this->course->id, 'course_session_id' => $this->firstSession()->id, 'phone' => '0800000000', 'payment_required' => true, 'status' => 'confirmed'];
        CourseRegistration::create($base + ['code' => 'CB-1', 'name' => 'สมใจ ใจดี', 'payment_status' => 'verified', 'public_name_consent' => true, 'payment_checked_at' => now()]);
        CourseRegistration::create($base + ['code' => 'CB-2', 'name' => 'ไม่ยอม เปิดเผย', 'payment_status' => 'verified', 'public_name_consent' => false]);
        CourseRegistration::create($base + ['code' => 'CB-3', 'name' => 'ยังไม่ ตรวจ', 'payment_status' => 'pending', 'public_name_consent' => true]);

        $this->get('/courses/life-story-ai')
            ->assertSee('สมใจ ใ.')
            ->assertDontSee('ใจดี')
            ->assertDontSee('ไม่ยอม')
            ->assertDontSee('ยังไม่ ตรวจ');
    }

    public function test_interest_form_when_no_session_is_open(): void
    {
        $this->course->sessions()->delete();

        $this->get('/courses/life-story-ai')->assertSee('ส่งความสนใจถึงเจ้าของสวน');
        $this->post('/courses/life-story-ai/interest', ['name' => 'สมใจ ใจดี', 'phone' => '0812345678', 'consent' => '1', 'note' => 'สะดวกวันเสาร์'])
            ->assertRedirect('/courses/registered');

        $reg = CourseRegistration::sole();
        $this->assertSame('waitlist', $reg->status);
        $this->assertNull($reg->course_session_id);
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->post('/courses/life-story-ai/register', $this->payload(['website' => 'http://spam.example']))
            ->assertSessionHasErrors('website');
    }
}
