<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Booking;
use App\Models\ClosedDate;
use App\Models\TimeSlot;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReserveTest extends TestCase
{
    use RefreshDatabase;

    // Thursday 7 Jan 2027 is an open day (V455 opens Sun, Thu, Fri, Sat).
    private const OPEN_DAY = '2027-01-07';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StarterDataSeeder::class);
        $this->travelTo(Carbon::parse('2027-01-06 08:00', 'Asia/Bangkok'));
    }

    private function area(string $code): Area
    {
        return Area::where('code', $code)->firstOrFail();
    }

    private function slot(string $code): TimeSlot
    {
        return TimeSlot::where('code', $code)->firstOrFail();
    }

    private function policyHash(): string
    {
        $html = $this->get('/reserve')->getContent();
        preg_match('/name="policy_hash" value="([a-f0-9]+)"/', $html, $m);

        return $m[1];
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'area_id' => $this->area('w1')->id,
            'date' => self::OPEN_DAY,
            'time_slot_id' => $this->slot('h10')->id,
            'guests' => 1,
            'has_pets' => 'no',
            'customer_name' => 'คุณสมใจ ใจดี',
            'phone' => '081-234-5678',
            'consent' => '1',
            'cancellation_accepted' => '1',
            'policy_hash' => $this->policyHash(),
        ], $overrides);
    }

    public function test_page_shows_areas_and_slots(): void
    {
        $this->get('/reserve')
            ->assertOk()
            ->assertSee('Water Moments')
            ->assertSee('09:00–12:00')
            ->assertSee('ส่งคำขอจอง');
    }

    public function test_page_is_translated(): void
    {
        $this->get('/reserve?lang=en')->assertOk()->assertSee('Send booking request');
        $this->get('/reserve?lang=zh')->assertOk()->assertSee('提交预约申请');
    }

    public function test_closed_weekday_is_reported(): void
    {
        // Monday 11 Jan 2027 is not an open day.
        $this->getJson('/reserve/availability?date=2027-01-11')
            ->assertOk()
            ->assertJsonPath('reason', 'วันนี้ปิดให้บริการ');
    }

    public function test_date_beyond_the_window_is_refused(): void
    {
        $this->getJson('/reserve/availability?date=2027-06-03')
            ->assertOk()
            ->assertJsonPath('reason', fn ($reason) => str_contains($reason, '90'));
    }

    public function test_booking_is_created_with_price_and_pending_status(): void
    {
        $response = $this->post('/reserve', $this->payload([
            'time_slot_id' => $this->slot('morning')->id,
            'guests' => 1,
            'has_pets' => 'yes',
            'pet_count' => 2,
            'pet_type' => 'dog',
        ]));

        $response->assertRedirect('/reserve/done');
        $booking = Booking::sole();
        $this->assertSame('pending', $booking->status);
        $this->assertSame('200.00', $booking->amount);
        $this->assertSame(2, $booking->pet_count);
        $this->assertMatchesRegularExpression('/^WS-270107-[A-Z2-9]{5}$/', $booking->code);
        $this->assertNotNull($booking->cancellation_policy_snapshot);

        $this->get('/reserve/done')->assertOk()->assertSee($booking->code);
    }

    public function test_price_multiplies_by_guests(): void
    {
        $this->area('w1')->update(['capacity' => 3]);

        $this->post('/reserve', $this->payload(['guests' => 3]))->assertRedirect('/reserve/done');

        $this->assertSame('240.00', Booking::sole()->amount);
    }

    public function test_overlapping_slot_in_same_area_is_refused(): void
    {
        $this->post('/reserve', $this->payload(['time_slot_id' => $this->slot('morning')->id]))->assertRedirect('/reserve/done');

        $this->post('/reserve', $this->payload(['time_slot_id' => $this->slot('h10')->id]))
            ->assertSessionHasErrors('time_slot_id');

        // Another area at the same time is still free, and so is the afternoon.
        $this->post('/reserve', $this->payload(['area_id' => $this->area('w2')->id]))->assertRedirect('/reserve/done');
        $this->post('/reserve', $this->payload(['time_slot_id' => $this->slot('h13')->id]))->assertRedirect('/reserve/done');

        $this->assertSame(3, Booking::count());
    }

    public function test_cancelled_booking_frees_the_slot(): void
    {
        $this->post('/reserve', $this->payload());
        Booking::sole()->update(['status' => 'cancelled']);

        $this->post('/reserve', $this->payload())->assertRedirect('/reserve/done');
    }

    public function test_slot_that_already_started_today_is_closed(): void
    {
        $this->travelTo(Carbon::parse(self::OPEN_DAY.' 10:30', 'Asia/Bangkok'));

        $json = $this->getJson('/reserve/availability?date='.self::OPEN_DAY)->json();
        $slots = $json['areas'][$this->area('w1')->id]['slots'];

        $this->assertFalse($slots[$this->slot('h10')->id]);
        $this->assertTrue($slots[$this->slot('h11')->id]);
    }

    public function test_owner_closures_block_booking(): void
    {
        ClosedDate::create(['date' => self::OPEN_DAY, 'time_slot_id' => $this->slot('h10')->id, 'area_id' => $this->area('w1')->id]);

        $this->post('/reserve', $this->payload())->assertSessionHasErrors('time_slot_id');
        $this->post('/reserve', $this->payload(['area_id' => $this->area('w2')->id]))->assertRedirect('/reserve/done');

        ClosedDate::create(['date' => self::OPEN_DAY]);
        $this->post('/reserve', $this->payload(['area_id' => $this->area('w3')->id]))->assertSessionHasErrors('time_slot_id');
    }

    public function test_switched_off_slot_cannot_be_booked(): void
    {
        $this->slot('h10')->update(['is_active' => false]);

        $this->post('/reserve', $this->payload())->assertSessionHasErrors('time_slot_id');
    }

    public function test_guests_over_capacity_are_refused(): void
    {
        $this->post('/reserve', $this->payload(['guests' => 2]))->assertSessionHasErrors('guests');
        $this->assertSame(0, Booking::count());
    }

    /** @return array<int, int> seats left per slot id in the area */
    private function seatsLeft(string $area): array
    {
        return $this->getJson('/reserve/availability?date='.self::OPEN_DAY)->json('areas.'.$this->area($area)->id.'.seats');
    }

    public function test_a_shared_area_takes_bookings_until_its_seats_are_full(): void
    {
        $this->area('w1')->update(['capacity' => 5]);

        $this->post('/reserve', $this->payload(['guests' => 2]))->assertRedirect('/reserve/done');
        $this->assertSame(3, $this->seatsLeft('w1')[$this->slot('h10')->id]);

        // More than the seats left is refused with the number left; exactly the rest fits.
        $this->post('/reserve', $this->payload(['guests' => 4]))
            ->assertSessionHasErrors(['guests' => 'รอบนี้เหลือที่ว่าง 3 ที่ กรุณาลดจำนวนคนหรือเลือกช่วงเวลาอื่น']);
        $this->post('/reserve', $this->payload(['guests' => 3]))->assertRedirect('/reserve/done');

        $json = $this->getJson('/reserve/availability?date='.self::OPEN_DAY)->json('areas.'.$this->area('w1')->id);
        $this->assertSame(0, $json['seats'][$this->slot('h10')->id]);
        $this->assertFalse($json['slots'][$this->slot('h10')->id]);
        $this->post('/reserve', $this->payload())->assertSessionHasErrors('time_slot_id');
        $this->assertSame(2, Booking::count());

        // A cancelled booking gives its seats back.
        Booking::where('guests', 2)->sole()->cancel();
        $this->assertSame(2, $this->seatsLeft('w1')[$this->slot('h10')->id]);
    }

    public function test_overlapping_slots_count_the_most_people_there_at_once(): void
    {
        $this->area('w1')->update(['capacity' => 5]);
        $this->post('/reserve', $this->payload(['time_slot_id' => $this->slot('h09')->id, 'guests' => 3]))->assertRedirect('/reserve/done');
        $this->post('/reserve', $this->payload(['time_slot_id' => $this->slot('h10')->id, 'guests' => 3]))->assertRedirect('/reserve/done');

        $seats = $this->seatsLeft('w1');
        // 09–10 and 10–11 never meet, so the morning has 3 people at most: 2 seats left.
        $this->assertSame(2, $seats[$this->slot('morning')->id]);
        $this->assertSame(2, $seats[$this->slot('full')->id]);
        $this->assertSame(2, $seats[$this->slot('h09')->id]);
        $this->assertSame(5, $seats[$this->slot('h11')->id]);
        $this->assertSame(5, $seats[$this->slot('afternoon')->id]);

        $this->post('/reserve', $this->payload(['time_slot_id' => $this->slot('morning')->id, 'guests' => 3]))->assertSessionHasErrors('guests');
        $this->post('/reserve', $this->payload(['time_slot_id' => $this->slot('morning')->id, 'guests' => 2]))->assertRedirect('/reserve/done');
        $this->assertSame(0, $this->seatsLeft('w1')[$this->slot('h10')->id]);
    }

    public function test_an_exclusive_area_is_taken_whole_by_one_booking(): void
    {
        $this->area('w1')->update(['capacity' => 5, 'exclusive' => true]);

        $this->post('/reserve', $this->payload(['guests' => 1]))->assertRedirect('/reserve/done');

        $seats = $this->seatsLeft('w1');
        $this->assertSame(0, $seats[$this->slot('h10')->id]);
        $this->assertSame(0, $seats[$this->slot('morning')->id]);
        $this->assertSame(5, $seats[$this->slot('h11')->id]);
        $this->post('/reserve', $this->payload())->assertSessionHasErrors('time_slot_id');

        $this->get('/reserve')->assertSee('เหมาทั้งพื้นที่ · สูงสุด 5 คน')->assertSee('data-shared="0"', false);
    }

    public function test_the_page_marks_shared_areas_for_the_seat_count(): void
    {
        $this->area('w1')->update(['capacity' => 5]);

        $this->get('/reserve')
            ->assertSee('data-capacity="5" data-shared="1"', false)
            ->assertSee('data-capacity="1" data-shared="0"', false)
            ->assertSee('data-text-seats="เหลือ :count ที่"', false)
            ->assertSee('data-slot-seats hidden', false);
        $this->get('/reserve?lang=en')->assertSee('data-text-seats=":count seats left"', false);
    }

    public function test_changed_policy_must_be_accepted_again(): void
    {
        $this->post('/reserve', $this->payload(['policy_hash' => str_repeat('0', 64)]))
            ->assertSessionHasErrors('cancellation_accepted');
    }

    public function test_required_fields_are_validated(): void
    {
        $this->post('/reserve', $this->payload(['phone' => '12', 'customer_name' => 'a', 'consent' => null]))
            ->assertSessionHasErrors(['phone', 'customer_name', 'consent']);
    }

    public function test_slip_is_stored_privately(): void
    {
        Storage::fake('local');

        $this->post('/reserve', $this->payload(['slip' => UploadedFile::fake()->image('slip.jpg')]))->assertRedirect('/reserve/done');

        $path = Booking::sole()->slip_path;
        $this->assertStringStartsWith('slips/bookings/', $path);
        Storage::disk('local')->assertExists($path);
    }
}
