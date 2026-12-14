<?php

namespace App\Http\Controllers;

use App\Models\ShowcaseApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

class ShowcaseAppController extends Controller
{
    public function index(): View
    {
        return view('pages.apps.index', [
            'apps' => ShowcaseApp::visible()->get(),
        ]);
    }

    public function show(Request $request, ShowcaseApp $showcaseApp): View
    {
        // Hidden apps are not public yet.
        abort_unless($showcaseApp->is_published, 404);
        $this->count($request, $showcaseApp, 'view_count');

        return view('pages.apps.show', [
            'app' => $showcaseApp,
            'others' => ShowcaseApp::visible()->whereKeyNot($showcaseApp->id)->limit(3)->get(),
        ]);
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
        $this->count($request, $showcaseApp, 'download_count');

        return $response;
    }

    /**
     * One count per visitor session for each app, leaving out signed-in staff
     * and crawlers, so refreshing or clicking again does not inflate the numbers.
     */
    private function count(Request $request, ShowcaseApp $app, string $column): void
    {
        if ($request->user() || $this->looksLikeBot($request)) {
            return;
        }
        $key = "apps.counted.{$column}.{$app->id}";
        if ($request->session()->has($key)) {
            return;
        }
        $request->session()->put($key, true);
        $app->bump($column);
    }

    private function looksLikeBot(Request $request): bool
    {
        $agent = (string) $request->userAgent();

        return $agent === '' || (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|embedly|preview|headless|curl|wget|python|httpclient|java\//i', $agent);
    }

    /** Stored privately; served only for published apps. */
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
