<?php

namespace Tests\Feature;

use App\Filament\Resources\Areas\Pages\EditArea;
use App\Models\Area;
use App\Models\User;
use Database\Seeders\StarterDataSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Admin: the thumbnail row and "make main photo". Booking page: the "more photos" viewer. */
class AreaPhotoGalleryTest extends TestCase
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

    /** @return list<string> paths, saved in this order */
    private function givePhotos(Area $area, array $names): array
    {
        $paths = [];
        foreach ($names as $i => $name) {
            $path = 'areas/zz-'.$name.'.jpg';
            Storage::disk('public')->put($path, 'x');
            $area->images()->create(['path' => $path, 'sort_order' => $i]);
            $paths[] = $path;
        }

        return $paths;
    }

    private function itemOf(string $html, Area $area): string
    {
        $start = strpos($html, 'data-area-card="'.$area->id.'"');
        $this->assertNotFalse($start);
        $end = strpos($html, 'data-area-card=', $start + 1);

        return substr($html, $start, ($end === false ? strpos($html, '</section>', $start) : $end) - $start);
    }

    private function makeMain(string $item): TestAction
    {
        return TestAction::make('makeMain')->schemaComponent('images')->arguments(['item' => $item]);
    }

    public function test_the_admin_form_shows_every_photo_as_a_thumbnail_in_order(): void
    {
        [$a, $b, $c] = $this->givePhotos($this->area, ['a', 'b', 'c']);
        $this->actingAs($this->owner);

        $page = Livewire::test(EditArea::class, ['record' => $this->area->getRouteKey()])
            ->assertSee('data-area-gallery', false)
            ->assertSee('รูปทั้งหมด 3/8')
            ->assertSee('★ หลัก')
            ->assertSee('data-area-gallery-add', false)
            ->assertSee('รูปที่ 2')
            ->assertSee('รูปที่ 3');

        $html = $page->html();
        $positions = array_map(fn ($path) => strpos($html, media_url($path)), [$a, $b, $c]);
        $this->assertSame($positions, array_values(array_filter($positions)), 'every photo is listed');
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions, 'thumbnails keep the photo order');
    }

    public function test_the_add_tile_goes_away_at_the_limit(): void
    {
        $this->givePhotos($this->area, ['1', '2', '3', '4', '5', '6', '7', '8']);
        $this->actingAs($this->owner);

        Livewire::test(EditArea::class, ['record' => $this->area->getRouteKey()])
            ->assertSee('รูปทั้งหมด 8/8')
            ->assertDontSee('data-area-gallery-add', false);
    }

    public function test_owner_makes_another_photo_the_main_one(): void
    {
        [$a, $b, $c] = $this->givePhotos($this->area, ['a', 'b', 'c']);
        $this->actingAs($this->owner);

        $page = Livewire::test(EditArea::class, ['record' => $this->area->getRouteKey()]);
        $keys = array_keys($page->get('data.images'));

        $page->assertActionHidden($this->makeMain($keys[0]))
            ->assertActionVisible($this->makeMain($keys[2]))
            ->callAction($this->makeMain($keys[2]));

        $this->assertSame([$keys[2], $keys[0], $keys[1]], array_keys($page->get('data.images')));
        // The settings stay with the photo that moved.
        $this->assertSame($c, array_values(array_values($page->get('data.images'))[0]['path'])[0]);

        $page->call('save')->assertHasNoFormErrors();
        $this->assertSame([$c, $a, $b], $this->area->images()->pluck('path')->all());

        // The booking card now shows that photo.
        $html = $this->get('/reserve')->assertOk()->getContent();
        $item = $this->itemOf($html, $this->area);
        $card = substr($item, 0, strpos($item, 'class="area-body"')); // the photo frame
        $this->assertStringContainsString(media_url($c), $card);
        $this->assertStringNotContainsString(media_url($a), $card);
    }

    public function test_nothing_moves_for_an_unknown_photo(): void
    {
        $this->givePhotos($this->area, ['a', 'b']);
        $this->actingAs($this->owner);

        $page = Livewire::test(EditArea::class, ['record' => $this->area->getRouteKey()]);
        $keys = array_keys($page->get('data.images'));
        $page->callAction($this->makeMain('record-999999'));
        $this->assertSame($keys, array_keys($page->get('data.images')));
    }

    public function test_more_photos_button_only_for_areas_with_several_photos(): void
    {
        $areas = Area::where('is_active', true)->orderBy('sort_order')->take(2)->get();
        [$many, $one] = [$areas[0], $areas[1]];
        $paths = $this->givePhotos($many, ['m1', 'm2', 'm3']);
        $this->givePhotos($one, ['solo']);

        $html = $this->get('/reserve')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'data-area-photos-dialog'));

        $item = $this->itemOf($html, $many);
        $this->assertStringContainsString('data-area-photos', $item);
        // The label is an empty layer over the card: the button is not inside it, so it never picks the area.
        $this->assertMatchesRegularExpression('/<label class="area-hit" for="area-'.$many->id.'"[^>]*><\/label>/', $item);
        $this->assertStringContainsString('aria-labelledby="area-'.$many->id.'-name"', $item);
        // Option A: in the bottom row, after the capacity and right before the status chip.
        $button = strpos($item, 'class="area-photos-btn"');
        $this->assertGreaterThan(strpos($item, 'class="area-capacity"'), $button);
        $this->assertLessThan(strpos($item, 'class="status-chip"'), $button);
        $this->assertStringContainsString(e(json_encode(array_map(media_url(...), $paths))), $item);
        $this->assertMatchesRegularExpression('/<\/svg>\s*3 รูป\s*<\/button>/', $item);
        $this->assertStringContainsString('ดูรูป '.e($many->name).' ทั้งหมด 3 รูป', $item);

        $this->assertStringNotContainsString('area-photos-btn', $this->itemOf($html, $one));
    }

    public function test_no_viewer_when_no_area_has_more_than_one_photo(): void
    {
        $this->givePhotos($this->area, ['solo']);

        $html = $this->get('/reserve')->assertOk()->getContent();
        $this->assertStringNotContainsString('data-area-photos-dialog', $html);
        $this->assertStringNotContainsString('area-photos-btn', $html);
    }

    public function test_the_button_and_viewer_are_translated(): void
    {
        $this->givePhotos($this->area, ['a', 'b']);

        $html = $this->withSession(['locale' => 'en'])->get('/reserve')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<\/svg>\s*2 photos\s*<\/button>/', $html);
        $this->assertStringContainsString('See all 2 photos of', $html);
        $this->assertStringContainsString('Show photo :index', $html);
        $this->assertStringContainsString('Photo :index of :total', $html);
    }
}
