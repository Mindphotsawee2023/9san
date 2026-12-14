<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function __invoke(): View
    {
        $photos = Photo::with(['area', 'topic'])
            ->orderByDesc('is_cover')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        // One filter chip per area / topic that has photos, then "other" — in admin order.
        $filters = $photos
            ->map(fn (Photo $photo) => [
                'key' => $photo->groupKey(),
                'label' => $photo->area?->name ?? $photo->topic?->name ?? __('บริเวณอื่น ๆ ของสวน'),
                'order' => match (true) {
                    $photo->area !== null => [0, $photo->area->sort_order],
                    $photo->topic !== null => [1, $photo->topic->sort_order],
                    default => [2, 0],
                },
            ])
            ->unique('key')
            ->sortBy('order')
            ->values();

        return view('pages.gallery', [
            'photos' => $photos,
            'filters' => $filters,
            'cover' => $photos->first(),
        ]);
    }
}
