<?php

namespace App\Http\Middleware;

use App\Support\SiteProfile;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the site language from ?lang=, then the session, then Thai.
 * Only languages switched on in the site profile can be chosen.
 * V455 used ?lang=zh-CN, so that spelling is still accepted.
 */
class SetLocale
{
    public const LOCALES = SiteProfile::LOCALES;

    public function handle(Request $request, Closure $next): Response
    {
        $enabled = SiteProfile::locales();

        $requested = $request->query('lang');
        if ($requested === 'zh-CN') {
            $requested = 'zh';
        }

        if (is_string($requested) && array_key_exists($requested, $enabled)) {
            $request->session()->put('locale', $requested);
        }

        $locale = $request->session()->get('locale', 'th');
        app()->setLocale(array_key_exists($locale, $enabled) ? $locale : 'th');
        Carbon::setLocale(app()->getLocale());

        return $next($request);
    }
}
