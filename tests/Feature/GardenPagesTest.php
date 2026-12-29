<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\Setting;
use App\Models\Story;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GardenPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StarterDataSeeder::class);
    }

    // ---------------------------------------------------------- gallery

    public function test_gallery_shows_seeded_photos_with_area_filters(): void
    {
        $this->get('/gallery')
            ->assertOk()
            ->assertSee('ศาลากลางน้ำ · ภายนอก')
            ->assertSee('images/pavilion-inside.jpg', false)
            ->assertSee('data-filter="other"', false)
            ->assertSee('Water Moments');
    }

    public function test_gallery_follows_language(): void
    {
        $this->get('/gallery?lang=en')->assertOk()->assertSee('Pond pavilion · outside');
    }

    // ---------------------------------------------------------- stories

    public function test_stories_page_shows_empty_state(): void
    {
        $this->get('/stories')->assertOk()->assertSee('สมุดบันทึกของสวนกำลังรอเรื่องราวแรกจากเจ้าของสวน');
    }

    public function test_only_published_stories_that_have_reached_their_date_are_public(): void
    {
        $live = Story::create(['title' => ['th' => 'วันฝนแรก'], 'body' => ['th' => "ย่อหน้าแรก\n\nย่อหน้าที่สอง"], 'is_published' => true, 'publish_date' => today()->subDay()]);
        $draft = Story::create(['title' => ['th' => 'ร่างที่ยังไม่เผยแพร่'], 'body' => ['th' => 'ร่าง'], 'is_published' => false]);
        $later = Story::create(['title' => ['th' => 'เรื่องของสัปดาห์หน้า'], 'body' => ['th' => 'รอก่อน'], 'is_published' => true, 'publish_date' => today()->addWeek()]);

        $this->get('/stories')
            ->assertOk()
            ->assertSee('วันฝนแรก')
            ->assertDontSee('ร่างที่ยังไม่เผยแพร่')
            ->assertDontSee('เรื่องของสัปดาห์หน้า');

        $this->get("/stories/{$live->id}")
            ->assertOk()
            ->assertSee('<p>ย่อหน้าแรก</p>', false)
            ->assertSee('<p>ย่อหน้าที่สอง</p>', false);

        $this->get("/stories/{$draft->id}")->assertNotFound();
        $this->get("/stories/{$later->id}")->assertNotFound();
    }

    public function test_story_body_is_escaped_and_marked_when_only_in_thai(): void
    {
        $story = Story::create(['title' => ['th' => 'ทดสอบ'], 'body' => ['th' => '<script>alert(1)</script>'], 'is_published' => true]);

        $this->get("/stories/{$story->id}?lang=en")
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('This story is only available in Thai for now.');
    }

    public function test_story_pager_links_neighbours(): void
    {
        $old = Story::create(['title' => ['th' => 'เรื่องเก่า'], 'body' => ['th' => 'ก'], 'is_published' => true, 'publish_date' => today()->subDays(5)]);
        $mid = Story::create(['title' => ['th' => 'เรื่องกลาง'], 'body' => ['th' => 'ข'], 'is_published' => true, 'publish_date' => today()->subDays(3)]);
        $new = Story::create(['title' => ['th' => 'เรื่องใหม่'], 'body' => ['th' => 'ค'], 'is_published' => true, 'publish_date' => today()]);

        $this->get("/stories/{$mid->id}")
            ->assertOk()
            ->assertSee(route('stories.show', $old), false)
            ->assertSee(route('stories.show', $new), false);
    }

    /** Stories "เรื่อง 01".."เรื่อง N", newest first (01 is the newest). */
    private function makeStories(int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            Story::create([
                'title' => ['th' => sprintf('เรื่อง %02d', $i), 'en' => sprintf('Story %02d', $i)],
                'body' => ['th' => $i === 7 ? 'วันที่ฝนตกหนักในสวนมะม่วง' : 'วันธรรมดาในสวน'],
                'is_published' => true,
                'publish_date' => today()->subDays($i),
            ]);
        }
    }

    public function test_stories_are_same_sized_cards_a_page_at_a_time(): void
    {
        $this->makeStories(12);

        $page = $this->get('/stories')->assertOk();
        $html = $page->getContent();
        // No large first card any more; 10 per page by default, 3 per row.
        $this->assertStringNotContainsString('is-latest', $html);
        $this->assertSame(10, substr_count($html, '<article class="story-card">'));
        $page->assertSee('--story-cols: 3', false)
            ->assertSee('12 เรื่อง')
            ->assertSee('เรื่อง 01')->assertSee('เรื่อง 10')->assertDontSee('เรื่อง 11')
            ->assertSee('aria-current="page">1</span>', false)
            ->assertSee(route('stories').'?page=2', false)
            ->assertSee('หน้า 1 จาก 2');

        $this->get('/stories?page=2')->assertOk()
            ->assertSee('เรื่อง 11')->assertSee('เรื่อง 12')->assertDontSee('เรื่อง 10');
        // A page past the end shows the last one.
        $this->get('/stories?page=99')->assertOk()->assertSee('เรื่อง 12');
    }

    public function test_one_page_of_stories_has_no_page_links(): void
    {
        $this->makeStories(3);

        $this->get('/stories')->assertOk()->assertSee('3 เรื่อง')->assertDontSee('story-pages', false);
    }

    public function test_stories_search_finds_text_in_title_or_body_and_keeps_it_in_page_links(): void
    {
        $this->makeStories(12);
        Story::create(['title' => ['th' => 'ฝนตกในร่างที่ยังไม่เผยแพร่'], 'body' => ['th' => 'ร่าง'], 'is_published' => false]);

        // Body text, without a page reload: the cards come back as HTML with the count.
        $this->getJson('/stories?partial=1&q=ฝนตก')->assertOk()
            ->assertJson(['count' => 'พบ 1 เรื่อง'])
            ->assertJsonPath('html', fn (string $html) => str_contains($html, 'เรื่อง 07') && ! str_contains($html, 'เรื่อง 01') && ! str_contains($html, 'ร่างที่ยังไม่เผยแพร่'));

        // Title, any case, in the visitor's language; page links keep the search.
        Setting::put('pages', 'stories', ['per_row' => 4, 'per_page' => 5]);
        $this->get('/stories?q=STORY&lang=en')->assertOk()
            ->assertSee('Found 12 stories')
            ->assertSee('--story-cols: 4', false)
            ->assertSee(e(route('stories').'?q=STORY&page=2'), false);

        // Without JavaScript the whole page renders the result.
        $this->get('/stories?q=ไม่มีคำนี้แน่นอน&lang=th')->assertOk()
            ->assertSee('ไม่พบเรื่องที่ตรงกับ “ไม่มีคำนี้แน่นอน”')
            ->assertSee('value="ไม่มีคำนี้แน่นอน"', false)
            ->assertSee('พบ 0 เรื่อง');
    }

    public function test_stories_search_is_rate_limited(): void
    {
        $this->makeStories(1);
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/stories?partial=1&q=a'.$i)->assertOk();
        }
        $this->getJson('/stories?partial=1&q=again')->assertStatus(429);
    }

    // ---------------------------------------------------------- contact

    public function test_contact_page_without_details_shows_empty_states_and_open_days(): void
    {
        $this->get('/contact')
            ->assertOk()
            ->assertSee('เจ้าของสวนยังไม่ได้ระบุเส้นทาง')
            ->assertSee('ยังไม่ได้ระบุข้อมูลติดต่อสาธารณะ')
            ->assertSee('พฤหัสบดี')
            ->assertSee('เวลา 09:00–16:00 น.');
    }

    public function test_contact_page_shows_owner_details_and_drops_unsafe_links(): void
    {
        Setting::put('pages', 'contact', [
            'map_url' => 'https://maps.app.goo.gl/example',
            'line_url' => 'javascript:alert(1)',
            'line_id' => '@moments',
            'phone' => '081-234-5678',
            'route' => ['th' => "ออกจากถนนใหญ่\n\nเลี้ยวซ้ายที่ต้นไผ่"],
        ]);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('https://maps.app.goo.gl/example', false)
            ->assertDontSee('javascript:alert(1)', false)
            ->assertSee('tel:0812345678', false)
            ->assertSee('@moments')
            ->assertSee('class="line-logo"', false)
            ->assertSee('<p>เลี้ยวซ้ายที่ต้นไผ่</p>', false);
    }

    // ---------------------------------------------------------- feedback

    private function feedbackPayload(array $overrides = []): array
    {
        return array_merge([
            'visit_status' => 'considering',
            'topic' => 'atmosphere',
            'rating' => '5',
            'message' => 'อยากให้มีมุมอ่านหนังสือเพิ่มอีกสักมุม',
            'name' => 'ฝน',
            'consent' => '1',
        ], $overrides);
    }

    public function test_feedback_is_saved_and_thanks_is_shown(): void
    {
        $this->post('/feedback', $this->feedbackPayload())
            ->assertRedirect(route('feedback'));

        $this->assertDatabaseHas('feedback', [
            'visit_status' => 'considering',
            'topic' => 'atmosphere',
            'rating' => 5,
            'name' => 'ฝน',
        ]);

        $this->followingRedirects()
            ->post('/feedback', $this->feedbackPayload(['rating' => '', 'name' => '']))
            ->assertSee('ขอบคุณสำหรับคำแนะนำ');

        $this->assertNull(Feedback::latest('id')->first()->rating);
    }

    public function test_feedback_rejects_bad_input_and_bots(): void
    {
        $this->post('/feedback', $this->feedbackPayload(['message' => 'สั้น', 'topic' => 'x', 'rating' => '9']))
            ->assertSessionHasErrors(['message', 'topic', 'rating']);

        $this->post('/feedback', $this->feedbackPayload(['consent' => null]))
            ->assertSessionHasErrors('consent');

        $this->post('/feedback', $this->feedbackPayload(['website' => 'http://spam.example']))
            ->assertSessionHasErrors('website');

        $this->assertSame(0, Feedback::count());
    }
}
