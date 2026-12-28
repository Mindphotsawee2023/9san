<?php

namespace Tests\Feature;

use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Widgets\BookingStats;
use App\Models\AppOrder;
use App\Models\Area;
use App\Models\Booking;
use App\Models\CourseRegistration;
use App\Models\TimeSlot;
use App\Models\User;
use App\Support\AdminAlerts;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class LiveUpdatesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StarterDataSeeder::class);
        $this->owner = User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]);
    }

    private function staff(array $abilities): User
    {
        static $n = 0;

        return User::factory()->create(['username' => 'staff'.(++$n), 'role' => User::ROLE_STAFF, 'is_active' => true, 'abilities' => $abilities]);
    }

    private function booking(array $override = []): Booking
    {
        static $n = 0;

        return Booking::create(array_merge([
            'code' => 'WS-LIVE-'.(++$n),
            'area_id' => Area::where('code', 'w1')->value('id'),
            'time_slot_id' => TimeSlot::where('code', 'morning')->value('id'),
            'date' => today()->addDays(2),
            'guests' => 1,
            'customer_name' => 'สมใจ ใจดี',
            'phone' => '0812345678',
            'amount' => 200,
            'status' => 'pending',
        ], $override));
    }

    private function order(): AppOrder
    {
        return AppOrder::create([
            'code' => 'APP-LIVE-'.uniqid(), 'app_title' => 'แอป', 'amount' => 990, 'customer_name' => 'ข',
            'phone' => '0812345678', 'email' => 'b@example.com', 'status' => 'pending',
        ]);
    }

    // ------------------------------------------------------------ the poll endpoint

    public function test_only_signed_in_admins_can_poll(): void
    {
        $this->getJson('/admin/live')->assertUnauthorized();
        $this->actingAs($this->owner)->getJson('/admin/live')->assertOk()->assertJsonStructure(['sig', 'now', 'toasts']);
    }

    public function test_the_signature_changes_when_something_changes(): void
    {
        $this->actingAs($this->owner);
        $first = $this->getJson('/admin/live')->json('sig');
        $this->assertSame($first, $this->getJson('/admin/live')->json('sig'));

        $booking = $this->booking();
        $second = $this->getJson('/admin/live')->json('sig');
        $this->assertNotSame($first, $second);

        $this->travel(2)->seconds();
        $booking->update(['status' => 'confirmed']);
        $this->assertNotSame($second, $this->getJson('/admin/live')->json('sig'));
    }

    public function test_staff_are_not_told_about_what_they_cannot_open(): void
    {
        $this->actingAs($this->staff(User::STAFF_ABILITIES));
        $before = $this->getJson('/admin/live')->json('sig');

        $this->order(); // app orders are owner-only

        $this->assertSame($before, $this->getJson('/admin/live')->json('sig'));
    }

    public function test_new_notifications_come_back_as_pop_ups_once_a_poll_has_run(): void
    {
        $this->actingAs($this->owner);
        $since = $this->getJson('/admin/live')->json('now');

        AdminAlerts::newBooking($this->booking(['code' => 'WS-POP-1']));

        $toasts = $this->getJson('/admin/live?since='.urlencode($since))->json('toasts');
        $this->assertCount(1, $toasts);
        $this->assertSame('การจองใหม่ WS-POP-1', $toasts[0]['title']);
        $this->assertStringContainsString('/admin/bookings/', $toasts[0]['url']);

        // The first poll of a page (no "since") shows nothing old.
        $this->assertSame([], $this->getJson('/admin/live')->json('toasts'));
    }

    public function test_every_admin_page_loads_the_live_script_and_the_bell(): void
    {
        $this->actingAs($this->owner)->get('/admin')
            ->assertOk()
            ->assertSee('admin\/live', false)
            ->assertSee('refresh-sidebar', false);
    }

    // ------------------------------------------------------------ pages refresh

    public function test_a_record_page_shows_the_new_status_after_a_refresh(): void
    {
        $booking = $this->booking();
        $this->actingAs($this->owner);

        $page = Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()]);
        Booking::whereKey($booking->id)->update(['status' => 'confirmed']);

        $page->dispatch('admin-live-refresh');
        $this->assertSame('confirmed', $page->get('record')->status);
    }

    public function test_tables_and_dashboard_numbers_refresh(): void
    {
        $this->actingAs($this->owner);
        $list = Livewire::test(ListBookings::class, ['activeTab' => 'all']);
        $stats = Livewire::test(BookingStats::class);

        $booking = $this->booking(['customer_name' => 'คนใหม่ล่าสุด']);

        $list->dispatch('admin-live-refresh')->assertCanSeeTableRecords([$booking]);
        $stats->dispatch('admin-live-refresh')->assertOk();
    }

    // ------------------------------------------------------------ who is told

    public function test_bookings_go_to_people_who_handle_bookings_or_slips(): void
    {
        $confirmer = $this->staff(['bookings.confirm']);
        $reader = $this->staff(['requests.read']);
        $this->staff(['bookings.confirm'])->update(['is_active' => false]);

        AdminAlerts::newBooking($this->booking(['code' => 'WS-WHO-1']));

        $this->assertSame(1, $this->owner->notifications()->count());
        $this->assertSame(1, $confirmer->notifications()->count());
        $this->assertSame(0, $reader->notifications()->count());
        $this->assertSame(2, DatabaseNotification::count());

        $data = $confirmer->notifications()->first()->data;
        $this->assertSame('การจองใหม่ WS-WHO-1', $data['title']);
        $this->assertStringContainsString('สมใจ ใจดี', $data['body']);
        $this->assertStringContainsString('ยังไม่ได้แนบสลิป', $data['body']);
    }

    public function test_course_sign_ups_go_to_readers_and_app_orders_to_owners(): void
    {
        $reader = $this->staff(['requests.read']);
        $confirmer = $this->staff(['bookings.confirm']);

        $reg = CourseRegistration::create(['code' => 'CB-WHO-1', 'name' => 'ก', 'phone' => '0812345678', 'payment_status' => 'not_required', 'status' => 'waitlist']);
        AdminAlerts::newRegistration($reg);
        AdminAlerts::newAppOrder($this->order());

        $this->assertSame(['แจ้งความสนใจคอร์ส CB-WHO-1'], $reader->notifications()->get()->pluck('data.title')->all());
        $this->assertSame(0, $confirmer->notifications()->count());
        $this->assertSame(2, $this->owner->notifications()->count());
    }

    public function test_notifications_are_saved_at_once_even_with_a_queue_and_no_worker(): void
    {
        config(['queue.default' => 'database']);

        AdminAlerts::newBooking($this->booking(['code' => 'WS-NOW-1']));

        $this->assertSame(1, $this->owner->notifications()->count());
        $this->assertSame(0, DB::table('jobs')->count());
    }

    public function test_a_missing_notifications_table_never_breaks_a_request(): void
    {
        Schema::drop('notifications');

        AdminAlerts::newBooking($this->booking());

        $this->assertSame(1, Booking::count());
    }

    // ------------------------------------------------------------ customers

    public function test_my_bookings_page_says_it_updates_every_15_seconds(): void
    {
        $this->get('/my-bookings')->assertOk()
            ->assertSee('สถานะอัปเดตเองทุก 15 วินาทีขณะเปิดหน้านี้')
            ->assertSee('data-lookup-announce', false)
            ->assertSee('data-text-updated', false);
        $this->get('/my-bookings?lang=en')->assertSee('Statuses update every 15 seconds');
    }
}
