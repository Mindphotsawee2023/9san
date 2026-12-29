<?php

namespace Tests\Feature;

use App\Filament\Resources\ServiceCategories\Pages\CreateServiceCategory;
use App\Filament\Resources\ShowcaseApps\Pages\CreateShowcaseApp;
use App\Filament\Resources\ShowcaseApps\Pages\EditShowcaseApp;
use App\Filament\Resources\ShowcaseApps\Pages\ListShowcaseApps;
use App\Models\ServiceCategory;
use App\Models\ShowcaseApp;
use App\Models\User;
use App\Support\WorkCover;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** "Our Services": categories (several per item), works with automatic covers, admin list. */
class ServicesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(StarterDataSeeder::class);
        $this->owner = User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]);
        // Every test host resolves to a public address unless a test says otherwise.
        WorkCover::$resolver = fn (string $host) => ['93.184.216.34'];
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        WorkCover::$resolver = null;
        parent::tearDown();
    }

    private function category(string $th, string $slug, int $sort = 0): ServiceCategory
    {
        return ServiceCategory::create(['name' => ['th' => $th, 'en' => ucfirst($slug)], 'slug' => $slug, 'sort_order' => $sort]);
    }

    private function app(string $title, array $attributes = []): ShowcaseApp
    {
        return ShowcaseApp::create($attributes + ['title' => ['th' => $title], 'is_published' => true]);
    }

    private function jpeg(int $width = 1200, int $height = 630): string
    {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        imagejpeg($image);

        return (string) ob_get_clean();
    }

    public function test_items_sit_in_several_categories_and_the_page_filters_by_one(): void
    {
        $web = $this->category('เทมเพลตเว็บ', 'web', 1);
        $booking = $this->category('ระบบจองออนไลน์', 'booking', 2);
        $empty = $this->category('หมวดว่าง', 'empty', 3);
        $hiddenOnly = $this->category('หมวดของรายการซ่อน', 'hidden-only', 4);

        $this->app('เว็บร้านกาแฟ')->categories()->attach([$web->id, $booking->id]);
        $this->app('ระบบจองห้อง')->categories()->attach($booking);
        $this->app('แอปไม่มีหมวด');
        $this->app('รายการซ่อน', ['is_published' => false])->categories()->attach($hiddenOnly);

        $all = $this->get('/apps')->assertOk();
        $all->assertSee('บริการของเรา')->assertSee('OUR SERVICES')
            ->assertSee('เว็บร้านกาแฟ')->assertSee('ระบบจองห้อง')->assertSee('แอปไม่มีหมวด')
            // Chips with counts, in the owner's order; empty categories get no chip.
            ->assertSeeInOrder(['svc-filter', 'ทั้งหมด <small>3</small>', 'เทมเพลตเว็บ <small>1</small>', 'ระบบจองออนไลน์ <small>2</small>'], false)
            ->assertDontSee('หมวดว่าง')->assertDontSee('หมวดของรายการซ่อน')
            ->assertSee(route('apps', ['category' => 'booking']), false);

        $filtered = $this->get('/apps?category=booking')->assertOk();
        $filtered->assertSee('เว็บร้านกาแฟ')->assertSee('ระบบจองห้อง')->assertDontSee('แอปไม่มีหมวด')
            ->assertSee('aria-current="page"', false)
            ->assertSee('<title>ระบบจองออนไลน์ | บริการของเรา', false);

        // An unknown category shows everything.
        $this->get('/apps?category=nope')->assertOk()->assertSee('แอปไม่มีหมวด');
        $this->get('/apps?category=web&lang=en')->assertOk()->assertSee('Web')->assertSee('Our Services');
    }

    public function test_works_show_near_the_end_of_the_page_with_covers_or_initials(): void
    {
        Storage::disk('public')->put('apps/works/a.jpg', $this->jpeg(10, 10));
        $app = $this->app('เว็บร้านกาแฟ', ['works' => [
            ['title' => 'ร้านกาแฟบ้านสวน', 'url' => 'https://www.baansuan.example/menu', 'cover' => 'apps/works/a.jpg'],
            ['title' => 'ระบบจองห้อง', 'url' => 'https://booking.example', 'cover' => null],
            ['title' => 'ลิงก์อันตราย', 'url' => 'javascript:alert(1)', 'cover' => null],
        ]]);
        $this->app('บริการอื่น');

        $page = $this->get(route('apps.show', $app))->assertOk();
        $page->assertSee('ผลงานที่ทำ')->assertSee('(2 ผลงาน)', false)
            ->assertSee('ร้านกาแฟบ้านสวน')->assertSee('baansuan.example')
            ->assertSee(media_url('apps/works/a.jpg'), false)
            ->assertSee('<span class="work-initial"', false)
            ->assertDontSee('ลิงก์อันตราย')->assertDontSee('javascript:alert', false)
            // "Other services" comes last, after the works.
            ->assertSeeInOrder(['ผลงานที่ทำ', 'บริการอื่น ๆ'])
            // Three or fewer works do not scroll.
            ->assertDontSee('data-step-nav', false);

        $app->update(['works' => array_map(fn ($n) => ['title' => "ผลงาน $n", 'url' => "https://w$n.example", 'cover' => null], range(1, 5))]);
        $this->get(route('apps.show', $app))->assertOk()
            ->assertSee('data-step-nav', false)->assertSee('ผลงานที่ 1–3 จาก 5');
    }

    public function test_owner_adds_categories_and_works_and_a_cover_is_fetched_from_the_link(): void
    {
        $web = $this->category('เทมเพลตเว็บ', 'web');
        $booking = $this->category('ระบบจองออนไลน์', 'booking');
        Http::fake([
            'https://cafe.example/' => Http::response('<html><head><meta property="og:image" content="/img/share.jpg"></head></html>', 200, ['Content-Type' => 'text/html']),
            'https://cafe.example/img/share.jpg' => Http::response($this->jpeg(), 200, ['Content-Type' => 'image/jpeg']),
            'https://plain.example/' => Http::response('<html><head><title>No image</title></head></html>'),
        ]);
        $this->actingAs($this->owner);

        Livewire::test(CreateShowcaseApp::class)
            ->fillForm([
                'title' => ['th' => 'เว็บร้านกาแฟ', 'en' => 'Cafe Site', 'zh' => ''],
                'categories' => [$web->id, $booking->id],
                'works' => [
                    ['title' => 'ร้านกาแฟ', 'url' => 'https://cafe.example/', 'cover' => null],
                    ['title' => 'เว็บเรียบ ๆ', 'url' => 'https://plain.example/', 'cover' => null],
                ],
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $app = ShowcaseApp::firstOrFail();
        $this->assertEqualsCanonicalizing([$web->id, $booking->id], $app->categories->pluck('id')->all());
        [$cafe, $plain] = $app->works;
        $this->assertStringStartsWith(WorkCover::DIR.'/', $cafe['cover']);
        Storage::disk('public')->assertExists($cafe['cover']);
        $this->assertSame(960, getimagesizefromstring(Storage::disk('public')->get($cafe['cover']))[0], 'wide covers are scaled down');
        $this->assertSame('https://cafe.example/', $cafe['auto_from']);
        $this->assertNull($plain['cover']);

        // Saving again: the cafe keeps its cover without a new fetch; only the link that gave
        // nothing is tried again (and still has no image).
        $sent = [];
        Http::fake(function ($request) use (&$sent) {
            $sent[] = $request->url();

            return Http::response('<html><head><title>No image</title></head></html>');
        });
        $app->update(['works' => array_map(fn ($w) => $w + ['title' => $w['title'].' '], $app->works)]);
        $this->assertSame($cafe['cover'], $app->fresh()->works[0]['cover']);
        $this->assertNull($app->fresh()->works[1]['cover']);
        $this->assertSame(['https://plain.example/'], $sent);

        // Removing the work removes its stored cover.
        $app->update(['works' => [$app->fresh()->works[1]]]);
        Storage::disk('public')->assertMissing($cafe['cover']);
    }

    public function test_a_link_with_no_image_is_tried_again_once_its_page_adds_one(): void
    {
        // First save: the page has no share image yet. (One fake whose answer changes, since a
        // second Http::fake would not replace the first stub.)
        $hasImage = false;
        $twoReady = false;
        $sent = 0;
        Http::fake(function ($request) use (&$hasImage, &$twoReady, &$sent) {
            $sent++;
            if ($request->url() === 'https://late.example/og.jpg') {
                return Http::response($this->jpeg(600, 315));
            }
            $ready = $request->url() === 'https://late.example/two' ? $twoReady : $hasImage;

            return Http::response($ready ? '<meta property="og:image" content="https://late.example/og.jpg">' : '<title>Soon</title>');
        });
        $app = $this->app('บริการ', ['works' => [['title' => 'งาน', 'url' => 'https://late.example/', 'cover' => null]]]);
        $this->assertNull($app->works[0]['cover']);
        $this->assertSame('https://late.example/', $app->works[0]['auto_from']);

        // The page adds one; the next save with nothing changed (as the admin form sends it) picks it up.
        $hasImage = true;
        $app->fresh()->save();
        $cover = $app->fresh()->works[0]['cover'];
        $this->assertStringStartsWith(WorkCover::DIR.'/', $cover);
        Storage::disk('public')->assertExists($cover);
        $this->assertSame($cover, $app->fresh()->works[0]['auto_cover']);

        // The same through the admin edit form: a second work with no image yet is picked up
        // when the owner presses Save without changing anything.
        $app->update(['works' => [...$app->fresh()->works, ['title' => 'งานสอง', 'url' => 'https://late.example/two', 'cover' => null]]]);
        $this->assertNull($app->fresh()->works[1]['cover'] ?? null, 'two.example has no image yet');
        $twoReady = true;
        $this->actingAs($this->owner);
        Livewire::test(EditShowcaseApp::class, ['record' => $app->fresh()->slug])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame($cover, $app->fresh()->works[0]['cover'], 'the first cover is kept');
        $this->assertStringStartsWith(WorkCover::DIR.'/', (string) $app->fresh()->works[1]['cover']);

        // Once it has a cover, later saves keep it and fetch nothing.
        $cover = $app->fresh()->works[0]['cover'];
        $before = $sent;
        $app->fresh()->save();
        $app->fresh()->update(['works' => $app->fresh()->works]);
        $this->assertSame($cover, $app->fresh()->works[0]['cover']);
        $this->assertSame($before, $sent, 'no fetch once a cover is stored');
    }

    public function test_an_uploaded_cover_wins_and_a_changed_link_fetches_again(): void
    {
        Storage::disk('public')->put('apps/works/mine.jpg', $this->jpeg(10, 10));
        Http::fake([
            'https://new.example/' => Http::response('<meta name="twitter:image" content="https://cdn.example/x.png">'),
            'https://cdn.example/x.png' => Http::response($this->jpeg(400, 200)),
            '*' => Http::response('', 404),
        ]);

        $app = $this->app('บริการ', ['works' => [['title' => 'งานของฉัน', 'url' => 'https://old.example/', 'cover' => 'apps/works/mine.jpg']]]);
        $this->assertSame('apps/works/mine.jpg', $app->works[0]['cover']);
        Http::assertNothingSent();

        // An automatic cover follows its link; the old one is removed.
        $app->update(['works' => [['title' => 'งานใหม่', 'url' => 'https://new.example/', 'cover' => null]]]);
        $auto = $app->fresh()->works[0]['cover'];
        $this->assertNotNull($auto);
        Storage::disk('public')->assertMissing('apps/works/mine.jpg');

        $app->update(['works' => [['title' => 'งานใหม่', 'url' => 'https://moved.example/', 'cover' => $auto, 'auto_cover' => $auto, 'auto_from' => 'https://new.example/']]]);
        $this->assertNull($app->fresh()->works[0]['cover'], 'the new link has no image (404)');
        Storage::disk('public')->assertMissing($auto);
    }

    public function test_links_to_private_addresses_are_never_fetched(): void
    {
        Http::fake([
            'https://redirect.example/' => Http::response('', 302, ['Location' => 'http://127.0.0.1/admin']),
            'https://meta.example/' => Http::response('<meta property="og:image" content="http://192.168.1.10/a.jpg">'),
            '*' => Http::response($this->jpeg()),
        ]);
        WorkCover::$resolver = fn (string $host) => match ($host) {
            'intranet.example' => ['10.0.0.5'],
            'mixed.example' => ['93.184.216.34', '169.254.169.254'],
            default => ['93.184.216.34'],
        };

        foreach (['http://127.0.0.1/', 'http://169.254.169.254/latest/meta-data/', 'https://intranet.example/', 'https://mixed.example/',
            'https://redirect.example/', 'https://meta.example/', 'ftp://files.example/', 'https://user:pass@public.example/', 'https://public.example:22/'] as $url) {
            $this->assertNull(WorkCover::fetch($url), $url);
        }

        Http::assertNotSent(fn ($request) => preg_match('#//(127\.|10\.|169\.254\.|192\.168\.)#', $request->url()) === 1);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'intranet.example') || str_contains($request->url(), 'mixed.example'));
    }

    public function test_a_non_image_or_oversized_file_is_not_stored(): void
    {
        Http::fake([
            'https://a.example/' => Http::response('<meta property="og:image" content="https://a.example/fake.jpg">'),
            'https://a.example/fake.jpg' => Http::response('<html>not an image</html>'),
            'https://b.example/' => Http::response('<meta property="og:image" content="https://b.example/big.jpg">'),
            'https://b.example/big.jpg' => Http::response('x', 200, ['Content-Length' => (string) (6 * 1024 * 1024)]),
        ]);

        $this->assertNull(WorkCover::fetch('https://a.example/'));
        $this->assertNull(WorkCover::fetch('https://b.example/'));
        $this->assertSame([], Storage::disk('public')->allFiles(WorkCover::DIR));
    }

    public function test_admin_list_opens_the_edit_form_and_shows_categories(): void
    {
        $web = $this->category('เทมเพลตเว็บ', 'web');
        $app = $this->app('เว็บร้านกาแฟ');
        $app->categories()->attach($web);
        $this->actingAs($this->owner);

        $this->get('/admin/showcase-apps')->assertOk()->assertSee('บริการของเรา')->assertSee('หมวดหมู่บริการ');
        Livewire::test(ListShowcaseApps::class)
            ->assertCanSeeTableRecords([$app])
            ->assertTableColumnStateSet('categories.name', ['เทมเพลตเว็บ'], $app)
            ->assertTableActionExists('preview');
        $this->assertSame(
            route('filament.admin.resources.showcase-apps.edit', ['record' => $app]),
            Livewire::test(ListShowcaseApps::class)->instance()->getTable()->getRecordUrl($app),
        );
    }

    public function test_owner_manages_categories_and_staff_cannot(): void
    {
        $this->actingAs($this->owner);
        Livewire::test(CreateServiceCategory::class)
            ->fillForm(['name' => ['th' => 'แอปมือถือ', 'en' => 'Mobile Apps', 'zh' => '']])
            ->call('create')
            ->assertHasNoFormErrors();
        $category = ServiceCategory::firstOrFail();
        $this->assertSame('mobile-apps', $category->slug);
        $this->assertSame('Mobile Apps', $category->getTranslation('name', 'en'));

        // Editing an item keeps its categories.
        $app = $this->app('แอปบันทึก');
        Livewire::test(EditShowcaseApp::class, ['record' => $app->slug])
            ->fillForm(['categories' => [$category->id]])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame([$category->id], $app->fresh()->categories->pluck('id')->all());

        $staff = User::factory()->create(['username' => 'staff', 'role' => User::ROLE_STAFF, 'is_active' => true]);
        $this->actingAs($staff)->get('/admin/service-categories')->assertForbidden();
    }
}
