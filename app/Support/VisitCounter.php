<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Page views, shares and file opens are counted once per visitor session for each
 * item, leaving out signed-in staff and crawlers, so refreshing or clicking again
 * does not inflate the numbers. Counts never touch updated_at.
 */
class VisitCounter
{
    /** Cookie holding an anonymous visitor id, used to remember likes. */
    public const VISITOR_COOKIE = 'mv_id';

    /** True when this request should be counted at all. */
    public static function countable(Request $request): bool
    {
        return ! $request->user() && ! self::looksLikeBot($request);
    }

    /**
     * Add one to $column of $model unless this visitor was already counted for it.
     * Returns true when the count went up.
     */
    public static function once(Request $request, Model $model, string $column): bool
    {
        if (! self::countable($request)) {
            return false;
        }
        $key = 'counted.'.$model->getTable().'.'.$column.'.'.$model->getKey();
        if ($request->session()->has($key)) {
            return false;
        }
        $request->session()->put($key, true);
        self::bump($model, $column);

        return true;
    }

    /**
     * Add one to $column of $model unless this visitor was counted for the same $model and $tag
     * within the last $seconds (shares: one per channel per few minutes, so a repeat tap or a
     * reload does not inflate the number, but a real share later or on another channel counts).
     * Returns true when the count went up.
     */
    public static function onceWithin(Request $request, Model $model, string $column, string $tag, int $seconds): bool
    {
        if (! self::countable($request)) {
            return false;
        }
        $key = 'counted.'.$model->getTable().'.'.$column.'.'.$model->getKey().'.'.$tag;
        $last = $request->session()->get($key);
        $now = now()->getTimestamp();
        if (is_int($last) && $now - $last < $seconds) {
            return false;
        }
        $request->session()->put($key, $now);
        self::bump($model, $column);

        return true;
    }

    /** Increment without firing model events or changing updated_at. */
    public static function bump(Model $model, string $column): void
    {
        $model->newQuery()->whereKey($model->getKey())->toBase()->increment($column);
        $model->{$column} = (int) $model->{$column} + 1;
        $model->syncOriginalAttribute($column);
    }

    public static function looksLikeBot(Request $request): bool
    {
        $agent = (string) $request->userAgent();

        return $agent === '' || (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|embedly|preview|headless|curl|wget|python|httpclient|java\//i', $agent);
    }

    /** The visitor id from the cookie, hashed for storage; null when the visitor has none yet. */
    public static function visitorHash(Request $request): ?string
    {
        $id = (string) $request->cookie(self::VISITOR_COOKIE, '');

        return preg_match('/^[A-Za-z0-9]{32}$/', $id) ? hash('sha256', $id) : null;
    }

    /** A new random visitor id for the cookie. */
    public static function newVisitorId(): string
    {
        return Str::random(32);
    }
}
