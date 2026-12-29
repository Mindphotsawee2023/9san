<?php

namespace Tests\Feature;

use App\Filament\Pages\ContactSettings;
use App\Filament\Resources\ServiceCategories\Pages\EditServiceCategory;
use App\Models\AppOrder;
use App\Models\ServiceCategory;
use App\Models\Setting;
use App\Models\ShowcaseApp;
use App\Models\User;
use App\Support\ServiceContact;
use App\Support\VisitCounter;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Service page: demo button and count, likes, buyers, scope heading per category, long scope list, work titles. */
class ServicePageStatsTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StarterDataSeeder::class);
        $this->withHeader('User-Agent', self::BROWSER);
    }

    private function app(array $attributes = []): ShowcaseApp
    {
        return ShowcaseApp::create($attributes + ['title' => ['th' => 'ห้องสมุดดิจิทัล', 'en' => 'Digital Library'], 'is_published' => true]);
    }

    private function order(ShowcaseApp $app, string $status): AppOrder
    {
        static $n = 0;
        $n++;

        return AppOrder::forceCreate([
            'showcase_app_id' => $app->id,
            'code' => 'AP-ZZ-'.$n,
            'app_title' => 'ห้องสมุดดิจิทัล',
            'customer_name' => 'ลูกค้า '.$n,
            'phone' => '0800000000',
            'email' => "c$n@example.com",
            'amount' => $app->price,
            'status' => $status,
        ]);
    }

    public function test_demo_button_sits_under_the_order_box_and_counts_once_per_visitor(): void
    {
        $app = $this->app(['link_url' => 'https://kc9san.com/demo/digital-library/']);

        $page = $this->get(route('apps.show', $app))->assertOk();
        $page->assertSee('ทดลองระบบ Demo')->assertDontSee('ทดลองใช้ / ดาวน์โหลด')
            ->assertSee(route('apps.demo', $app), false)
            // The real link is not on the page: the button goes through our counter.
            ->assertDontSee('href="https://kc9san.com/demo/digital-library/"', false)
            ->assertSeeInOrder(['app-buy', 'ทดลองระบบ Demo', 'ข้อมูลและสถิติ', 'ผู้เข้าเล่นระบบ Demo'], false);

        $this->get(route('apps.demo', $app))->assertRedirect('https://kc9san.com/demo/digital-library/');
        $this->get(route('apps.demo', $app))->assertRedirect('https://kc9san.com/demo/digital-library/');
        $this->assertSame(1, $app->fresh()->demo_count);

        // Crawlers and signed-in staff are not counted.
        $this->withHeader('User-Agent', 'facebookexternalhit/1.1')->flushSession();
        $this->get(route('apps.demo', $app))->assertRedirect();
        $this->assertSame(1, $app->fresh()->demo_count);
    }

    public function test_no_demo_button_or_route_without_a_safe_link_or_when_hidden(): void
    {
        $none = $this->app();
        $this->get(route('apps.show', $none))->assertOk()->assertDontSee('ทดลองระบบ Demo')->assertDontSee('ผู้เข้าเล่นระบบ Demo');
        $this->get(route('apps.demo', $none))->assertNotFound();

        $unsafe = $this->app(['title' => ['th' => 'ลิงก์แปลก'], 'link_url' => 'javascript:alert(1)']);
        $this->get(route('apps.demo', $unsafe))->assertNotFound();

        $hidden = $this->app(['title' => ['th' => 'ซ่อน'], 'link_url' => 'https://example.com', 'is_published' => false]);
        $this->get(route('apps.demo', $hidden))->assertNotFound();
        $this->post(route('apps.like', $hidden))->assertNotFound();
    }

    public function test_like_toggles_once_per_visitor_and_shows_on_the_page_and_card(): void
    {
        $app = $this->app();

        $first = $this->postJson(route('apps.like', $app))->assertOk()->assertJson(['liked' => true, 'count' => 1]);
        $id = $first->getCookie(VisitCounter::VISITOR_COOKIE)?->getValue();
        $this->assertNotEmpty($id, 'a visitor id cookie is set');

        $this->withCookie(VisitCounter::VISITOR_COOKIE, $id)->get(route('apps.show', $app))->assertOk()
            ->assertSee('1 คนถูกใจบริการนี้')->assertSee('class="like-btn is-liked" aria-pressed="true"', false);
        $this->withCredentials()->withCookie(VisitCounter::VISITOR_COOKIE, $id)
            ->postJson(route('apps.like', $app))->assertOk()->assertJson(['liked' => false, 'count' => 0]);
        $this->assertSame(0, $app->fresh()->like_count);

        // Someone else's like; the plain form (no JavaScript) goes back to the like box.
        $this->withCredentials()->withCookie(VisitCounter::VISITOR_COOKIE, str_repeat('b', 32))
            ->post(route('apps.like', $app))->assertRedirect(route('apps.show', $app).'#app-like');
        $this->assertSame(1, $app->fresh()->like_count);
        $this->assertDatabaseCount('showcase_app_likes', 1);
    }

    public function test_cards_show_views_buyers_and_likes_and_free_items_have_no_buyers(): void
    {
        $paid = $this->app(['price' => 19900, 'view_count' => 12, 'like_count' => 3]);
        $this->order($paid, 'paid');
        $this->order($paid, 'paid');
        $this->order($paid, 'pending');
        $this->order($paid, 'cancelled');
        $this->app(['title' => ['th' => 'แอปฟรี'], 'view_count' => 5]);

        $page = $this->get('/apps')->assertOk();
        $page->assertSeeInOrder(['ห้องสมุดดิจิทัล', '<b>12</b> ผู้เข้าดู', '<b>2</b> ผู้ซื้อ', '<b>3</b> ถูกใจ', '19,900 บาท'], false);
        $page->assertSeeInOrder(['แอปฟรี', '<b>5</b> ผู้เข้าดู', '<b>0</b> ถูกใจ', 'ฟรี'], false);
        $this->assertSame(1, substr_count($page->getContent(), 'ผู้ซื้อ'));

        $this->get(route('apps.show', $paid))->assertOk()->assertSeeInOrder(['ผู้ซื้อ', '2', 'คน'], false);
    }

    public function test_scope_heading_follows_the_first_category_that_has_one(): void
    {
        $plain = ServiceCategory::create(['name' => ['th' => 'อื่น ๆ'], 'slug' => 'other', 'sort_order' => 1]);
        $web = ServiceCategory::create(['name' => ['th' => 'Web Application'], 'scope_title' => ['th' => 'ขอบเขตเว็บ', 'en' => 'Web scope'], 'slug' => 'web', 'sort_order' => 2]);
        $app = $this->app(['scope' => ['th' => "หน้าแรก\nหน้าหนังสือ"]]);

        $this->get(route('apps.show', $app))->assertOk()->assertSee('ขอบเขตของงาน');

        $app->categories()->attach([$plain->id, $web->id]);
        $this->get(route('apps.show', $app))->assertOk()->assertSee('ขอบเขตเว็บ')->assertDontSee('ขอบเขตของงาน');
        $this->get(route('apps.show', ['showcaseApp' => $app, 'lang' => 'en']))->assertOk()->assertSee('Web scope');

        // The owner sets it on the category form.
        $owner = User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]);
        $this->actingAs($owner);
        Livewire::test(EditServiceCategory::class, ['record' => $plain->getRouteKey()])
            ->fillForm(['scope_title' => ['th' => 'ขอบเขตแอป']])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('ขอบเขตแอป', $plain->fresh()->getTranslation('scope_title', 'th'));
    }

    public function test_more_than_ten_scope_lines_scroll_in_a_box(): void
    {
        $short = $this->app(['scope' => ['th' => implode("\n", array_map(fn ($n) => "ข้อ $n", range(1, 10)))]]);
        $this->get(route('apps.show', $short))->assertOk()->assertDontSee('data-step-nav', false);

        $long = $this->app(['title' => ['th' => 'ยาว'], 'scope' => ['th' => implode("\n", array_map(fn ($n) => "ข้อ $n", range(1, 19)))]]);
        $this->get(route('apps.show', $long))->assertOk()
            ->assertSee('app-scope-box is-scroll', false)
            ->assertSee('data-step-show="10"', false)
            ->assertSee('รายการที่ 1–10 จาก 19')
            ->assertSee('ข้อ 19');
    }

    public function test_price_label_says_starting_price_for_paid_items_only(): void
    {
        $paid = $this->app(['price' => 19900]);
        $this->get(route('apps.show', $paid))->assertOk()
            ->assertSee('<small>ราคาเริ่มต้น</small>', false)
            ->assertSee('19,900 บาท');
        $this->get(route('apps.show', ['showcaseApp' => $paid, 'lang' => 'en']))->assertOk()->assertSee('Starting price');

        $free = $this->app(['title' => ['th' => 'แอปฟรี']]);
        $this->get(route('apps.show', ['showcaseApp' => $free, 'lang' => 'th']))->assertOk()
            ->assertSee('<small>ราคา</small>', false)
            ->assertDontSee('ราคาเริ่มต้น');
    }

    public function test_contact_box_uses_the_services_set_or_falls_back_to_the_contact_page(): void
    {
        $app = $this->app();

        // Nothing set anywhere: no box.
        Setting::put('pages', 'contact', ['phone' => '', 'line_id' => '', 'line_url' => '']);
        $this->get(route('apps.show', $app))->assertOk()->assertDontSee('ติดต่อสอบถาม');

        // Only the contact page's set: used as it is.
        Setting::put('pages', 'contact', ['phone' => '02-111-2222', 'line_id' => '@garden', 'line_url' => 'https://line.me/R/ti/p/@garden', 'map_url' => '']);
        $this->get(route('apps.show', $app))->assertOk()
            ->assertSee('ติดต่อสอบถาม')
            ->assertSee('href="tel:021112222"', false)->assertSee('02-111-2222')
            ->assertSee('@garden')->assertSee('data-copy="@garden"', false)
            ->assertSee('keep-btn is-icon', false)->assertSee('class="line-logo"', false)->assertSee('aria-label="คัดลอก LINE ID"', false)
            ->assertSee('href="https://line.me/R/ti/p/@garden"', false)
            // The box sits between the price box and the like box.
            ->assertSeeInOrder(['app-buy', 'app-contact', 'app-like'], false);

        // The services' own set wins, and is never mixed with the garden's.
        Setting::put('pages', ServiceContact::KEY, ['phone' => '081-234-5678', 'line_id' => '', 'line_url' => '']);
        $this->get(route('apps.show', $app))->assertOk()
            ->assertSee('href="tel:0812345678"', false)
            ->assertDontSee('02-111-2222')->assertDontSee('@garden')->assertDontSee('LINE ID');

        // An unsafe link is never shown; a set with only that is treated as nothing to show.
        Setting::put('pages', ServiceContact::KEY, ['phone' => '', 'line_id' => '', 'line_url' => 'javascript:alert(1)']);
        Setting::put('pages', 'contact', []);
        $this->get(route('apps.show', $app))->assertOk()->assertDontSee('javascript:alert', false)->assertDontSee('ติดต่อสอบถาม');

        // Text is escaped.
        Setting::put('pages', ServiceContact::KEY, ['phone' => '', 'line_id' => '<b>x</b>', 'line_url' => '']);
        $this->get(route('apps.show', $app))->assertOk()->assertDontSee('<b>x</b>', false)->assertSee('&lt;b&gt;x&lt;/b&gt;', false);
    }

    public function test_owner_sets_the_services_contact_in_admin(): void
    {
        $owner = User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]);
        Setting::put('pages', 'contact', ['phone' => '02-111-2222', 'line_id' => '@garden', 'line_url' => '', 'map_url' => '', 'route' => []]);
        $this->actingAs($owner);

        Livewire::test(ContactSettings::class)
            ->assertSet('data.phone', '02-111-2222')
            ->assertSet('data.services.phone', null)
            ->fillForm(['services' => ['phone' => '081-234-5678', 'line_id' => ' @piworldwide ', 'line_url' => 'ftp://x.example']])
            ->call('save')
            ->assertHasFormErrors(['services.line_url']);

        Livewire::test(ContactSettings::class)
            ->fillForm(['services' => ['phone' => '081-234-5678', 'line_id' => ' @piworldwide ', 'line_url' => 'https://line.me/R/ti/p/@piworldwide']])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['phone' => '081-234-5678', 'line_id' => '@piworldwide', 'line_url' => 'https://line.me/R/ti/p/@piworldwide'], Setting::get('pages', ServiceContact::KEY));
        // The contact page's own set is untouched.
        $this->assertSame('02-111-2222', Setting::get('pages', 'contact')['phone']);
        $this->assertSame('@garden', Setting::get('pages', 'contact')['line_id']);

        Livewire::test(ContactSettings::class)->assertSet('data.services.line_id', '@piworldwide');

        // Staff below owner cannot open the page.
        $staff = User::factory()->create(['username' => 'staff1', 'role' => User::ROLE_STAFF, 'is_active' => true]);
        $this->actingAs($staff)->get(ContactSettings::getUrl())->assertForbidden();
    }

    public function test_work_title_splits_into_name_and_tagline(): void
    {
        $app = $this->app(['works' => [
            ['title' => 'Wicharn Sirichai-Ekawat Digital Library · We Fish for Food and Future', 'url' => 'https://sirichai.example/', 'cover' => null],
            ['title' => 'ร้านกาแฟบ้านสวน', 'url' => 'https://cafe.example/', 'cover' => null],
        ]]);

        $works = $app->workList();
        $this->assertSame('Wicharn Sirichai-Ekawat Digital Library', $works[0]['name']);
        $this->assertSame('We Fish for Food and Future', $works[0]['sub']);
        $this->assertSame('ร้านกาแฟบ้านสวน', $works[1]['name']);
        $this->assertSame('', $works[1]['sub']);

        $this->get(route('apps.show', $app))->assertOk()
            ->assertSee('<span class="work-name">Wicharn Sirichai-Ekawat Digital Library</span>', false)
            ->assertSee('<span class="work-sub">We Fish for Food and Future</span>', false)
            ->assertSee('<span class="work-name">ร้านกาแฟบ้านสวน</span>', false);
    }
}
