<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseDocument;
use App\Models\CourseLike;
use App\Models\CourseRegistration;
use App\Models\Story;
use App\Models\StoryLike;
use App\Models\User;
use App\Support\VisitCounter;
use Database\Seeders\DemoCourseSeeder;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Readers, shares and likes on stories and courses, and counted course-document links. */
class EngagementTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private Story $story;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2027-01-06 08:00', 'Asia/Bangkok'));
        $this->seed([StarterDataSeeder::class, DemoCourseSeeder::class]);
        $this->course = Course::where('slug', 'life-story-ai')->firstOrFail();
        $this->story = Story::create([
            'title' => ['th' => 'เรื่องทดสอบสถิติ'],
            'body' => ['th' => 'เนื้อเรื่อง'],
            'is_published' => true,
            'publish_date' => today()->subDay(),
        ]);
    }

    private function updatedAtOf(Course|Story $model): string
    {
        return (string) $model->fresh()->updated_at;
    }

    public function test_a_story_counts_each_reader_once_and_skips_staff_and_bots(): void
    {
        $before = $this->updatedAtOf($this->story);

        $this->get("/stories/{$this->story->id}")->assertOk()->assertSee('1 ผู้อ่าน');
        $this->get("/stories/{$this->story->id}")->assertOk();
        $this->assertSame(1, $this->story->fresh()->view_count);
        $this->assertSame($before, $this->updatedAtOf($this->story), 'counting does not touch updated_at');

        // A new visitor (new session) is counted; a crawler and signed-in staff are not.
        $this->flushSession();
        $this->get("/stories/{$this->story->id}");
        $this->flushSession();
        $this->withHeader('User-Agent', 'Googlebot/2.1')->get("/stories/{$this->story->id}");
        $this->flushSession();
        $this->actingAs(User::factory()->create(['is_active' => true]))->get("/stories/{$this->story->id}");
        $this->assertSame(2, $this->story->fresh()->view_count);
    }

    public function test_story_cards_and_page_show_readers_and_shares_with_share_buttons(): void
    {
        $this->story->forceFill(['view_count' => 1284, 'share_count' => 37])->saveQuietly();

        $this->get('/stories')->assertOk()->assertSeeInOrder(['1,284', 'ผู้อ่าน', '37', 'แชร์']);

        $page = $this->get("/stories/{$this->story->id}")->assertOk();
        $page->assertSee('1,285 ผู้อ่าน')->assertSee('37 แชร์')
            ->assertSee('social-plugins.line.me/lineit/share?url='.rawurlencode(route('stories.show', $this->story)), false)
            ->assertSee('facebook.com/sharer/sharer.php?u=', false)
            ->assertSee('data-share-via="line"', false)->assertSee('data-share-via="facebook"', false)
            ->assertSee(route('share', ['type' => 'story', 'id' => $this->story->id]), false);
    }

    public function test_a_share_counts_once_per_channel_within_five_minutes(): void
    {
        $url = route('share', ['type' => 'story', 'id' => $this->story->id]);

        // Same channel again right away: once.
        $this->postJson($url, ['channel' => 'line'])->assertOk()->assertJson(['count' => 1, 'counted' => true]);
        $this->postJson($url, ['channel' => 'line'])->assertOk()->assertJson(['count' => 1, 'counted' => false]);

        // Another channel counts on its own.
        $this->postJson($url, ['channel' => 'facebook'])->assertJson(['count' => 2, 'counted' => true]);
        $this->postJson($url, ['channel' => 'copy'])->assertJson(['count' => 3]);
        $this->postJson($url, ['channel' => 'native'])->assertJson(['count' => 4]);

        // Still inside 5 minutes: no; at 5 minutes: yes.
        $this->travel(299)->seconds();
        $this->postJson($url, ['channel' => 'line'])->assertJson(['count' => 4, 'counted' => false]);
        $this->travel(1)->seconds();
        $this->postJson($url, ['channel' => 'line'])->assertJson(['count' => 5, 'counted' => true]);

        // A page from before this change (no channel) or an unknown one counts as "other".
        $this->postJson($url)->assertJson(['count' => 6]);
        $this->postJson($url, ['channel' => 'tiktok'])->assertJson(['count' => 6, 'counted' => false]);

        // Another visitor (new session) is counted on the same channel.
        $this->flushSession();
        $this->postJson($url, ['channel' => 'line'])->assertJson(['count' => 7]);
        $this->assertSame(7, $this->story->fresh()->share_count);

        // Each item has its own count.
        $this->postJson(route('share', ['type' => 'course', 'id' => $this->course->id]), ['channel' => 'line'])->assertJson(['count' => 1]);
        $this->assertSame(1, $this->course->fresh()->share_count);
    }

    public function test_shares_skip_staff_and_bots_and_keep_updated_at(): void
    {
        $url = route('share', ['type' => 'story', 'id' => $this->story->id]);
        $before = $this->updatedAtOf($this->story);

        $this->withHeader('User-Agent', 'facebookexternalhit/1.1')->postJson($url, ['channel' => 'line'])->assertJson(['count' => 0, 'counted' => false]);
        $this->flushSession();
        $this->actingAs(User::factory()->create(['is_active' => true]))->postJson($url, ['channel' => 'line'])->assertJson(['count' => 0, 'counted' => false]);

        $this->assertSame(0, $this->story->fresh()->share_count);
        $this->assertSame($before, $this->updatedAtOf($this->story));
    }

    public function test_share_reports_need_no_csrf_token_but_other_posts_do(): void
    {
        // The test runner turns CSRF checks off, so run the real check with that switch off.
        $middleware = new class(app(), app('encrypter')) extends ValidateCsrfToken
        {
            protected function runningUnitTests()
            {
                return false;
            }
        };
        $request = function (string $path) {
            $request = Request::create($path, 'POST');
            $request->setLaravelSession(app('session')->driver());

            return $request;
        };

        $response = $middleware->handle($request("/share/story/{$this->story->id}"), fn () => response('ok'));
        $this->assertSame('ok', $response->getContent());

        $this->expectException(TokenMismatchException::class);
        $middleware->handle($request("/stories/{$this->story->id}/like"), fn () => response('ok'));
    }

    public function test_drafts_cannot_be_shared(): void
    {
        $this->story->update(['is_published' => false]);
        $this->course->update(['is_published' => false]);

        $this->postJson(route('share', ['type' => 'story', 'id' => $this->story->id]))->assertNotFound();
        $this->postJson(route('share', ['type' => 'course', 'id' => $this->course->id]))->assertNotFound();
        $this->postJson('/share/user/1')->assertNotFound();
        $this->assertSame(0, $this->story->fresh()->share_count);
    }

    public function test_course_views_are_counted_and_shown_with_sign_up_numbers(): void
    {
        $session = $this->course->sessions()->orderBy('date')->firstOrFail();
        $base = ['course_id' => $this->course->id, 'phone' => '0812345678', 'payment_status' => 'not_required', 'consent_at' => now()];
        foreach (['pending', 'confirmed', 'completed', 'cancelled'] as $i => $status) {
            CourseRegistration::create($base + ['code' => "CB-T-$i", 'name' => "ผู้สมัคร $i", 'course_session_id' => $session->id, 'status' => $status]);
        }
        CourseRegistration::create($base + ['code' => 'CB-T-W1', 'name' => 'สนใจ 1', 'status' => 'waitlist']);
        CourseRegistration::create($base + ['code' => 'CB-T-W2', 'name' => 'สนใจ 2', 'status' => 'waitlist']);

        $page = $this->get('/courses/life-story-ai')->assertOk();
        $this->assertSame(1, $this->course->fresh()->view_count);
        $page->assertSee('สถิติคอร์ส')
            ->assertSeeInOrder(['ผู้เข้าดู', '1', 'ถูกใจ', '0', 'แชร์', '0', 'ผู้สมัคร', '3', 'แจ้งความสนใจ', '2'])
            ->assertSee('ถูกใจคอร์สนี้')
            ->assertSee(route('share', ['type' => 'course', 'id' => $this->course->id]), false)
            // No documents yet: no document group in the statistics.
            ->assertDontSee('<p class="stat-group">เอกสารรายละเอียดคอร์ส</p>', false);

        // Cards on the list page: views, likes, shares, sign-ups (cancelled and interest left out).
        $this->get('/courses')->assertOk()->assertSeeInOrder(['<b>1</b> ผู้เข้าดู', '<b>0</b> ถูกใจ', '<b data-card-share>0</b> แชร์', '<b>3</b> ผู้สมัคร'], false);
    }

    public function test_a_visitor_likes_and_unlikes_a_course(): void
    {
        $like = route('courses.like', $this->course);

        $first = $this->postJson($like)->assertOk()->assertJson(['liked' => true, 'count' => 1]);
        $cookie = $first->getCookie(VisitCounter::VISITOR_COOKIE);
        $this->assertNotNull($cookie, 'a visitor id cookie is set');
        $id = $cookie->getValue();

        // Same visitor again: unlike.
        $this->withCredentials()->withCookie(VisitCounter::VISITOR_COOKIE, $id)->postJson($like)->assertJson(['liked' => false, 'count' => 0]);
        $this->withCredentials()->withCookie(VisitCounter::VISITOR_COOKIE, $id)->postJson($like)->assertJson(['liked' => true, 'count' => 1]);

        // Another visitor adds a second like.
        $this->withCredentials()->withCookie(VisitCounter::VISITOR_COOKIE, str_repeat('b', 32))->postJson($like)->assertJson(['liked' => true, 'count' => 2]);
        $this->assertSame(2, $this->course->fresh()->like_count);
        $this->assertSame(2, CourseLike::count());
        $this->assertNotContains($id, CourseLike::pluck('visitor')->all(), 'only a hash of the id is stored');

        // The page shows the visitor's own like.
        $this->withCookie(VisitCounter::VISITOR_COOKIE, $id)->get('/courses/life-story-ai')
            ->assertSee('aria-pressed="true"', false)->assertSee('ถูกใจแล้ว')->assertSee('2 คนถูกใจคอร์สนี้');
        $this->withCookie(VisitCounter::VISITOR_COOKIE, str_repeat('c', 32))->get('/courses/life-story-ai')
            ->assertSee('aria-pressed="false"', false);
    }

    public function test_the_like_form_works_without_javascript_and_not_on_drafts(): void
    {
        $this->post(route('courses.like', $this->course))->assertRedirect(route('courses.show', $this->course).'#course-like');
        $this->assertSame(1, $this->course->fresh()->like_count);

        $this->course->update(['is_published' => false]);
        $this->postJson(route('courses.like', $this->course))->assertNotFound();
    }

    public function test_a_visitor_likes_and_unlikes_a_story(): void
    {
        $like = route('stories.like', $this->story);

        $first = $this->postJson($like)->assertOk()->assertJson(['liked' => true, 'count' => 1]);
        $id = $first->getCookie(VisitCounter::VISITOR_COOKIE)->getValue();

        $this->withCredentials()->withCookie(VisitCounter::VISITOR_COOKIE, $id)->postJson($like)->assertJson(['liked' => false, 'count' => 0]);
        $this->withCredentials()->withCookie(VisitCounter::VISITOR_COOKIE, $id)->postJson($like)->assertJson(['liked' => true, 'count' => 1]);
        $this->withCredentials()->withCookie(VisitCounter::VISITOR_COOKIE, str_repeat('d', 32))->postJson($like)->assertJson(['liked' => true, 'count' => 2]);
        $this->assertSame(2, $this->story->fresh()->like_count);
        $this->assertSame(2, StoryLike::count());
        $this->assertNotContains($id, StoryLike::pluck('visitor')->all(), 'only a hash of the id is stored');
        $this->assertSame(0, CourseLike::count(), 'story likes are kept apart from course likes');

        // The story page: the count in the head, the like block (pressed for this visitor) and a share bar at the end.
        $this->withCookie(VisitCounter::VISITOR_COOKIE, $id)->get("/stories/{$this->story->id}")->assertOk()
            ->assertSee('2 ถูกใจ')
            ->assertSee('ชอบเรื่องนี้ไหม')
            ->assertSee('aria-pressed="true"', false)->assertSee('ถูกใจแล้ว')->assertSee('2 คนถูกใจเรื่องนี้')
            ->assertSee('แชร์เรื่องนี้')
            ->assertSee('action="'.$like.'"', false);
        $this->withCookie(VisitCounter::VISITOR_COOKIE, str_repeat('e', 32))->get("/stories/{$this->story->id}")
            ->assertSee('aria-pressed="false"', false)->assertSee('ถูกใจเรื่องนี้');

        // The card on the stories page shows the likes between readers and shares.
        $this->get('/stories')->assertSeeInOrder(['ผู้อ่าน', '<b>2</b> ถูกใจ', 'แชร์'], false);
    }

    public function test_the_story_like_form_works_without_javascript_and_not_on_hidden_stories(): void
    {
        $this->post(route('stories.like', $this->story))->assertRedirect(route('stories.show', $this->story).'#story-like');
        $this->assertSame(1, $this->story->fresh()->like_count);

        $later = Story::create(['title' => ['th' => 'เรื่องที่ตั้งเวลาไว้'], 'body' => ['th' => 'x'], 'is_published' => true, 'publish_date' => today()->addDay()]);
        $this->postJson(route('stories.like', $later))->assertNotFound();
        $this->story->update(['is_published' => false]);
        $this->postJson(route('stories.like', $this->story))->assertNotFound();
        $this->postJson('/stories/999999/like')->assertNotFound();
    }

    public function test_cards_have_a_copy_link_button_that_reports_a_share(): void
    {
        $stories = $this->get('/stories')->assertOk();
        $stories->assertSee('data-copy-url="'.route('stories.show', $this->story).'"', false)
            ->assertSee('data-share-report="'.route('share', ['type' => 'story', 'id' => $this->story->id]).'"', false)
            ->assertSee('class="card-title"', false)
            ->assertSee('<div class="card-foot">', false);

        $courses = $this->get('/courses')->assertOk();
        $courses->assertSee('data-copy-url="'.route('courses.show', $this->course).'"', false)
            ->assertSee('data-share-report="'.route('share', ['type' => 'course', 'id' => $this->course->id]).'"', false)
            ->assertSeeInOrder(['<div class="card-foot">', 'card-stats', 'ดูรายละเอียดและสมัคร', 'data-copy-link'], false);

        // The search box swaps in the same cards, copy button included.
        $this->getJson('/stories?partial=1')->assertOk()->assertJsonPath('html', fn (string $html) => str_contains($html, 'data-copy-link'));

        // The share bar on the detail pages offers copy link too.
        $this->get('/courses/life-story-ai')->assertSee('data-share-copy', false)->assertSee('คัดลอกลิงก์');
    }

    public function test_course_documents_count_opens_and_downloads(): void
    {
        Storage::disk('public')->put('courses/documents/guide.pdf', '%PDF-1.4 test');
        $document = CourseDocument::create(['course_id' => $this->course->id, 'title' => ['th' => 'รายละเอียดหลักสูตร'], 'file_path' => 'courses/documents/guide.pdf', 'filename' => 'guide.pdf']);

        $page = $this->get('/courses/life-story-ai')->assertOk();
        $page->assertSee(route('courses.document', [$this->course, $document]), false)
            ->assertSee(route('courses.document.download', [$this->course, $document]), false)
            ->assertSee('เปิดดู 0 · ดาวน์โหลด 0')
            ->assertSee('<p class="stat-group">เอกสารรายละเอียดคอร์ส</p>', false);

        $this->get(route('courses.document', [$this->course, $document]))->assertRedirect(media_url('courses/documents/guide.pdf'));
        $this->get(route('courses.document', [$this->course, $document]));
        $download = $this->get(route('courses.document.download', [$this->course, $document]))->assertOk();
        $this->assertStringContainsString('attachment', (string) $download->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.pdf', (string) $download->headers->get('Content-Disposition'));

        $document->refresh();
        $this->assertSame(1, $document->view_count);
        $this->assertSame(1, $document->download_count);
        $this->get('/courses/life-story-ai')->assertSee('เปิดดู 1 · ดาวน์โหลด 1')->assertSeeInOrder(['stat-group', 'เปิดดู', '1', 'ดาวน์โหลด', '1'], false);

        // A document of another course, or of a hidden course, is not served.
        $other = Course::create(['title' => ['th' => 'คอร์สอื่น'], 'slug' => 'other', 'is_published' => true, 'price' => 0, 'hours' => 1]);
        $this->get(route('courses.document', [$other, $document]))->assertNotFound();
        $this->course->update(['is_published' => false]);
        $this->get(route('courses.document.download', [$this->course, $document]))->assertNotFound();
    }
}
