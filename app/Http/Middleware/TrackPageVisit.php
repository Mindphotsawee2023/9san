<?php

namespace App\Http\Middleware;

use App\Models\PageVisit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Counts unique visitors per day for the dashboard ("ผู้เข้าชม").
 * Stores only a one-way hash of IP + browser + date, never the IP itself,
 * so a visitor cannot be identified or followed from one day to the next.
 */
class TrackPageVisit
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|preview|facebookexternalhit|headless|lighthouse/i';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->shouldCount($request, $response)) {
            $today = now()->toDateString();
            PageVisit::insertOrIgnore([
                'visitor_hash' => hash_hmac('sha256', $request->ip().'|'.$request->userAgent().'|'.$today, (string) config('app.key')),
                'visited_on' => $today,
                'created_at' => now(),
            ]);
        }

        return $response;
    }

    private function shouldCount(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && ! $request->ajax()
            && $response->getStatusCode() === 200
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && ! $request->is('admin', 'admin/*', 'livewire/*', 'livewire-*')
            && ! preg_match(self::BOT_PATTERN, (string) $request->userAgent());
    }
}
