<?php

namespace Tests\Feature;

use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Widgets\BookingStats;
use App\Filament\Widgets\BookingsToHandle;
use App\Filament\Widgets\BookingTrendChart;
use App\Filament\Widgets\RevenueStats;
use App\Filament\Widgets\UpcomingSchedule;
use App\Models\Area;
use App\Models\Booking;
use App\Models\PageVisit;
use App\Models\TimeSlot;
use App\Models\User;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StarterDataSeeder::class);

        $this->owner = User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]);
        $this->staff = User::factory()->create(['username' => 'staff', 'role' => User::ROLE_STAFF, 'is_active' => true]);
    }

    private function booking(array $overrides = []): Booking
    {
        static $n = 0;
        $n++;

        return Booking::create(array_merge([
            'code' => 'WS-TEST-'.$n,
            'area_id' => Area::where('code', 'w1')->value('id'),
            'time_slot_id' => TimeSlot::where('code', 'morning')->value('id'),
            'date' => today()->addDays(2),
            'guests' => 1,
            'customer_name' => 'สมใจ ใจดี',
            'phone' => '0812345678',
            'amount' => 200,
            'status' => 'pending',
        ], $overrides));
    }

    // ---------------------------------------------------------- dashboard

    public function test_owner_dashboard_shows_work_and_revenue(): void
    {
        $this->booking();
        PageVisit::create(['visitor_hash' => str_repeat('a', 64), 'visited_on' => today()]);

        $this->booking(['status' => 'confirmed', 'payment_status' => 'verified', 'date' => today(), 'amount' => 350]);

        $this->actingAs($this->owner);
        $this->get('/admin')->assertOk();

        Livewire::test(BookingStats::class)
            ->assertSee('รอยืนยัน')
            ->assertSee('สลิปรอตรวจ')
            ->assertSee('ผู้เข้าชมวันนี้');
        Livewire::test(RevenueStats::class)
            ->assertSee('ได้รับแล้วเดือนนี้')
            ->assertSee('350 ฿');
        Livewire::test(BookingTrendChart::class)->assertOk();
        Livewire::test(UpcomingSchedule::class)->assertOk();

        $this->assertTrue(RevenueStats::canView());
    }

    public function test_staff_dashboard_hides_revenue(): void
    {
        $this->actingAs($this->staff);
        $this->get('/admin')->assertOk();

        $this->assertFalse(RevenueStats::canView());
        Livewire::test(BookingStats::class)->assertSee('รอยืนยัน');
    }

    public function test_dashboard_table_lists_pending_and_unchecked_slips_only(): void
    {
        $pending = $this->booking();
        $slip = $this->booking(['status' => 'confirmed', 'slip_path' => 'slips/bookings/x.jpg']);
        $done = $this->booking(['status' => 'confirmed', 'payment_status' => 'verified']);

        $this->actingAs($this->staff);
        Livewire::test(BookingsToHandle::class)
            ->assertCanSeeTableRecords([$pending, $slip])
            ->assertCanNotSeeTableRecords([$done]);
    }

    // ---------------------------------------------------------- list & view

    public function test_bookings_list_and_detail_pages_open(): void
    {
        $booking = $this->booking();

        $this->actingAs($this->staff);
        $this->get('/admin/bookings')->assertOk()->assertSee($booking->code);
        $this->get("/admin/bookings/{$booking->id}")->assertOk()->assertSee('สมใจ ใจดี');
    }

    public function test_tabs_split_bookings(): void
    {
        $upcoming = $this->booking();
        $past = $this->booking(['date' => today()->subDays(3), 'status' => 'completed']);
        $cancelled = $this->booking(['status' => 'cancelled']);

        $this->actingAs($this->owner);
        Livewire::test(ListBookings::class)
            ->assertCanSeeTableRecords([$upcoming])
            ->assertCanNotSeeTableRecords([$past, $cancelled])
            ->set('activeTab', 'past')
            ->assertCanSeeTableRecords([$past])
            ->set('activeTab', 'cancelled')
            ->assertCanSeeTableRecords([$cancelled]);
    }

    // ---------------------------------------------------------- actions

    public function test_staff_can_confirm_and_verify_payment(): void
    {
        $booking = $this->booking(['slip_path' => 'slips/bookings/x.jpg']);

        $this->actingAs($this->staff);
        Livewire::test(ListBookings::class)
            ->callTableAction('confirm', $booking)
            ->callTableAction('verifyPayment', $booking);

        $booking->refresh();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame($this->staff->id, $booking->confirmed_by);
        $this->assertNotNull($booking->confirmed_at);
        $this->assertSame('verified', $booking->payment_status);
        $this->assertSame($this->staff->id, $booking->payment_checked_by);
    }

    public function test_staff_cannot_cancel_or_complete(): void
    {
        $booking = $this->booking(['status' => 'confirmed']);

        $this->actingAs($this->staff);
        Livewire::test(ListBookings::class)
            ->assertTableActionHidden('cancel', $booking)
            ->assertTableActionHidden('complete', $booking);
    }

    public function test_owner_can_complete_with_actual_guests_and_cancel(): void
    {
        $confirmed = $this->booking(['status' => 'confirmed', 'guests' => 2]);
        $pending = $this->booking();

        $this->actingAs($this->owner);
        Livewire::test(ViewBooking::class, ['record' => $confirmed->getRouteKey()])
            ->callAction('complete', ['actual_guests' => 1]);

        Livewire::test(ListBookings::class)
            ->callTableAction('cancel', $pending);

        $this->assertSame('completed', $confirmed->fresh()->status);
        $this->assertSame(1, $confirmed->fresh()->actual_guests);
        $this->assertSame('cancelled', $pending->fresh()->status);
        $this->assertNotNull($pending->fresh()->cancelled_at);
    }

    public function test_confirm_is_hidden_once_confirmed(): void
    {
        $booking = $this->booking(['status' => 'confirmed']);

        $this->actingAs($this->owner);
        Livewire::test(ListBookings::class)->assertTableActionHidden('confirm', $booking);
    }

    public function test_bulk_confirm_skips_non_pending(): void
    {
        $a = $this->booking();
        $b = $this->booking();
        $cancelled = $this->booking(['status' => 'cancelled']);

        $this->actingAs($this->staff);
        Livewire::test(ListBookings::class)
            ->set('activeTab', 'all')
            ->callTableBulkAction('bulkConfirm', [$a, $b, $cancelled]);

        $this->assertSame('confirmed', $a->fresh()->status);
        $this->assertSame('confirmed', $b->fresh()->status);
        $this->assertSame('cancelled', $cancelled->fresh()->status);
    }

    // ---------------------------------------------------------- slips & visits

    public function test_slip_is_only_served_to_signed_in_staff(): void
    {
        Storage::fake('local');
        $path = UploadedFile::fake()->image('slip.jpg')->store('slips/bookings', 'local');
        $booking = $this->booking(['slip_path' => $path]);

        $this->get(route('admin.slips.booking', $booking))->assertForbidden();
        $this->actingAs($this->staff)->get(route('admin.slips.booking', $booking))->assertOk();

        $inactive = User::factory()->create(['username' => 'old', 'is_active' => false]);
        $this->actingAs($inactive)->get(route('admin.slips.booking', $booking))->assertForbidden();
    }

    public function test_public_pages_count_unique_daily_visitors_but_not_bots_or_admin(): void
    {
        $this->get('/')->assertOk();
        $this->get('/gallery')->assertOk();
        $this->assertSame(1, PageVisit::count());

        $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/');
        $this->assertSame(1, PageVisit::count());

        $this->actingAs($this->owner)->withHeader('User-Agent', 'Mozilla/5.0 owner')->get('/admin');
        $this->assertSame(1, PageVisit::count());
    }
}
