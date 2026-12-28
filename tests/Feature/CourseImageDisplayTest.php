<?php

namespace Tests\Feature;

use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Models\Course;
use App\Models\User;
use Database\Seeders\DemoCourseSeeder;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** How a course cover sits in its card and page head: cropped around a chosen point, or whole. */
class CourseImageDisplayTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([StarterDataSeeder::class, DemoCourseSeeder::class]);
        $this->course = Course::where('slug', 'life-story-ai')->firstOrFail();
        $this->course->update(['image_path' => 'courses/poster.jpg']);
    }

    private function cardOf(string $html): string
    {
        $start = strpos($html, 'class="course-card-media');
        $this->assertNotFalse($start);

        return substr($html, $start, strpos($html, '</a>', $start) - $start);
    }

    private function heroOf(string $html): string
    {
        $start = strpos($html, 'class="course-hero-media');
        $this->assertNotFalse($start);

        return substr($html, $start, strpos($html, '</figure>', $start) - $start);
    }

    public function test_a_course_saved_before_this_change_shows_as_it_did(): void
    {
        $this->course->refresh();
        $this->assertSame('cover', $this->course->image_fit);
        $this->assertSame('c', $this->course->image_focus);

        $card = $this->cardOf($this->get('/courses')->assertOk()->getContent());
        $this->assertStringContainsString('object-position: 50% 50%', $card);
        $this->assertStringNotContainsString('is-whole', $card);
        $this->assertStringNotContainsString('course-cover-backdrop', $card);

        $hero = $this->heroOf($this->get('/courses/life-story-ai')->assertOk()->getContent());
        $this->assertStringContainsString('object-position: 50% 50%', $hero);
        $this->assertStringContainsString('fetchpriority="high"', $hero);
        $this->assertStringNotContainsString('course-cover-backdrop', $hero);
    }

    public function test_a_cropped_cover_keeps_the_chosen_point_in_view(): void
    {
        $this->course->update(['image_focus' => 'b']);

        $this->assertStringContainsString('object-position: 50% 100%', $this->cardOf($this->get('/courses')->getContent()));
        $this->assertStringContainsString('object-position: 50% 100%', $this->heroOf($this->get('/courses/life-story-ai')->getContent()));
    }

    public function test_a_whole_cover_shows_on_a_blurred_copy_in_card_and_page(): void
    {
        $this->course->update(['image_fit' => 'contain', 'image_focus' => 'b']);

        $card = $this->cardOf($this->get('/courses')->getContent());
        $this->assertStringContainsString('course-card-media is-whole', $card);
        $this->assertStringContainsString('class="course-cover-backdrop"', $card);
        $this->assertStringContainsString('aria-hidden="true"', $card);
        $this->assertStringNotContainsString('object-position', $card, 'the focus point is not used for a whole picture');

        $hero = $this->heroOf($this->get('/courses/life-story-ai')->getContent());
        $this->assertStringContainsString('course-hero-media is-whole', $hero);
        $this->assertStringContainsString('class="course-cover-backdrop"', $hero);
        $this->assertStringContainsString('alt="'.e($this->course->title).'"', $hero);
    }

    public function test_owner_sets_how_the_cover_shows_and_bad_values_are_refused(): void
    {
        $this->actingAs(User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]));

        Livewire::test(EditCourse::class, ['record' => $this->course->id])
            ->assertFormSet(['image_fit' => 'cover', 'image_focus' => 'c'])
            ->assertFormFieldVisible('image_focus')
            ->fillForm(['image_fit' => 'cover', 'image_focus' => 'tr'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->course->refresh();
        $this->assertSame(['cover', 'tr'], [$this->course->image_fit, $this->course->image_focus]);

        // Whole picture hides the focus grid.
        Livewire::test(EditCourse::class, ['record' => $this->course->id])
            ->fillForm(['image_fit' => 'contain'])
            ->assertFormFieldHidden('image_focus')
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('contain', $this->course->fresh()->image_fit);

        // A value that is not on the list is refused and nothing changes.
        Livewire::test(EditCourse::class, ['record' => $this->course->id])
            ->fillForm(['image_fit' => 'cover', 'image_focus' => 'zz'])
            ->call('save')
            ->assertHasFormErrors(['image_focus']);
        Livewire::test(EditCourse::class, ['record' => $this->course->id])
            ->fillForm(['image_fit' => 'stretch'])
            ->call('save')
            ->assertHasFormErrors(['image_fit']);
        $this->course->refresh();
        $this->assertSame(['contain', 'tr'], [$this->course->image_fit, $this->course->image_focus]);
    }
}
