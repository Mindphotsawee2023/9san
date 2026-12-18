<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Booking;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\TimeSlot;
use Database\Seeders\DemoCourseSeeder;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LookupTest extends TestCase
{
    use RefreshDatabase;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-01-06 08:00', 'Asia/Bangkok'));
        $this->seed([StarterDataSeeder::class, DemoCourseSeeder::class]);

        $this->booking = $this->book(['code' => 'WS-270107-ABCDE']);
    }

    private function book(array $attributes = []): Booking
    {
        return Booking::create($attributes + [
            'area_id' => Area::where('code', 'w1')->value('id'),
            'time_slot_id' => TimeSlot::where('code', 'morning')->value('id'),
            'date' => '2027-01-07',
            'customer_name' => 'สมใจ ใจดี',
            'phone' => '081-234-5678',
            'amount' => 200,
            'slip_path' => 'slips/bookings/x.jpg',
        ]);
    }

    /** The cards' HTML for a search, as the page receives it while typing. */
    private function find(string $query): string
    {
        return $this->getJson('/my-bookings/find?q='.urlencode($query))->assertOk()->json('html');
    }

    public function test_done_page_has_keep_code_tools(): void
    {
        $this->withSession(['booking_id' => $this->booking->id])
            ->get('/reserve/done')
            ->assertOk()
            ->assertSee('data-keep-code', false)
            ->assertSee('เพิ่มลงปฏิทิน')
            ->assertSee('2027-01-07T09:00:00+07:00', false);
    }

    public function test_the_phone_is_kept_as_digits_for_searching(): void
    {
        $this->assertSame('0812345678', $this->booking->phone_digits);
        $this->booking->update(['phone' => '+66 89 999 0000']);
        $this->assertSame('0899990000', $this->booking->fresh()->phone_digits);
    }

    public function test_a_whole_code_finds_the_booking_with_the_person_masked(): void
    {
        $html = $this->find('ws-270107-abcde');

        $this->assertStringContainsString('WS-270107-ABCDE', $html);
        $this->assertStringContainsString('สมใจ ใ***', $html);
        $this->assertStringContainsString('•••-•••-5678', $html);
        $this->assertStringNotContainsString('ใจดี', $html);
        $this->assertStringNotContainsString('081-234-5678', $html);
        $this->assertStringContainsString('รอเจ้าของสวนยืนยัน', $html);
        $this->assertStringContainsString('เจ้าของสวนกำลังตรวจสลิป', $html);
    }

    public function test_part_of_a_code_or_phone_shows_a_hint_and_no_bookings(): void
    {
        $html = $this->find('WS-2701');
        $this->assertStringContainsString('พิมพ์รหัสจองให้ครบ', $html);
        $this->assertStringNotContainsString('WS-270107-ABCDE', $html);

        $html = $this->find('0812');
        $this->assertStringContainsString('พิมพ์เบอร์โทรให้ครบ', $html);
        $this->assertStringNotContainsString('WS-270107-ABCDE', $html);

        $this->assertStringContainsString('พิมพ์อย่างน้อย 3 ตัวอักษร', $this->find('สม'));
    }

    public function test_a_phone_finds_every_booking_however_it_is_typed(): void
    {
        $old = $this->book(['code' => 'WS-261101-OLDER', 'date' => '2026-11-01']);
        $this->book(['code' => 'WS-270107-OTHER', 'phone' => '0899999999']);

        foreach (['0812345678', '081-234-5678', '+66 81 234 5678'] as $typed) {
            $html = $this->find($typed);
            $this->assertStringContainsString('WS-270107-ABCDE', $html, $typed);
            $this->assertStringContainsString($old->code, $html, $typed);
            $this->assertStringNotContainsString('WS-270107-OTHER', $html, $typed);
        }
        $this->getJson('/my-bookings/find?q=0812345678')->assertJsonPath('type', 'phone')->assertJsonPath('count', 2);
    }

    public function test_a_name_finds_recent_bookings_only(): void
    {
        $this->book(['code' => 'WS-261101-OLDER', 'date' => '2026-11-01']);
        $this->book(['code' => 'WS-270108-TITLE', 'customer_name' => 'คุณสมใจ รักสวน']);
        $this->book(['code' => 'WS-270107-OTHER', 'customer_name' => 'มานี มีนา']);

        $html = $this->find('สมใ');

        $this->assertStringContainsString('WS-270107-ABCDE', $html);
        $this->assertStringContainsString('WS-270108-TITLE', $html); // "คุณ" before the name
        $this->assertStringNotContainsString('WS-261101-OLDER', $html); // more than 30 days ago
        $this->assertStringNotContainsString('WS-270107-OTHER', $html);
        $this->assertStringContainsString('คุณสมใจ ร***', $html);
        // LIKE wildcards are plain text.
        $this->assertStringContainsString('ไม่พบการจอง', $this->find('%%%'));
    }

    public function test_the_steps_follow_the_booking(): void
    {
        $this->booking->update(['payment_status' => 'verified', 'payment_checked_at' => now(), 'status' => 'confirmed', 'confirmed_at' => now()]);

        $html = $this->find('WS-270107-ABCDE');
        $this->assertSame(3, substr_count($html, 'data-step="done"'));
        $this->assertSame(0, substr_count($html, 'data-step="now"'));
        $this->assertStringContainsString('รอถึงวัน', $html);
        $this->assertStringContainsString('ยืนยันเรียบร้อย มาถึงก่อนเวลาประมาณ 10 นาที', $html);
        $this->assertStringContainsString('6 ม.ค. 08:00', $html);

        $this->booking->update(['status' => 'pending', 'payment_status' => 'unverified', 'confirmed_at' => null]);
        $html = $this->find('WS-270107-ABCDE');
        $this->assertSame(1, substr_count($html, 'data-step="done"'));
        $this->assertMatchesRegularExpression('/data-step="now"\s+aria-current="step"/', $html);

        $this->booking->cancel();
        $html = $this->find('WS-270107-ABCDE');
        $this->assertStringContainsString('data-cancelled', $html);
        $this->assertStringContainsString('ยกเลิกแล้ว', $html);
        $this->assertStringNotContainsString('data-step="now"', $html);

        $free = $this->book(['code' => 'WS-270107-FREE0', 'amount' => 0, 'slip_path' => null]);
        $this->assertStringContainsString('ไม่มีค่าใช้จ่าย', $this->find($free->code));
    }

    public function test_a_course_registration_is_found_by_phone(): void
    {
        $course = Course::where('slug', 'life-story-ai')->first();
        $session = $course->sessions()->orderBy('date')->first();
        CourseRegistration::create([
            'code' => 'CB-270110-12345', 'course_id' => $course->id, 'course_session_id' => $session->id,
            'name' => 'สมใจ ใจดี', 'phone' => '0812345678', 'status' => 'confirmed',
        ]);

        $html = $this->find('0812345678');
        $this->assertStringContainsString('CB-270110-12345', $html);
        $this->assertStringContainsString('ยืนยันที่นั่งแล้ว', $html);
        $this->assertStringContainsString('ไม่มีค่าใช้จ่าย', $html);
    }

    public function test_the_page_searches_without_javascript(): void
    {
        $this->get('/my-bookings?q=WS-270107-ABCDE')
            ->assertOk()
            ->assertSee('WS-270107-ABCDE')
            ->assertSee('value="WS-270107-ABCDE"', false)
            ->assertSee('data-track-list', false);

        $this->get('/my-bookings')->assertOk()->assertSee('เริ่มพิมพ์เพื่อค้นหา')->assertSee('data-lookup', false);
        $this->get('/my-bookings?lang=en')->assertOk()->assertSee('My bookings')->assertSee('Find a booking');
    }

    public function test_searching_is_rate_limited(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->getJson('/my-bookings/find?q=0812345678')->assertOk();
        }
        $this->getJson('/my-bookings/find?q=0812345678')->assertStatus(429);
    }

    public function test_status_needs_matching_phone(): void
    {
        $this->booking->update(['status' => 'confirmed']);

        $this->postJson('/my-bookings/status', ['items' => [['code' => 'WS-270107-ABCDE', 'phone' => '0812345678']]])
            ->assertOk()
            ->assertJsonPath('items.WS-270107-ABCDE.status', 'confirmed')
            ->assertJsonPath('items.WS-270107-ABCDE.status_label', 'ยืนยันแล้ว')
            ->assertJsonPath('html', fn (string $html) => str_contains($html, 'data-code="WS-270107-ABCDE"') && str_contains($html, 'บันทึกไว้ในเครื่องนี้ 1 รายการ'));

        $this->postJson('/my-bookings/status', ['items' => [['code' => 'WS-270107-ABCDE', 'phone' => '0800000000']]])
            ->assertOk()
            ->assertJsonMissingPath('items.WS-270107-ABCDE')
            ->assertJsonPath('html', fn (string $html) => ! str_contains($html, 'WS-270107-ABCDE'));
    }
}
