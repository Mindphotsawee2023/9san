<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the site language from ?lang=, then the session, then Thai.
 * V455 used ?lang=zh-CN, so that spelling is still accepted.
 */
class SetLocale
{
    public const LOCALES = ['th' => 'TH', 'en' => 'EN', 'zh' => '中文'];

    public function handle(Request $request, Closure $next): Response
    {
        $requested = $request->query('lang');
        if ($requested === 'zh-CN') {
            $requested = 'zh';
        }

        if (is_string($requested) && array_key_exists($requested, self::LOCALES)) {
            $request->session()->put('locale', $requested);
        }

        $locale = $request->session()->get('locale', 'th');
        app()->setLocale(array_key_exists($locale, self::LOCALES) ? $locale : 'th');
        Carbon::setLocale(app()->getLocale());

        return $next($request);
    }
}
