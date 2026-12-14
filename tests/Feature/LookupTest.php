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

        $this->booking = Booking::create([
            'code' => 'WS-270107-ABCDE',
            'area_id' => Area::where('code', 'w1')->value('id'),
            'time_slot_id' => TimeSlot::where('code', 'morning')->value('id'),
            'date' => '2027-01-07',
            'customer_name' => 'สมใจ ใจดี',
            'phone' => '081-234-5678',
            'amount' => 200,
        ]);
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

    public function test_lookup_by_phone_and_date_finds_booking(): void
    {
        // Different formatting of the same number still matches.
        $this->post('/my-bookings', ['phone' => '+66 81 234 5678', 'date' => '2027-01-07'])
            ->assertOk()
            ->assertSee('WS-270107-ABCDE')
            ->assertSee('สมใจ ใ.')
            ->assertDontSee('ใจดี')
            ->assertSee('รอเจ้าของสวนยืนยัน');
    }

    public function test_lookup_with_wrong_phone_or_date_finds_nothing(): void
    {
        $this->post('/my-bookings', ['phone' => '0899999999', 'date' => '2027-01-07'])
            ->assertOk()->assertDontSee('WS-270107-ABCDE')->assertSee('ไม่พบการจอง');

        $this->post('/my-bookings', ['phone' => '0812345678', 'date' => '2027-01-08'])
            ->assertOk()->assertDontSee('WS-270107-ABCDE');
    }

    public function test_lookup_finds_course_registration_by_session_date(): void
    {
        $course = Course::where('slug', 'life-story-ai')->first();
        $session = $course->sessions()->orderBy('date')->first();
        CourseRegistration::create([
            'code' => 'CB-TEST-12345', 'course_id' => $course->id, 'course_session_id' => $session->id,
            'name' => 'สมใจ ใจดี', 'phone' => '0812345678', 'status' => 'confirmed',
        ]);

        $this->post('/my-bookings', ['phone' => '0812345678', 'date' => $session->date->toDateString()])
            ->assertSee('CB-TEST-12345')
            ->assertSee('ยืนยันที่นั่งแล้ว');
    }

    public function test_status_needs_matching_phone(): void
    {
        $this->booking->update(['status' => 'confirmed']);

        $this->postJson('/my-bookings/status', ['items' => [['code' => 'WS-270107-ABCDE', 'phone' => '0812345678']]])
            ->assertOk()
            ->assertJsonPath('items.WS-270107-ABCDE.status', 'confirmed')
            ->assertJsonPath('items.WS-270107-ABCDE.status_label', 'ยืนยันแล้ว');

        $this->postJson('/my-bookings/status', ['items' => [['code' => 'WS-270107-ABCDE', 'phone' => '0800000000']]])
            ->assertOk()
            ->assertJsonMissingPath('items.WS-270107-ABCDE');
    }

    public function test_lookup_page_renders(): void
    {
        $this->get('/my-bookings')->assertOk()->assertSee('data-my-bookings', false);
        $this->get('/my-bookings?lang=en')->assertOk()->assertSee('My bookings');
    }
}
