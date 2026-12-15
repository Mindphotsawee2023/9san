<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteProfileSettings;
use App\Filament\Resources\ShowcaseApps\Pages\EditShowcaseApp;
use App\Models\Setting;
use App\Models\ShowcaseApp;
use App\Models\User;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SiteProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(StarterDataSeeder::class);
        $this->owner = User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]);
    }

    public function test_header_offers_a_language_menu(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('data-lang-menu', false)
            ->assertSee('English')
            ->assertSee('中文')
            ->assertSee('?lang=en', false)
            ->assertSee('Moments along the way');
    }

    public function test_only_the_owner_opens_the_profile_page(): void
    {
        $staff = User::factory()->create(['username' => 'staff', 'role' => User::ROLE_STAFF, 'is_active' => true]);
        $this->actingAs($staff)->get('/admin/site-profile')->assertForbidden();
        $this->actingAs($this->owner)->get('/admin/site-profile')->assertOk()->assertSee('โปรไฟล์เว็บไซต์');
    }

    public function test_owner_changes_name_logo_and_switches_a_language_off(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(SiteProfileSettings::class)
            ->fillForm([
                'name' => 'Garden Days',
                'tagline' => 'SLOW LIVING',
                'logo' => UploadedFile::fake()->image('logo.png', 300, 300),
                'locales' => ['en'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $profile = Setting::get('site', 'profile');
        $this->assertSame('Garden Days', $profile['name']);
        $this->assertSame(['zh'], $profile['disabled_locales']);
        $this->assertStringStartsWith('site/', $profile['logo']);
        Storage::disk('public')->assertExists($profile['logo']);

        auth()->logout();
        $this->get('/')->assertOk()
            ->assertSee('Garden Days')
            ->assertSee('SLOW LIVING')
            ->assertSee('storage/'.$profile['logo'], false)
            ->assertSee('English')
            ->assertDontSee('?lang=zh', false);

        // A switched-off language falls back to Thai.
        $this->get('/?lang=zh')->assertOk()->assertSee('<html lang="th"', false);
        $this->get('/?lang=en')->assertOk()->assertSee('<html lang="en"', false);
    }

    public function test_with_only_thai_the_language_menu_is_hidden(): void
    {
        Setting::put('site', 'profile', ['disabled_locales' => ['en', 'zh']]);

        $this->get('/')->assertOk()->assertDontSee('data-lang-menu', false);
    }

    public function test_hidden_languages_are_kept_when_saving_in_admin(): void
    {
        $this->actingAs($this->owner);
        $app = ShowcaseApp::create(['title' => ['th' => 'แอปไทย', 'en' => 'Thai App', 'zh' => '泰国应用'], 'is_published' => true]);
        Setting::put('site', 'profile', ['disabled_locales' => ['zh']]);

        Livewire::test(EditShowcaseApp::class, ['record' => $app->getRouteKey()])
            ->assertFormFieldIsVisible('title.en')
            ->assertFormFieldIsHidden('title.zh')
            ->fillForm(['title' => ['th' => 'แอปไทยใหม่', 'en' => 'New Thai App']])
            ->call('save')
            ->assertHasNoFormErrors();

        $app->refresh();
        $this->assertSame('แอปไทยใหม่', $app->getTranslation('title', 'th'));
        $this->assertSame('New Thai App', $app->getTranslation('title', 'en'));
        $this->assertSame('泰国应用', $app->getTranslation('title', 'zh', false), 'text in a hidden language must survive a save');
    }
}
