<?php

namespace Tests\Feature;

use App\Filament\Resources\Areas\AreaResource;
use App\Filament\Resources\Areas\Pages\CreateArea;
use App\Filament\Resources\Areas\Pages\EditArea;
use App\Models\Area;
use App\Models\AreaImage;
use App\Models\User;
use Database\Seeders\StarterDataSeeder;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** How each area photo sits in its booking card: cropped around a chosen point, or whole. */
class AreaImageDisplayTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Area $area;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(StarterDataSeeder::class);
        $this->owner = User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]);
        $this->area = Area::where('is_active', true)->orderBy('sort_order')->firstOrFail();
    }

    private function cardOf(string $html, Area $area): string
    {
        $start = strpos($html, 'name="area_id" value="'.$area->id.'"');
        $this->assertNotFalse($start);

        // Up to the photo itself: the card's body below may list every photo (the "N photos" button).
        return substr($html, $start, strpos($html, 'class="area-body"', $start) - $start);
    }

    public function test_the_nine_focus_points_map_to_css_positions(): void
    {
        $expected = [
            'tl' => '0% 0%', 't' => '50% 0%', 'tr' => '100% 0%',
            'l' => '0% 50%', 'c' => '50% 50%', 'r' => '100% 50%',
            'bl' => '0% 100%', 'b' => '50% 100%', 'br' => '100% 100%',
        ];
        foreach ($expected as $focus => $css) {
            $this->assertSame($css, AreaImage::positionOf($focus), $focus);
        }
        $this->assertSame(array_keys($expected), array_keys(AreaImage::FOCUSES));
        // Anything unknown, or nothing, is the centre.
        $this->assertSame('50% 50%', AreaImage::positionOf(null));
        $this->assertSame('50% 50%', AreaImage::positionOf('x'));
    }

    public function test_a_photo_saved_before_this_change_shows_as_it_did(): void
    {
        $image = $this->area->images()->create(['path' => 'areas/old.jpg', 'sort_order' => 0]);
        $image->refresh();
        $this->assertSame('cover', $image->fit);
        $this->assertSame('c', $image->focus);

        $card = $this->cardOf($this->get('/reserve')->assertOk()->getContent(), $this->area);
        $this->assertStringContainsString('object-position: 50% 50%', $card);
        $this->assertStringNotContainsString('is-whole', $card);
        $this->assertStringNotContainsString('area-media-backdrop', $card);
    }

    public function test_owner_sets_how_each_photo_shows_and_the_booking_card_follows(): void
    {
        Repeater::fake();
        $this->actingAs($this->owner);

        // New photo: cover / centre by default; whole hides the focus grid.
        Livewire::test(EditArea::class, ['record' => $this->area->getRouteKey()])
            ->fillForm(['images' => [
                ['path' => [UploadedFile::fake()->image('sign.jpg', 600, 900)], 'fit' => 'cover', 'focus' => 't'],
                ['path' => [UploadedFile::fake()->image('wide.jpg', 1200, 400)], 'fit' => 'contain', 'focus' => 'br'],
            ]])
            ->assertFormFieldVisible('images.0.focus')
            ->assertFormFieldHidden('images.1.focus')
            ->call('save')
            ->assertHasNoFormErrors();

        [$first, $second] = $this->area->images()->get()->all();
        $this->assertSame(['cover', 't'], [$first->fit, $first->focus]);
        $this->assertSame('contain', $second->fit);
        Storage::disk('public')->assertExists($first->path);

        $card = $this->cardOf($this->get('/reserve')->assertOk()->getContent(), $this->area);
        $this->assertStringContainsString('object-position: 50% 0%', $card);
        $this->assertStringContainsString(media_url($first->path), $card);
        $this->assertStringNotContainsString('area-media-backdrop', $card);

        // Drag the whole photo to the front: its own setting comes with it.
        $first->update(['sort_order' => 2]);
        $second->update(['sort_order' => 1]);
        $card = $this->cardOf($this->get('/reserve')->assertOk()->getContent(), $this->area);
        $this->assertStringContainsString('area-media is-whole', $card);
        $this->assertSame(2, substr_count($card, media_url($second->path)), 'photo and its blurred backdrop');
        $this->assertStringContainsString('area-media-backdrop', $card);
        $this->assertStringNotContainsString('object-position', $card);
        $this->assertStringNotContainsString(media_url($first->path), $card);
    }

    public function test_the_form_opens_on_the_saved_settings_with_a_preview(): void
    {
        Storage::disk('public')->put('areas/zz-preview.jpg', 'x');
        $this->area->images()->create(['path' => 'areas/zz-preview.jpg', 'fit' => 'cover', 'focus' => 'bl', 'sort_order' => 0]);
        $this->actingAs($this->owner);

        $page = Livewire::test(EditArea::class, ['record' => $this->area->getRouteKey()]);
        $images = array_values($page->get('data.images'));
        $this->assertSame(['cover', 'bl'], [$images[0]['fit'], $images[0]['focus']]);
        $page->assertSee('ตัวอย่างในหน้าจอง')
            ->assertSee('object-position:0% 100%', false)
            ->assertSee(media_url('areas/zz-preview.jpg'), false)
            ->assertSee('ภาพหลัก (แสดงในหน้าจอง)');

        $this->get(AreaResource::getUrl('edit', ['record' => $this->area]))->assertOk()->assertSee('จุดที่ให้เห็น');
    }

    public function test_bad_values_are_refused(): void
    {
        Repeater::fake();
        $this->actingAs($this->owner);

        Livewire::test(EditArea::class, ['record' => $this->area->getRouteKey()])
            ->fillForm(['images' => [['path' => [UploadedFile::fake()->image('a.jpg')], 'fit' => 'stretch', 'focus' => 'zz']]])
            ->call('save')
            ->assertHasFormErrors(['images.0.fit', 'images.0.focus']);
        $this->assertSame(0, $this->area->images()->count());
    }

    public function test_a_new_area_with_a_photo_gets_the_defaults(): void
    {
        Repeater::fake();
        $this->actingAs($this->owner);

        Livewire::test(CreateArea::class)
            ->fillForm([
                'code' => 'zz-new', 'capacity' => 2, 'is_active' => true,
                'name' => ['th' => 'พื้นที่ใหม่', 'en' => '', 'zh' => ''],
                'images' => [['path' => [UploadedFile::fake()->image('n.jpg')]]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $image = Area::where('code', 'zz-new')->firstOrFail()->images()->firstOrFail();
        $this->assertSame(['cover', 'c'], [$image->fit, $image->focus]);
    }
}
