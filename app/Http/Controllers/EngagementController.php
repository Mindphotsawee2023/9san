<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseDocument;
use App\Models\CourseLike;
use App\Models\ShowcaseApp;
use App\Models\ShowcaseAppLike;
use App\Models\Story;
use App\Models\StoryLike;
use App\Support\VisitCounter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Shares and likes from the share bar and like button, and counted course-document links. */
class EngagementController extends Controller
{
    /** Ways to share that are counted separately; anything else (an old page) counts as "other". */
    public const SHARE_CHANNELS = ['native', 'line', 'facebook', 'copy'];

    /** The same visitor sharing the same item on the same channel again within this time counts once. */
    public const SHARE_REPEAT_SECONDS = 300;

    /**
     * The share bar or a card reports a share (phone share sheet, LINE, Facebook or copy link).
     * No CSRF token is needed (bootstrap/app.php): it can only add a share, a visitor counts once
     * per channel per 5 minutes, and the route is rate-limited; a page left open past the session
     * still counts.
     */
    public function share(Request $request, string $type, int $id): JsonResponse
    {
        $model = match ($type) {
            'story' => Story::visible()->whereKey($id)->first(),
            'course' => Course::where('is_published', true)->whereKey($id)->first(),
            default => null,
        };
        abort_unless($model, 404);

        $channel = (string) $request->input('channel', '');
        if (! in_array($channel, self::SHARE_CHANNELS, true)) {
            $channel = 'other';
        }
        $counted = VisitCounter::onceWithin($request, $model, 'share_count', $channel, self::SHARE_REPEAT_SECONDS);

        return response()->json(['count' => (int) $model->share_count, 'counted' => $counted]);
    }

    /** Like or unlike a course; one like per visitor (anonymous cookie). */
    public function like(Request $request, Course $course): JsonResponse|RedirectResponse
    {
        abort_unless($course->is_published, 404);

        return $this->toggleLike($request, $course, CourseLike::class, 'course_id', route('courses.show', $course).'#course-like');
    }

    /** Like or unlike a story; one like per visitor (anonymous cookie). */
    public function likeStory(Request $request, Story $story): JsonResponse|RedirectResponse
    {
        abort_unless(Story::visible()->whereKey($story->id)->exists(), 404);

        return $this->toggleLike($request, $story, StoryLike::class, 'story_id', route('stories.show', $story).'#story-like');
    }

    /** Like or unlike a service (Our Services); one like per visitor (anonymous cookie). */
    public function likeApp(Request $request, ShowcaseApp $showcaseApp): JsonResponse|RedirectResponse
    {
        abort_unless($showcaseApp->is_published, 404);

        return $this->toggleLike($request, $showcaseApp, ShowcaseAppLike::class, 'showcase_app_id', route('apps.show', $showcaseApp).'#app-like');
    }

    /**
     * Adds the visitor's like, or takes it away when it is already there, then recounts.
     *
     * @param  class-string<Model>  $likeClass
     */
    private function toggleLike(Request $request, Model $model, string $likeClass, string $key, string $back): JsonResponse|RedirectResponse
    {
        $id = (string) $request->cookie(VisitCounter::VISITOR_COOKIE, '');
        if (! VisitCounter::visitorHash($request)) {
            $id = VisitCounter::newVisitorId();
            $request->cookies->set(VisitCounter::VISITOR_COOKIE, $id);
        }
        $visitor = hash('sha256', $id);

        $liked = DB::transaction(function () use ($model, $likeClass, $key, $visitor) {
            $deleted = $likeClass::where($key, $model->getKey())->where('visitor', $visitor)->delete();
            if (! $deleted) {
                try {
                    $likeClass::create([$key => $model->getKey(), 'visitor' => $visitor]);
                } catch (UniqueConstraintViolationException) {
                    // A double tap raced us; the like is there.
                }
            }
            // Recounted from the rows, so the number can never drift.
            $model->newQuery()->whereKey($model->getKey())->toBase()
                ->update(['like_count' => $likeClass::where($key, $model->getKey())->count()]);

            return ! $deleted;
        });

        Cookie::queue(VisitCounter::VISITOR_COOKIE, $id, 60 * 24 * 730, null, null, null, true, false, 'lax');
        $count = (int) $model->newQuery()->whereKey($model->getKey())->value('like_count');

        if ($request->expectsJson()) {
            return response()->json(['liked' => $liked, 'count' => $count]);
        }

        return redirect()->to($back);
    }

    /** Open a course document in the browser, counting the view. */
    public function openDocument(Request $request, Course $course, CourseDocument $document): RedirectResponse
    {
        $this->authorizeDocument($course, $document);
        VisitCounter::once($request, $document, 'view_count');

        return redirect()->away(media_url($document->file_path));
    }

    /** Download a course document under its display name, counting the download. */
    public function downloadDocument(Request $request, Course $course, CourseDocument $document): StreamedResponse
    {
        $this->authorizeDocument($course, $document);
        abort_unless(Storage::disk('public')->exists($document->file_path), 404);
        VisitCounter::once($request, $document, 'download_count');

        $name = preg_replace('/[\x00-\x1F\x7F\\\\\/:*?"<>|]+/u', '', $document->displayName());
        $name = trim((string) $name, ' .') ?: 'document';
        if (! str_ends_with(mb_strtolower($name), '.pdf')) {
            $name .= '.pdf';
        }

        return Storage::disk('public')->download($document->file_path, $name, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function authorizeDocument(Course $course, CourseDocument $document): void
    {
        abort_unless($course->is_published && $document->course_id === $course->id, 404);
    }
}
