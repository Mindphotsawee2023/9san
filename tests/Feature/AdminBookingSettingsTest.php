<?php

namespace Tests\Feature;

use App\Filament\Pages\BookingSettings;
use App\Filament\Resources\Areas\Pages\CreateArea;
use App\Filament\Resources\Areas\Pages\EditArea;
use App\Filament\Resources\Areas\Pages\ListAreas;
use App\Filament\Resources\ClosedDates\Pages\ManageClosedDates;
use App\Filament\Resources\TimeSlots\Pages\CreateTimeSlot;
use App\Filament\Resources\TimeSlots\Pages\ListTimeSlots;
use App\Models\Area;
use App\Models\Booking;
use App\Models\ClosedDate;
use App\Models\Setting;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\BookingAvailability;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminBookingSettingsTest extends TestCase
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

    public function test_only_the_owner_can_open_booking_settings(): void
    {
        $pages = ['/admin/areas', '/admin/areas/create', '/admin/time-slots', '/admin/closed-dates', '/admin/booking-settings'];

        $this->actingAs($this->staff);
        foreach ($pages as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->actingAs($this->owner);
        foreach ($pages as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/areas/'.Area::first()->id.'/edit')->assertOk();
        $this->get('/admin/time-slots/'.TimeSlot::first()->id.'/edit')->assertOk();
    }

    public function test_owner_creates_an_area_in_three_languages_and_blank_languages_fall_back(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(CreateArea::class)
            ->fillForm([
                'code' => 'w9',
                'capacity' => 2,
                'is_active' => true,
                'name' => ['th' => 'ศาลาริมน้ำ', 'en' => 'Riverside pavilion', 'zh' => ''],
                'description' => ['th' => 'ร่มรื่น', 'en' => '', 'zh' => ''],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $area = Area::where('code', 'w9')->firstOrFail();
        $this->assertSame(['th' => 'ศาลาริมน้ำ', 'en' => 'Riverside pavilion'], $area->getTranslations('name'));
        $this->assertSame(['th' => 'ร่มรื่น'], $area->getTranslations('description'));
        $this->assertSame('ศาลาริมน้ำ', $area->getTranslation('name', 'zh'));
        // A new area shares its seats unless the owner switches on "whole area".
        $this->assertFalse($area->exclusive);

        Livewire::test(CreateArea::class)
            ->assertSee('เหมาทั้งพื้นที่')
            ->fillForm([
                'code' => 'w10',
                'capacity' => 4,
                'exclusive' => true,
                'is_active' => true,
                'name' => ['th' => 'ห้องส่วนตัว', 'en' => '', 'zh' => ''],
            ])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertTrue(Area::where('code', 'w10')->sole()->exclusive);
    }

    public function test_editing_an_area_loads_and_replaces_translations(): void
    {
        $this->actingAs($this->owner);
        $area = Area::where('code', 'w1')->firstOrFail();
        $thai = $area->getTranslation('name', 'th');

        Livewire::test(EditArea::class, ['record' => $area->getRouteKey()])
            ->assertFormSet(['name.th' => $thai])
            ->fillForm(['name' => ['th' => 'ชื่อใหม่', 'en' => '', 'zh' => '']])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['th' => 'ชื่อใหม่'], $area->fresh()->getTranslations('name'));
    }

    public function test_area_switch_and_archive_take_it_off_the_booking_page(): void
    {
        $this->actingAs($this->owner);
        $area = Area::where('code', 'w1')->firstOrFail();

        Livewire::test(ListAreas::class)->call('updateTableColumnState', 'is_active', (string) $area->getKey(), false);
        $this->assertFalse($area->fresh()->is_active);

        $area->update(['is_active' => true]);
        Livewire::test(ListAreas::class)->callTableAction('archive', $area);
        $area->refresh();
        $this->assertNotNull($area->archived_at);
        $this->assertFalse($area->is_active);
        $this->assertFalse(Area::bookable()->whereKey($area->id)->exists());

        Livewire::test(ListAreas::class)
            ->filterTable('archived', true)
            ->callTableAction('restore', $area);
        $this->assertNull($area->fresh()->archived_at);
    }

    public function test_time_slot_needs_end_after_start_and_can_be_switched_off(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(CreateTimeSlot::class)
            ->fillForm([
                'code' => 'evening',
                'label' => ['th' => 'ช่วงเย็น', 'en' => '', 'zh' => ''],
                'start_time' => '17:00',
                'end_time' => '16:00',
                'hours' => 1,
                'price' => 100,
            ])
            ->call('create')
            ->assertHasFormErrors(['end_time']);

        $slot = TimeSlot::where('code', 'morning')->firstOrFail();
        Livewire::test(ListTimeSlots::class)->call('updateTableColumnState', 'is_active', (string) $slot->getKey(), false);
        $this->assertFalse($slot->fresh()->is_active);
        $this->assertFalse($slot->fresh()->isOpenOn(today()->addDays(3)));
    }

    public function test_time_slot_with_bookings_cannot_be_deleted(): void
    {
        $this->actingAs($this->owner);
        [$used, $unused] = TimeSlot::orderBy('sort_order')->take(2)->get();
        $this->makeBooking(['time_slot_id' => $used->id]);

        Livewire::test(ListTimeSlots::class)
            ->assertTableActionHidden('delete', $used)
            ->callTableAction('delete', $unused);

        $this->assertModelExists($used);
        $this->assertModelMissing($unused);
    }

    public function test_closing_a_date_warns_about_bookings_and_reopening_restores_it(): void
    {
        $this->actingAs($this->owner);
        $date = today()->addDays(4);
        $booking = $this->makeBooking(['date' => $date]);

        Livewire::test(ManageClosedDates::class)
            ->callAction('create', ['date' => $date->toDateString(), 'reason' => 'ซ่อมศาลา'])
            ->assertHasNoActionErrors()
            ->assertNotified('ปิดรับจองแล้ว แต่มีการจองค้างอยู่ 1 รายการ');

        $closure = ClosedDate::firstOrFail();
        $this->assertSame($this->owner->id, $closure->created_by);
        $this->assertTrue($closure->affectedBookings()->contains($booking));
        $this->assertFalse(TimeSlot::where('code', 'morning')->first()->isOpenOn($date));

        Livewire::test(ManageClosedDates::class)->callTableAction('delete', $closure);
        $this->assertTrue(TimeSlot::where('code', 'morning')->first()->isOpenOn($date));
    }

    public function test_slot_closure_only_hits_overlapping_bookings_in_that_area(): void
    {
        $date = today()->addDays(5);
        $morning = TimeSlot::where('code', 'morning')->firstOrFail();
        $other = TimeSlot::get()->first(fn (TimeSlot $slot) => ! $slot->overlaps($morning));
        $areas = Area::orderBy('sort_order')->take(2)->get();

        $hit = $this->makeBooking(['date' => $date, 'area_id' => $areas[0]->id]);
        $this->makeBooking(['date' => $date, 'area_id' => $areas[1]->id]);
        if ($other) {
            $this->makeBooking(['date' => $date, 'area_id' => $areas[0]->id, 'time_slot_id' => $other->id]);
        }
        $this->makeBooking(['date' => $date, 'area_id' => $areas[0]->id, 'status' => 'cancelled']);

        $closure = ClosedDate::create(['date' => $date, 'area_id' => $areas[0]->id, 'time_slot_id' => $morning->id]);

        $this->assertSame([$hit->id], $closure->affectedBookings()->pluck('id')->all());
    }

    public function test_close_today_button_closes_every_area_for_the_day(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(ManageClosedDates::class)
            ->callAction('closeToday', ['reason' => 'ฝนตกหนัก'])
            ->assertNotified('ปิดรับจองแล้ว')
            ->assertActionHidden('closeToday');

        $this->assertDatabaseHas('closed_dates', ['area_id' => null, 'time_slot_id' => null, 'reason' => 'ฝนตกหนัก']);
    }

    public function test_booking_settings_are_saved_and_used_by_the_booking_page(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(BookingSettings::class)
            ->assertSet('data.booking_window_days', 90)
            ->set('data.open_days', ['6', '1'])
            ->set('data.booking_window_days', 30)
            ->set('data.cancellation_policy', ['th' => 'นโยบายใหม่', 'en' => '', 'zh' => ''])
            ->set('data.payment_note', ['th' => '', 'en' => '', 'zh' => ''])
            ->call('save')
            ->assertHasNoErrors()
            ->assertNotified('บันทึกแล้ว');

        $this->assertSame([1, 6], Setting::get('booking', 'open_days'));
        $this->assertSame(30, Setting::get('booking', 'booking_window_days'));
        $this->assertSame(['th' => 'นโยบายใหม่'], Setting::get('booking', 'cancellation_policy'));
        $this->assertSame([], Setting::get('booking', 'payment_note'));
        $this->assertSame([1, 6], app(BookingAvailability::class)->openDays());
    }

    public function test_booking_settings_require_a_day_and_a_thai_policy(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(BookingSettings::class)
            ->set('data.open_days', [])
            ->set('data.cancellation_policy', ['th' => '', 'en' => 'x', 'zh' => ''])
            ->call('save')
            ->assertHasErrors(['data.open_days', 'data.cancellation_policy.th']);
    }

    private function makeBooking(array $overrides = []): Booking
    {
        static $n = 0;
        $n++;

        return Booking::create(array_merge([
            'code' => 'WS-SET-'.$n,
            'area_id' => Area::where('code', 'w1')->value('id'),
            'time_slot_id' => TimeSlot::where('code', 'morning')->value('id'),
            'date' => today()->addDays(2),
            'guests' => 1,
            'customer_name' => 'ทดสอบ '.$n,
            'phone' => '0812345678',
            'amount' => 200,
            'status' => 'pending',
        ], $overrides));
    }
}
