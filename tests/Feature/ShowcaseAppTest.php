<?php

namespace Tests\Feature;

use App\Filament\Resources\ShowcaseApps\Pages\CreateShowcaseApp;
use App\Filament\Resources\ShowcaseApps\Pages\EditShowcaseApp;
use App\Models\ShowcaseApp;
use App\Models\User;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ShowcaseAppTest extends TestCase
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
    }

    public function test_menu_links_to_our_apps(): void
    {
        $this->get('/')->assertOk()->assertSee('บริการของเรา')->assertDontSee('แอปของเรา')->assertSee(route('apps'), false);
        $this->get('/apps')->assertOk()->assertSee('ยังไม่มีบริการที่เปิดให้ชม');
        $this->get('/?lang=en')->assertSee('Our Services');
        $this->get('/?lang=zh')->assertSee('我们的服务');
    }

    public function test_only_the_owner_can_manage_apps(): void
    {
        $staff = User::factory()->create(['username' => 'staff', 'role' => User::ROLE_STAFF, 'is_active' => true]);

        $this->actingAs($staff);
        $this->get('/admin/showcase-apps')->assertForbidden();
        $this->get('/admin/showcase-apps/create')->assertForbidden();

        $this->actingAs($this->owner);
        $this->get('/admin/showcase-apps')->assertOk();
        $this->get('/admin/showcase-apps/create')->assertOk();
    }

    public function test_owner_adds_an_app_that_shows_once_published(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(CreateShowcaseApp::class)
            ->fillForm([
                'title' => ['th' => 'ระบบจองสวน', 'en' => 'Garden Booking', 'zh' => ''],
                'summary' => ['th' => 'จองพื้นที่นั่งทำงานออนไลน์', 'en' => '', 'zh' => ''],
                'scope' => ['th' => "- จองพื้นที่\n- ตรวจสลิป\n\nรายงานรายวัน", 'en' => '', 'zh' => ''],
                'manual' => ['th' => "ขั้นที่หนึ่ง\n\nขั้นที่สอง", 'en' => '', 'zh' => ''],
                'screenshots' => [UploadedFile::fake()->image('one.png'), UploadedFile::fake()->image('two.png')],
                'link_url' => 'https://example.com/try',
                'is_published' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $app = ShowcaseApp::firstOrFail();
        $this->assertSame('garden-booking', $app->slug);
        $this->assertCount(2, $app->screenshots);

        // Only watermarked copies are public; the originals are kept privately.
        foreach ($app->screenshots as $shot) {
            $this->assertStringStartsWith(ShowcaseApp::WATERMARKED_DIR.'/', $shot);
            Storage::disk('public')->assertExists($shot);
        }
        $this->assertCount(2, Storage::disk('local')->files(ShowcaseApp::ORIGINALS_DIR));
        $this->assertSame([], Storage::disk('public')->files('apps'));
        $this->assertSame(['จองพื้นที่', 'ตรวจสลิป', 'รายงานรายวัน'], $app->scopeItems());

        // Hidden apps stay off the site.
        $this->get('/apps')->assertDontSee('ระบบจองสวน');
        $this->get('/apps/garden-booking')->assertNotFound();

        Livewire::test(EditShowcaseApp::class, ['record' => $app->getRouteKey()])
            ->fillForm(['is_published' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/apps')->assertOk()->assertSee('ระบบจองสวน')->assertSee('จองพื้นที่นั่งทำงานออนไลน์');
        $this->get('/apps/garden-booking')
            ->assertOk()
            ->assertSee('ระบบจองสวน')
            ->assertSee('ตรวจสลิป')
            ->assertSee('ขั้นที่สอง')
            ->assertSee('ปรับปรุงล่าสุด')
            ->assertSee('PI_Worldwide')
            // The demo button goes through the counting route to the owner's link.
            ->assertSee(route('apps.demo', 'garden-booking'), false)
            ->assertSee('ทดลองระบบ Demo')
            ->assertSee($app->screenshots[0], false)
            ->assertSee('data-lightbox', false)
            ->assertSee('data-photo', false)
            ->assertSee('data-protect', false)
            ->assertSee('© PI_Worldwide สงวนลิขสิทธิ์')
            ->assertDontSee('data-lightbox-download', false)
            ->assertDontSee('data-pdf-viewer', false);
        $this->get('/apps/garden-booking?lang=en')->assertSee('Garden Booking');
    }

    public function test_unsafe_links_are_not_shown(): void
    {
        ShowcaseApp::create([
            'title' => ['th' => 'แอปทดสอบ'],
            'link_url' => 'javascript:alert(1)',
            'is_published' => true,
        ]);

        $this->get('/apps/app')->assertOk()->assertDontSee('javascript:alert', false);
    }

    public function test_removed_screenshots_are_deleted_from_storage(): void
    {
        Storage::disk('public')->put('apps/a.png', UploadedFile::fake()->image('a.png', 40, 30)->getContent());
        Storage::disk('public')->put('apps/b.png', UploadedFile::fake()->image('b.png', 40, 30)->getContent());
        $app = ShowcaseApp::create(['title' => ['th' => 'แอป'], 'screenshots' => ['apps/a.png', 'apps/b.png']]);
        $this->assertSame(['apps/wm/a.png', 'apps/wm/b.png'], $app->screenshots);
        Storage::disk('local')->assertExists(['apps-originals/a.png', 'apps-originals/b.png']);

        $app->update(['screenshots' => ['apps/wm/b.png']]);
        Storage::disk('public')->assertMissing('apps/wm/a.png');
        Storage::disk('local')->assertMissing('apps-originals/a.png');
        Storage::disk('public')->assertExists('apps/wm/b.png');
        Storage::disk('local')->assertExists('apps-originals/b.png');

        $app->delete();
        Storage::disk('public')->assertMissing('apps/wm/b.png');
        Storage::disk('local')->assertMissing('apps-originals/b.png');
    }

    public function test_manual_pdf_is_private_and_only_served_for_published_apps(): void
    {
        $this->actingAs($this->owner);
        Storage::disk('local')->put('apps/manuals/guide.pdf', '%PDF-1.4 test');
        $app = ShowcaseApp::create(['title' => ['th' => 'แอปคู่มือ', 'en' => 'Guide App'], 'manual_pdf_path' => 'apps/manuals/guide.pdf', 'is_published' => false]);

        $this->get('/apps/guide-app/manual')->assertNotFound();
        $this->get('/apps/guide-app/manual/download')->assertNotFound();

        // Saving the edit form keeps the private PDF.
        Livewire::test(EditShowcaseApp::class, ['record' => $app->getRouteKey()])
            ->fillForm(['is_published' => true])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('apps/manuals/guide.pdf', $app->fresh()->manual_pdf_path);
        Storage::disk('public')->assertMissing('apps/manuals/guide.pdf');

        $this->get('/apps/guide-app')->assertOk()
            ->assertSee('data-pdf-viewer', false)
            ->assertSee(route('apps.manual', $app), false)
            ->assertSee(route('apps.manual.download', $app), false)
            ->assertSee('ดาวน์โหลดคู่มือ (PDF)');

        $response = $this->get('/apps/guide-app/manual')->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame('inline; filename="Guide App.pdf"', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        // The download is named after the English title.
        $download = $this->get('/apps/guide-app/manual/download')->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame('attachment; filename="Guide App.pdf"', $download->headers->get('Content-Disposition'));

        Storage::disk('local')->delete('apps/manuals/guide.pdf');
        $this->get('/apps/guide-app/manual')->assertNotFound();
        $this->get('/apps/guide-app/manual/download')->assertNotFound();
    }

    public function test_manual_file_name_uses_the_english_title(): void
    {
        $this->assertSame('App Oil.pdf', (new ShowcaseApp(['title' => ['th' => 'บันทึกน้ำมัน', 'en' => '  App Oil  ']]))->manualFileName());
        // Characters that file names cannot hold are dropped.
        $this->assertSame('Fuel Logv2.pdf', (new ShowcaseApp(['title' => ['en' => 'Fuel: Log/v2?']]))->manualFileName());
        $this->assertSame('app-oil.pdf', (new ShowcaseApp(['title' => ['th' => 'บันทึกน้ำมัน'], 'slug' => 'app-oil']))->manualFileName());
    }

    public function test_visits_and_downloads_are_counted_once_per_visitor(): void
    {
        Storage::disk('local')->put('apps/manuals/stats.pdf', '%PDF-1.4 stats');
        $app = ShowcaseApp::create(['title' => ['th' => 'แอปสถิติ', 'en' => 'Stats App'], 'manual_pdf_path' => 'apps/manuals/stats.pdf', 'is_published' => true]);
        $updatedAt = $app->fresh()->updated_at;
        $this->travel(5)->minutes();

        $this->get('/apps/stats-app')->assertOk()->assertSee('จำนวนเข้าชม')->assertSee('ดาวน์โหลดคู่มือ');
        $this->get('/apps/stats-app')->assertOk();
        $this->get('/apps/stats-app/manual/download')->assertOk();
        $this->get('/apps/stats-app/manual/download')->assertOk();
        // Reading the manual on the page is not a download.
        $this->get('/apps/stats-app/manual')->assertOk();

        $app->refresh();
        $this->assertSame(1, $app->view_count);
        $this->assertSame(1, $app->download_count);
        $this->assertTrue($app->updated_at->equalTo($updatedAt), 'counting must not change the "last updated" date');

        // Crawlers and signed-in staff are not counted.
        $this->flushSession();
        $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1)')->get('/apps/stats-app')->assertOk();
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0)');
        $this->actingAs($this->owner)->get('/apps/stats-app')->assertOk();
        $this->assertSame(1, $app->fresh()->view_count);

        // A new visitor counts again.
        auth()->logout();
        $this->flushSession();
        $this->get('/apps/stats-app')->assertOk();
        $this->assertSame(2, $app->fresh()->view_count);
    }

    public function test_version_history_shows_update_count_and_latest_version(): void
    {
        $this->actingAs($this->owner);
        $app = ShowcaseApp::create(['title' => ['th' => 'แอปเวอร์ชัน', 'en' => 'Versioned'], 'is_published' => true]);

        $this->get('/apps/versioned')->assertOk()->assertSee('ยังไม่ระบุ')->assertDontSee('ดาวน์โหลดคู่มือ');

        Livewire::test(EditShowcaseApp::class, ['record' => $app->getRouteKey()])
            ->fillForm(['versions' => [
                ['version' => '1.0', 'date' => '2026-11-01', 'note' => 'เปิดตัว'],
                ['version' => 'v1.2', 'date' => '2026-12-10', 'note' => ''],
                ['version' => '1.1', 'date' => '2026-11-20', 'note' => 'แก้บั๊ก'],
            ]])
            ->call('save')
            ->assertHasNoFormErrors();

        $app->refresh();
        $this->assertCount(3, $app->versionHistory());
        $this->assertSame('v1.2', $app->latestVersion()['version']);

        $this->get('/apps/versioned')->assertOk()
            ->assertSee('ข้อมูลและสถิติ')
            ->assertSee('ประวัติเวอร์ชัน')
            ->assertSee('อัปเดตแล้ว 3 ครั้ง')
            ->assertSeeInOrder(['v1.2', 'v1.1', 'แก้บั๊ก', 'v1.0', 'เปิดตัว'])
            ->assertDontSee('vv1.2')
            ->assertSee('datetime="2026-12-10"', false)
            ->assertDontSee('is-scrollable', false);

        // More than five versions scroll inside the box.
        $app->update(['versions' => collect(range(1, 7))->map(fn (int $n) => ['version' => "2.$n", 'date' => "2026-12-0$n", 'note' => ''])->all()]);
        $this->get('/apps/versioned')->assertOk()
            ->assertSee('อัปเดตแล้ว 7 ครั้ง')
            ->assertSee('is-scrollable', false)
            ->assertSeeInOrder(['v2.7', 'v2.6', 'v2.1']);
    }

    public function test_a_pdf_left_on_the_public_disk_moves_to_private(): void
    {
        Storage::disk('public')->put('apps/manuals/old.pdf', '%PDF-1.4 old');
        $app = ShowcaseApp::create(['title' => ['en' => 'Old'], 'manual_pdf_path' => 'apps/manuals/old.pdf', 'is_published' => true]);

        Storage::disk('public')->assertMissing('apps/manuals/old.pdf');
        Storage::disk('local')->assertExists('apps/manuals/old.pdf');
        $this->assertTrue($app->hasManualPdf());
    }
}
