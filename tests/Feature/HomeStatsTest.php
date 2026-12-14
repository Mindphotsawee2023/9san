<?php

namespace Tests\Feature;

use App\Filament\Pages\HomeContent;
use App\Models\CourseRegistration;
use App\Models\PageVisit;
use App\Models\Setting;
use App\Models\User;
use App\Support\SiteStats;
use Database\Seeders\DemoCourseSeeder;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class HomeStatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([StarterDataSeeder::class, DemoCourseSeeder::class]);
    }

    private function visits(int $count, ?string $day = null): void
    {
        $day ??= today()->toDateString();
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $rows[] = ['visitor_hash' => hash('sha256', $day.'-'.$i), 'visited_on' => $day, 'created_at' => now()];
        }
        PageVisit::insert($rows);
    }

    public function test_counts_space_bookings_and_course_learners_separately_without_cancelled_or_waitlist(): void
    {
        $this->visits(3, today()->subDay()->toDateString());
        $this->visits(2);
        $before = SiteStats::count();

        $registration = fn (string $status, int $n) => CourseRegistration::create([
            'code' => 'CB-STAT-'.$n,
            'course_id' => DB::table('courses')->value('id'),
            'name' => 'ผู้เรียน '.$n,
            'phone' => '0800000000',
            'status' => $status,
            'amount' => 0,
            'payment_status' => 'not_required',
        ]);
        $registration('confirmed', 1);
        $registration('cancelled', 2);
        $registration('waitlist', 3);

        $after = SiteStats::count();
        $this->assertSame(5, $before['visitors']);
        $this->assertSame(2, $after['today']);
        $this->assertSame($before['bookings'], $after['bookings']);
        $this->assertSame($before['learners'] + 1, $after['learners']);
    }

    public function test_numbers_stay_hidden_until_enough_visitors_and_when_switched_off(): void
    {
        $this->visits(5);
        Setting::put('pages', 'home_stats', ['enabled' => true, 'min_visitors' => 10]);

        $this->get('/')->assertOk()->assertDontSee('hero-stats', false);

        Cache::forget(SiteStats::CACHE_KEY);
        $this->visits(10, today()->subDay()->toDateString());
        // The first page view above counted as today's visitor too.
        $total = PageVisit::count();
        $this->get('/')
            ->assertSee('hero-stats', false)
            ->assertSee('data-count-to="'.$total.'"', false)
            ->assertSee('ผู้เข้าชมเว็บไซต์')
            ->assertSee('วันนี้มีผู้เข้าชม '.($total - 10).' คน');

        Setting::put('pages', 'home_stats', ['enabled' => false, 'min_visitors' => 0]);
        $this->get('/')->assertDontSee('hero-stats', false);
    }

    public function test_numbers_show_straight_away_by_default(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('hero-stats', false)
            ->assertSee('ผู้จองพื้นที่')
            ->assertSee('ผู้เรียนคอร์ส');
    }

    public function test_labels_follow_the_site_language(): void
    {
        Setting::put('pages', 'home_stats', ['enabled' => true, 'min_visitors' => 0]);

        app()->setLocale('en');
        $this->assertSame('website visitors', __('ผู้เข้าชมเว็บไซต์'));
        $this->assertSame('course learners', __('ผู้เรียนคอร์ส'));
        app()->setLocale('zh');
        $this->assertSame('今日访客 3 人', __('วันนี้มีผู้เข้าชม :count คน', ['count' => 3]));
    }

    public function test_counts_are_cached_for_ten_minutes(): void
    {
        Setting::put('pages', 'home_stats', ['enabled' => true, 'min_visitors' => 0]);
        $first = SiteStats::forHome();

        $this->visits(4);
        $this->assertSame($first, SiteStats::forHome());

        $this->travel(11)->minutes();
        $this->assertSame($first['visitors'] + 4, SiteStats::forHome()['visitors']);
    }

    public function test_owner_switches_the_numbers_on_the_home_content_page(): void
    {
        $owner = User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]);
        $this->actingAs($owner);

        Livewire::test(HomeContent::class)
            ->assertFormSet(['stats_enabled' => true, 'stats_min_visitors' => 0])
            ->fillForm(['stats_enabled' => false, 'stats_min_visitors' => 50])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['enabled' => false, 'min_visitors' => 50], SiteStats::settings());

        Livewire::test(HomeContent::class)
            ->fillForm(['stats_min_visitors' => -1])
            ->call('save')
            ->assertHasFormErrors(['stats_min_visitors']);
    }
}
