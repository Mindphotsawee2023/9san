<?php

namespace App\Http\Controllers;

use App\Models\ServiceCategory;
use App\Models\ShowcaseApp;
use App\Support\ServiceContact;
use App\Support\VisitCounter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

class ShowcaseAppController extends Controller
{
    /** Every published item, or those of one category (?category=slug, a shareable link). */
    public function index(Request $request): View
    {
        $apps = ShowcaseApp::visible()->with('categories')->withBuyerCount()->get();

        // Only categories that hold at least one published item get a chip.
        $categories = ServiceCategory::ordered()->get()
            ->each(fn (ServiceCategory $category) => $category->setAttribute(
                'items_count',
                $apps->filter(fn (ShowcaseApp $app) => $app->categories->contains($category))->count(),
            ))
            ->filter(fn (ServiceCategory $category) => $category->items_count > 0)
            ->values();

        $current = $categories->firstWhere('slug', (string) $request->query('category', ''));

        return view('pages.apps.index', [
            'apps' => $current ? $apps->filter(fn (ShowcaseApp $app) => $app->categories->contains($current))->values() : $apps,
            'total' => $apps->count(),
            'categories' => $categories,
            'current' => $current,
        ]);
    }

    public function show(Request $request, ShowcaseApp $showcaseApp): View
    {
        // Hidden apps are not public yet.
        abort_unless($showcaseApp->is_published, 404);
        VisitCounter::once($request, $showcaseApp, 'view_count');
        $showcaseApp->load('categories')->loadCount(['orders as buyers_count' => fn ($orders) => $orders->paid()]);
        $visitor = VisitCounter::visitorHash($request);

        return view('pages.apps.show', [
            'app' => $showcaseApp,
            'liked' => $visitor !== null && $showcaseApp->likes()->where('visitor', $visitor)->exists(),
            'contact' => ServiceContact::get(),
            'others' => ShowcaseApp::visible()->whereKeyNot($showcaseApp->id)->limit(3)->get(),
        ]);
    }

    /** The "try the demo" button: counts the visitor once per session, then opens the demo. */
    public function demo(Request $request, ShowcaseApp $showcaseApp): RedirectResponse
    {
        $url = $showcaseApp->demoUrl();
        abort_unless($showcaseApp->is_published && $url, 404);
        VisitCounter::once($request, $showcaseApp, 'demo_count');

        return redirect()->away($url);
    }

    /** The PDF manual for the on-page viewer. */
    public function manual(ShowcaseApp $showcaseApp): BinaryFileResponse
    {
        return $this->manualResponse($showcaseApp, ResponseHeaderBag::DISPOSITION_INLINE);
    }

    /** The same PDF as a file download, named after the app's English title. */
    public function downloadManual(Request $request, ShowcaseApp $showcaseApp): BinaryFileResponse
    {
        $response = $this->manualResponse($showcaseApp, ResponseHeaderBag::DISPOSITION_ATTACHMENT);
        VisitCounter::once($request, $showcaseApp, 'download_count');

        return $response;
    }

    /**
     * Stored privately; served only for published apps. */
    private function manualResponse(ShowcaseApp $app, string $disposition): BinaryFileResponse
    {
        abort_unless($app->is_published && $app->hasManualPdf(), 404);

        $response = response()->file(Storage::disk('local')->path($app->manual_pdf_path), [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
        $name = $app->manualFileName();
        // Old browsers get a plain-ASCII name; modern ones read the UTF-8 one.
        $response->setContentDisposition($disposition, $name, preg_match('/^[\x20-\x7E]+$/', $name) ? $name : $app->slug.'.pdf');
        // BinaryFileResponse starts out public; keep the manual out of shared caches.
        $response->setPrivate();
        $response->setMaxAge(0);
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
