<?php

namespace Tests\Feature;

use App\Filament\Pages\ContactSettings;
use App\Filament\Pages\HomeContent;
use App\Filament\Resources\Photos\Pages\CreatePhoto;
use App\Filament\Resources\Photos\Pages\EditPhoto;
use App\Filament\Resources\Photos\Pages\ListPhotos;
use App\Filament\Resources\PhotoTopics\Pages\ListPhotoTopics;
use App\Filament\Resources\ServicePurposes\Pages\CreateServicePurpose;
use App\Filament\Resources\ServicePurposes\Pages\EditServicePurpose;
use App\Filament\Resources\Stories\Pages\CreateStory;
use App\Filament\Resources\Stories\Pages\EditStory;
use App\Filament\Resources\Stories\Pages\ListStories;
use App\Filament\Resources\Stories\StoryResource;
use App\Models\Area;
use App\Models\Photo;
use App\Models\PhotoTopic;
use App\Models\ServicePurpose;
use App\Models\Setting;
use App\Models\Story;
use App\Models\User;
use Database\Seeders\StarterDataSeeder;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminContentTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(StarterDataSeeder::class);

        $this->owner = User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]);
        $this->staff = User::factory()->create(['username' => 'staff', 'role' => User::ROLE_STAFF, 'is_active' => true]);
    }

    public function test_only_the_owner_can_manage_site_content(): void
    {
        $pages = ['/admin/home-content', '/admin/contact-settings', '/admin/purposes', '/admin/stories',
            '/admin/stories/create', '/admin/photos', '/admin/photos/create', '/admin/photo-topics'];

        $this->actingAs($this->staff);
        foreach ($pages as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->actingAs($this->owner);
        foreach ($pages as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/photos/'.Photo::first()->id.'/edit')->assertOk();
    }

    public function test_contact_links_must_be_web_links_and_are_shown_on_the_contact_page(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(ContactSettings::class)
            ->fillForm(['map_url' => 'javascript:alert(1)', 'line_url' => 'ftp://example.com'])
            ->call('save')
            ->assertHasFormErrors(['map_url', 'line_url']);

        Livewire::test(ContactSettings::class)
            ->fillForm([
                'phone' => '081-234-5678',
                'line_id' => '@moments',
                'line_url' => 'https://line.me/R/ti/p/@moments',
                'map_url' => 'https://maps.app.goo.gl/abc',
                'route' => ['th' => 'เลี้ยวซ้ายที่วัด', 'en' => '', 'zh' => ''],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $contact = Setting::get('pages', 'contact');
        $this->assertSame('081-234-5678', $contact['phone']);
        $this->assertSame(['th' => 'เลี้ยวซ้ายที่วัด'], $contact['route']);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('081-234-5678')
            ->assertSee('https://maps.app.goo.gl/abc', false)
            ->assertSee('เลี้ยวซ้ายที่วัด');
    }

    public function test_home_texts_are_saved_and_the_bundled_image_is_kept(): void
    {
        $this->actingAs($this->owner);
        $before = Setting::get('pages', 'owner_welcome');

        Livewire::test(HomeContent::class)
            ->assertFormSet(['image' => $before['image']])
            ->fillForm([
                'welcome_heading' => ['th' => 'ยินดีต้อนรับสู่สวนของเรา', 'en' => 'Welcome', 'zh' => ''],
                'purpose_closing' => ['th' => '', 'en' => '', 'zh' => ''],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $welcome = Setting::get('pages', 'owner_welcome');
        $this->assertSame(['th' => 'ยินดีต้อนรับสู่สวนของเรา', 'en' => 'Welcome'], $welcome['heading']);
        $this->assertSame($before['image'], $welcome['image']);
        $this->assertSame($before['body'], $welcome['body']);
        $this->assertSame([], Setting::get('pages', 'purpose')['closing']);

        $this->get('/')->assertOk()->assertSee('ยินดีต้อนรับสู่สวนของเรา')->assertSee(asset($before['image']), false);
    }

    public function test_the_owners_letter_takes_up_to_10000_characters(): void
    {
        $this->actingAs($this->owner);
        $long = str_repeat('ความฝันของสวน ', 600)."\n\n".'ย่อหน้าสุดท้าย';   // about 8,400 characters

        Livewire::test(HomeContent::class)
            ->fillForm(['welcome_body' => ['th' => $long, 'en' => '', 'zh' => '']])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(trim($long), Setting::get('pages', 'owner_welcome')['body']['th']);

        Livewire::test(HomeContent::class)
            ->fillForm(['welcome_body' => ['th' => str_repeat('ก', 10001), 'en' => '', 'zh' => '']])
            ->call('save')
            ->assertHasFormErrors(['welcome_body.th']);
    }

    public function test_the_owner_sets_the_letters_length_limit(): void
    {
        $this->actingAs($this->owner);

        // No browser maxlength (it cut pasted text silently); a live count shows instead.
        Livewire::test(HomeContent::class)
            ->assertFormSet(['welcome_max_chars' => 10000])
            ->assertDontSeeHtml('maxlength="10000"')
            ->assertSee('ใช้ไป')
            ->assertSee('/ 10,000 ตัวอักษร');

        Livewire::test(HomeContent::class)
            ->fillForm(['welcome_max_chars' => 2000, 'welcome_body' => ['th' => str_repeat('ก', 2001), 'en' => '', 'zh' => '']])
            ->call('save')
            ->assertHasFormErrors(['welcome_body.th'])
            ->assertSee('ข้อความยาวเกินกำหนด (2,000 ตัวอักษร)');

        Livewire::test(HomeContent::class)
            ->fillForm(['welcome_max_chars' => 20000, 'welcome_body' => ['th' => str_repeat('ก', 15000), 'en' => '', 'zh' => '']])
            ->call('save')
            ->assertHasNoFormErrors();
        $welcome = Setting::get('pages', 'owner_welcome');
        $this->assertSame(20000, $welcome['max_chars']);
        $this->assertSame(15000, mb_strlen($welcome['body']['th']));

        // The saved limit comes back, and stays within its bounds.
        Livewire::test(HomeContent::class)
            ->assertFormSet(['welcome_max_chars' => 20000])
            ->fillForm(['welcome_max_chars' => 999])
            ->call('save')
            ->assertHasFormErrors(['welcome_max_chars'])
            ->fillForm(['welcome_max_chars' => 50001])
            ->call('save')
            ->assertHasFormErrors(['welcome_max_chars']);
    }

    public function test_each_line_of_the_letter_is_its_own_paragraph(): void
    {
        Setting::put('pages', 'owner_welcome', [
            'body' => ['th' => "บรรทัดหนึ่ง\nบรรทัดสอง\r\nบรรทัดสาม\n   \nบรรทัดสี่"],
        ] + Setting::get('pages', 'owner_welcome'));

        $html = $this->get('/')->assertOk()->getContent();
        $body = explode('data-welcome-more', explode('data-welcome-body>', $html)[1])[0];
        $this->assertSame(4, substr_count($body, '<p>'));
        $this->assertStringContainsString('<p>บรรทัดสาม</p>', $body);
    }

    public function test_home_letter_has_a_reading_view_and_paragraphs(): void
    {
        Setting::put('pages', 'owner_welcome', [
            'body' => ['th' => "ย่อหน้าแรก <b>ไม่ใช่ตัวหนา</b>\r\n\r\nย่อหน้าที่สอง\n\n\n\nย่อหน้าที่สาม"],
        ] + Setting::get('pages', 'owner_welcome'));

        $page = $this->get('/')->assertOk();
        $html = $page->getContent();
        // Blank lines (Windows or Unix) make no empty paragraphs; text is escaped.
        $this->assertSame(3, substr_count(explode('data-welcome-more', explode('data-welcome-body>', $html)[1])[0], '<p>'));
        $page->assertSee('&lt;b&gt;ไม่ใช่ตัวหนา&lt;/b&gt;', false)
            ->assertSee('data-welcome-more hidden', false)
            ->assertSee('อ่านสารฉบับเต็ม')
            ->assertSee('อ่านประมาณ 1 นาที')
            ->assertSee('<dialog class="reader" id="welcome-reader"', false)
            ->assertSee('aria-label="ปิดหน้าอ่าน"', false);

        $this->get('/?lang=en')->assertSee('Read the full note')->assertSee('Close the reading view');
    }

    public function test_an_uploaded_home_image_is_served_from_storage(): void
    {
        $this->actingAs($this->owner);
        Setting::put('pages', 'owner_welcome', ['image' => null] + Setting::get('pages', 'owner_welcome'));

        Livewire::test(HomeContent::class)
            ->fillForm(['image' => UploadedFile::fake()->image('garden.jpg', 1200, 800)])
            ->call('save')
            ->assertHasNoFormErrors();

        $path = Setting::get('pages', 'owner_welcome')['image'];
        $this->assertStringStartsWith('home/', $path);
        Storage::disk('public')->assertExists($path);
        $this->get('/')->assertSee(asset('storage/'.$path), false);
    }

    public function test_a_new_purpose_goes_to_the_end_of_the_list(): void
    {
        $this->actingAs($this->owner);
        $last = (int) ServicePurpose::max('sort_order');

        Livewire::test(CreateServicePurpose::class)
            ->fillForm(['title' => ['th' => 'ที่นั่งอ่านหนังสือ', 'en' => '', 'zh' => ''], 'is_active' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $purpose = ServicePurpose::latest('id')->first();
        $this->assertSame($last + 1, $purpose->sort_order);
        $this->get('/')->assertSee('ที่นั่งอ่านหนังสือ');
    }

    public function test_the_owner_sets_the_purpose_description_limit(): void
    {
        $this->actingAs($this->owner);
        $purpose = ServicePurpose::orderBy('sort_order')->first();
        $edit = fn () => Livewire::test(EditServicePurpose::class, ['record' => $purpose->getRouteKey()]);

        // 10,000 by default, a live count and no browser maxlength (it cut pasted text silently).
        $edit()->assertFormSet(['description_max_chars' => 10000])
            ->assertDontSeeHtml('maxlength="10000"')
            ->assertSee('/ 10,000 ตัวอักษร');

        $edit()->fillForm(['description_max_chars' => 2000, 'description' => ['th' => str_repeat('ก', 2001), 'en' => '', 'zh' => '']])
            ->call('save')
            ->assertHasFormErrors(['description.th'])
            ->assertSee('ข้อความยาวเกินกำหนด (2,000 ตัวอักษร)');
        $this->assertNotSame(2001, mb_strlen((string) $purpose->fresh()->description));

        $edit()->fillForm(['description_max_chars' => 20000, 'description' => ['th' => str_repeat('ก', 15000), 'en' => '', 'zh' => '']])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(15000, mb_strlen($purpose->fresh()->getTranslation('description', 'th')));
        $this->assertSame(20000, Setting::get('pages', 'purpose')['max_chars']);
        // The limit is a site setting, not a column, and the home page texts beside it are kept.
        $this->assertArrayHasKey('heading', Setting::get('pages', 'purpose'));

        // Shared by every topic, also when adding one, and kept within its bounds.
        Livewire::test(CreateServicePurpose::class)->assertFormSet(['description_max_chars' => 20000]);
        $edit()->fillForm(['description_max_chars' => 999])->call('save')->assertHasFormErrors(['description_max_chars'])
            ->fillForm(['description_max_chars' => 50001])->call('save')->assertHasFormErrors(['description_max_chars']);

        // Saving the home page settings keeps the limit.
        Livewire::test(HomeContent::class)->call('save')->assertHasNoFormErrors();
        $this->assertSame(20000, Setting::get('pages', 'purpose')['max_chars']);
    }

    public function test_a_long_purpose_opens_in_the_reading_view(): void
    {
        $purpose = ServicePurpose::orderBy('sort_order')->first();
        $purpose->replaceTranslations('description', ['th' => "ย่อหน้าแรก <b>ไม่ใช่ตัวหนา</b>\r\n\r\nย่อหน้าที่สอง\n\n\nย่อหน้าที่สาม"]);
        $purpose->save();

        $page = $this->get('/')->assertOk();
        $html = $page->getContent();
        $card = explode('</article>', explode('data-number="01"', $html)[1])[0];

        // The card shows the text on one paragraph; its "read more" waits for the script to measure it.
        $this->assertStringContainsString('ย่อหน้าแรก &lt;b&gt;ไม่ใช่ตัวหนา&lt;/b&gt; ย่อหน้าที่สอง ย่อหน้าที่สาม</p>', $card);
        $this->assertMatchesRegularExpression('/data-purpose-open[^>]*hidden/', $card);
        // The reading view gets each line as its own paragraph, without blank ones.
        $full = explode('</template>', explode('data-purpose-full>', $card)[1])[0];
        $this->assertSame(3, substr_count($full, '<p>'));
        $page->assertSee('<dialog class="reader" id="purpose-reader"', false)
            ->assertSee('อ่านต่อ');

        $this->get('/?lang=en')->assertSee('Read more');
    }

    public function test_the_owner_sets_cards_per_row_and_stories_per_page(): void
    {
        $this->actingAs($this->owner);
        for ($i = 1; $i <= 5; $i++) {
            Story::create(['title' => ['th' => "เรื่องที่ $i"], 'body' => ['th' => 'ก'], 'is_published' => true, 'publish_date' => today()->subDays($i)]);
        }

        Livewire::test(ListStories::class)
            ->mountAction('display')
            ->assertSchemaStateSet(['per_row' => 3, 'per_page' => 10])
            ->setActionData(['per_row' => 4, 'per_page' => 51])
            ->callMountedAction()
            ->assertHasActionErrors(['per_page'])
            ->setActionData(['per_row' => 4, 'per_page' => 2])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertSame(['per_row' => 4, 'per_page' => 2], Setting::get('pages', 'stories'));
        $page = $this->get('/stories')->assertOk()->assertSee('--story-cols: 4', false)->assertSee('หน้า 1 จาก 3');
        $this->assertSame(2, substr_count($page->getContent(), '<article class="story-card">'));

        // Staff cannot open the stories admin at all.
        $this->actingAs($this->staff)->get(StoryResource::getUrl('index'))->assertForbidden();
    }

    public function test_draft_and_scheduled_stories_stay_off_the_site_until_due(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(CreateStory::class)
            ->fillForm([
                'title' => ['th' => 'ฤดูฝนที่สวน', 'en' => '', 'zh' => ''],
                'body' => ['th' => "ย่อหน้าแรก\n\nย่อหน้าสอง", 'en' => '', 'zh' => ''],
                'is_published' => false,
                'publish_date' => today()->toDateString(),
                'image_path' => UploadedFile::fake()->image('rain.jpg'),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $story = Story::latest('id')->first();
        $this->assertSame('draft', StoryResource::status($story));
        $this->get('/stories')->assertDontSee('ฤดูฝนที่สวน');

        Livewire::test(EditStory::class, ['record' => $story->id])
            ->fillForm(['is_published' => true, 'publish_date' => today()->addDays(3)->toDateString()])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('scheduled', StoryResource::status($story->refresh()));
        $this->get('/stories')->assertDontSee('ฤดูฝนที่สวน');

        $story->update(['publish_date' => today()]);
        $this->get('/stories')->assertSee('ฤดูฝนที่สวน');
        $this->get('/stories/'.$story->id)->assertOk()->assertSee('ย่อหน้าสอง');

        $image = $story->image_path;
        Storage::disk('public')->assertExists($image);
        $story->delete();
        Storage::disk('public')->assertMissing($image);
    }

    public function test_photo_in_an_area_drops_its_topic_and_its_file_goes_with_it(): void
    {
        $this->actingAs($this->owner);
        $area = Area::first();
        $topic = PhotoTopic::create(['name' => ['th' => 'ดอกไม้'], 'sort_order' => 1]);

        Livewire::test(CreatePhoto::class)
            ->fillForm([
                'path' => UploadedFile::fake()->image('flower.jpg'),
                'photo_topic_id' => $topic->id,
                'area_id' => $area->id,
                'title' => ['th' => 'ดอกบัว', 'en' => '', 'zh' => ''],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $photo = Photo::latest('id')->first();
        $this->assertSame($area->id, $photo->area_id);
        $this->assertNull($photo->photo_topic_id);
        $this->assertSame((int) Photo::where('id', '!=', $photo->id)->max('sort_order') + 1, $photo->sort_order);
        Storage::disk('public')->assertExists($photo->path);

        $this->get('/gallery')->assertSee('ดอกบัว');

        Livewire::test(EditPhoto::class, ['record' => $photo->id])->callAction(DeleteAction::class);
        $this->assertModelMissing($photo);
        Storage::disk('public')->assertMissing($photo->path);
    }

    public function test_editing_a_starter_photo_keeps_its_bundled_image(): void
    {
        $this->actingAs($this->owner);
        $photo = Photo::where('path', 'like', 'images/%')->firstOrFail();

        Livewire::test(EditPhoto::class, ['record' => $photo->id])
            ->fillForm(['caption' => ['th' => 'คำบรรยายใหม่', 'en' => '', 'zh' => '']])
            ->call('save')
            ->assertHasNoFormErrors();

        $photo->refresh();
        $this->assertStringStartsWith('images/', $photo->path);
        $this->assertSame('คำบรรยายใหม่', $photo->caption);
    }

    public function test_owner_adds_many_photos_at_once(): void
    {
        $this->actingAs($this->owner);
        $topic = PhotoTopic::create(['name' => ['th' => 'ยามเย็น'], 'sort_order' => 1]);
        $before = Photo::count();

        Livewire::test(ListPhotos::class)
            ->callAction('uploadMany', [
                'paths' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg'), UploadedFile::fake()->image('c.jpg')],
                'photo_topic_id' => $topic->id,
            ])
            ->assertHasNoActionErrors();

        $this->assertSame($before + 3, Photo::count());
        $this->assertSame(3, Photo::where('photo_topic_id', $topic->id)->count());
    }

    public function test_deleting_a_topic_keeps_its_photos(): void
    {
        $this->actingAs($this->owner);
        $topic = PhotoTopic::create(['name' => ['th' => 'ยามเช้า'], 'sort_order' => 1]);
        $photo = Photo::create(['path' => 'gallery/x.jpg', 'photo_topic_id' => $topic->id]);

        Livewire::test(ListPhotoTopics::class)->callTableAction('delete', $topic);

        $this->assertModelMissing($topic);
        $this->assertNull($photo->refresh()->photo_topic_id);
    }
}
