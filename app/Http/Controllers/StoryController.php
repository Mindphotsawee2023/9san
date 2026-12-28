<?php

namespace App\Http\Controllers;

use App\Models\Story;
use App\Support\StoryDisplay;
use App\Support\VisitCounter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class StoryController extends Controller
{
    /**
     * Stories as same-sized cards, a page at a time, with a search over title, intro and
     * body in the visitor's language. The search box asks for ?partial=1 and swaps in the
     * results it gets back; without JavaScript the same address renders the whole page.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = trim(mb_substr((string) $request->query('q', ''), 0, 60));
        $display = StoryDisplay::settings();

        $all = Story::visible()->get();
        $found = $query === '' ? $all : $this->search($all, $query);

        $lastPage = max(1, (int) ceil($found->count() / $display['per_page']));
        $page = min(max(1, (int) $request->query('page', 1)), $lastPage);
        $stories = new LengthAwarePaginator(
            $found->forPage($page, $display['per_page'])->values(),
            $found->count(),
            $display['per_page'],
            $page,
            ['path' => route('stories'), 'query' => $query === '' ? [] : ['q' => $query]],
        );

        $data = [
            'stories' => $stories,
            'query' => $query,
            'perRow' => $display['per_row'],
            'countLabel' => $query === ''
                ? __(':count เรื่อง', ['count' => $stories->total()])
                : __('พบ :count เรื่อง', ['count' => $stories->total()]),
        ];

        if ($request->boolean('partial')) {
            return response()->json([
                'html' => view('pages.stories.results', $data)->render(),
                'count' => $data['countLabel'],
            ]);
        }

        return view('pages.stories.index', $data + ['hasStories' => $all->isNotEmpty()]);
    }

    public function show(Request $request, Story $story): View
    {
        $stories = Story::visible()->get(['id', 'title', 'publish_date', 'sort_order']);
        $position = $stories->search(fn (Story $s) => $s->is($story));

        // Drafts and stories scheduled for later are not public yet.
        abort_if($position === false, 404);
        VisitCounter::once($request, $story, 'view_count');
        $visitor = VisitCounter::visitorHash($request);

        return view('pages.stories.show', [
            'story' => $story,
            'liked' => $visitor !== null && $story->likes()->where('visitor', $visitor)->exists(),
            'newer' => $stories->get($position - 1),
            'older' => $stories->get($position + 1),
            'bodyMissing' => app()->getLocale() !== 'th' && $story->isBodyMissingIn(app()->getLocale()),
        ]);
    }

    /**
     * Case-insensitive match in the visitor's language (Thai stands in where a story has no
     * translation, as on the page). A journal holds tens to hundreds of stories, so matching
     * in PHP is quick and sees the translated text the JSON columns would hide from LIKE.
     *
     * @param  Collection<int, Story>  $stories
     * @return Collection<int, Story>
     */
    private function search(Collection $stories, string $query): Collection
    {
        $needle = mb_strtolower($query);

        return $stories->filter(fn (Story $story) => str_contains(
            mb_strtolower($story->title.' '.$story->intro.' '.$story->body),
            $needle,
        ))->values();
    }
}
