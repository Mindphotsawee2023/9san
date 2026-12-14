<?php

namespace App\Http\Controllers;

use App\Models\Story;
use Illuminate\View\View;

class StoryController extends Controller
{
    public function index(): View
    {
        return view('pages.stories.index', [
            'stories' => Story::visible()->get(),
        ]);
    }

    public function show(Story $story): View
    {
        $stories = Story::visible()->get(['id', 'title', 'publish_date', 'sort_order']);
        $position = $stories->search(fn (Story $s) => $s->is($story));

        // Drafts and stories scheduled for later are not public yet.
        abort_if($position === false, 404);

        return view('pages.stories.show', [
            'story' => $story,
            'newer' => $stories->get($position - 1),
            'older' => $stories->get($position + 1),
            'bodyMissing' => app()->getLocale() !== 'th' && $story->isBodyMissingIn(app()->getLocale()),
        ]);
    }
}
