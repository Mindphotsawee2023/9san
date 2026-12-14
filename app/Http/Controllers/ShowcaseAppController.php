<?php

namespace App\Http\Controllers;

use App\Models\ShowcaseApp;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ShowcaseAppController extends Controller
{
    public function index(): View
    {
        return view('pages.apps.index', [
            'apps' => ShowcaseApp::visible()->get(),
        ]);
    }

    public function show(ShowcaseApp $showcaseApp): View
    {
        // Hidden apps are not public yet.
        abort_unless($showcaseApp->is_published, 404);

        return view('pages.apps.show', [
            'app' => $showcaseApp,
            'others' => ShowcaseApp::visible()->whereKeyNot($showcaseApp->id)->limit(3)->get(),
        ]);
    }

    /** The private PDF manual, for the on-page viewer only (inline, not cached, never offered as a download). */
    public function manual(ShowcaseApp $showcaseApp): BinaryFileResponse
    {
        abort_unless($showcaseApp->is_published && $showcaseApp->hasManualPdf(), 404);

        $response = response()->file(Storage::disk('local')->path($showcaseApp->manual_pdf_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="manual.pdf"',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
        // BinaryFileResponse starts out public; keep the manual out of shared caches.
        $response->setPrivate();
        $response->setMaxAge(0);
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
