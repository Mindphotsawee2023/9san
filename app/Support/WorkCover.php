<?php

namespace App\Support;

use Closure;
use DOMDocument;
use DOMXPath;
use GdImage;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Throwable;

/**
 * Covers for the works on a service page. A work the owner gave no cover gets the
 * image its own page sets for sharing (og:image / twitter:image), copied to our disk.
 *
 * The link is the owner's but the server opens it, so only public http(s) addresses
 * are fetched: every hop of a redirect is checked, private and reserved IPs are
 * refused, the checked IP is pinned for the connection, and sizes and times are capped.
 */
class WorkCover
{
    public const DIR = 'apps/works';

    /** Part of a page that is searched for the share image (it sits in the head). */
    private const PAGE_BYTES = 600 * 1024;

    /** Pages larger than this are not read at all. */
    private const PAGE_LIMIT = 3 * 1024 * 1024;

    private const IMAGE_BYTES = 5 * 1024 * 1024;

    private const MAX_WIDTH = 960;

    private const MAX_REDIRECTS = 4;

    /** Fetches per save, so a long list cannot hold the save up for minutes. */
    private const MAX_FETCHES = 8;

    /** Host name to IPv4 list; replaced in tests. */
    public static ?Closure $resolver = null;

    /**
     * Normalise a works list from the form and fetch covers where needed.
     * Each item keeps auto_from (the link its automatic cover came from) and
     * auto_cover, so a cover is fetched once per link and an upload always wins.
     * A link that gave nothing is tried again on the next save.
     */
    public static function fill(array $works): array
    {
        $fetches = 0;
        $out = [];
        foreach ($works as $work) {
            if (! is_array($work)) {
                continue;
            }
            $title = trim((string) ($work['title'] ?? ''));
            $url = trim((string) ($work['url'] ?? ''));
            if ($title === '' && $url === '') {
                continue;
            }
            $cover = self::path($work['cover'] ?? null);
            $auto = self::path($work['auto_cover'] ?? null);
            $from = (string) ($work['auto_from'] ?? '');

            if ($cover !== null && $cover !== $auto) {
                // Uploaded by the owner.
                $auto = null;
                $from = '';
            } elseif (safe_url($url) && ($url !== $from || $cover === null) && $fetches < self::MAX_FETCHES) {
                // A new link, or a link that gave no cover last time (its page may have added a
                // share image since): try again. A cover we already fetched for this link is kept.
                $fetches++;
                $cover = self::fetch($url);
                $auto = $cover;
                $from = $url;
            } elseif ($cover === null) {
                $auto = null;
            }

            $out[] = ['title' => $title, 'url' => $url, 'cover' => $cover, 'auto_cover' => $auto, 'auto_from' => $from];
        }

        return $out;
    }

    /** True when some work has a safe link but no cover yet (worth another fetch). */
    public static function missing(array $works): bool
    {
        foreach ($works as $work) {
            if (is_array($work) && self::path($work['cover'] ?? null) === null && safe_url(trim((string) ($work['url'] ?? '')))) {
                return true;
            }
        }

        return false;
    }

    /** The stored cover for a page, or null when it has none or cannot be reached safely. */
    public static function fetch(string $url): ?string
    {
        try {
            $page = self::get($url, self::PAGE_BYTES, truncate: true);
            if (! $page) {
                return null;
            }
            $image = self::imageUrl($page['body'], $page['url']);
            if (! $image) {
                return null;
            }
            $file = self::get($image, self::IMAGE_BYTES);

            return $file ? self::store($file['body']) : null;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /** Remove a cover this class stored; other paths are left alone. */
    public static function forget(?string $path): void
    {
        if (filled($path) && str_starts_with($path, self::DIR.'/') && ! str_contains($path, '..')) {
            Storage::disk('public')->delete($path);
        }
    }

    /** The share image a page declares, made absolute. */
    public static function imageUrl(string $html, string $pageUrl): ?string
    {
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($dom);

        $queries = [
            '//meta[@property="og:image:secure_url"]/@content',
            '//meta[@property="og:image"]/@content',
            '//meta[@name="og:image"]/@content',
            '//meta[@name="twitter:image"]/@content',
            '//meta[@name="twitter:image:src"]/@content',
            '//link[@rel="image_src"]/@href',
        ];
        foreach ($queries as $query) {
            foreach ($xpath->query($query) ?: [] as $node) {
                $absolute = self::absolute(trim(html_entity_decode($node->nodeValue ?? '')), $pageUrl);
                if ($absolute) {
                    return $absolute;
                }
            }
        }

        return null;
    }

    /**
     * GET a public http(s) address, following redirects by hand so each hop is checked.
     *
     * @return array{url: string, body: string}|null
     */
    private static function get(string $url, int $maxBytes, bool $truncate = false): ?array
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $target = self::target($url);
            if (! $target) {
                return null;
            }
            [$host, $port, $ip] = $target;

            // A page is read up to PAGE_LIMIT and cut to $maxBytes; an image over $maxBytes is dropped.
            $limit = $truncate ? self::PAGE_LIMIT : $maxBytes;
            $options = [
                'allow_redirects' => false,
                'on_headers' => function (ResponseInterface $head) use ($limit) {
                    if ((int) $head->getHeaderLine('Content-Length') > $limit) {
                        throw new RuntimeException('Too large');
                    }
                },
                'progress' => function ($total, $downloaded) use ($limit) {
                    if ($downloaded > $limit) {
                        throw new RuntimeException('Too large');
                    }
                },
            ];
            if (function_exists('curl_init')) {
                // Connect to the address that was checked, not to a second DNS answer.
                $options['curl'] = [CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"]];
            }

            try {
                $response = Http::withOptions($options)
                    ->withUserAgent('Mozilla/5.0 (compatible; MomentsLinkPreview/1.0)')
                    ->connectTimeout(4)
                    ->timeout(8)
                    ->get($url);
            } catch (ConnectionException|RequestException|TransferException|RuntimeException) {
                return null;
            }

            if ($response->redirect()) {
                $next = self::absolute((string) $response->header('Location'), $url);
                if (! $next) {
                    return null;
                }
                $url = $next;

                continue;
            }
            if (! $response->successful()) {
                return null;
            }
            $length = (int) $response->header('Content-Length');
            if ($length > $maxBytes && ! $truncate) {
                return null;
            }

            $body = $response->body();
            if (strlen($body) > $maxBytes) {
                if (! $truncate) {
                    return null;
                }
                $body = substr($body, 0, $maxBytes);
            }

            return ['url' => $url, 'body' => $body];
        }

        return null;
    }

    /**
     * Host, port and a checked public IP for a URL, or null when it may not be fetched.
     *
     * @return array{0: string, 1: int, 2: string}|null
     */
    private static function target(string $url): ?array
    {
        if (! safe_url($url)) {
            return null;
        }
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower(trim($parts['host'] ?? '', '[]'));
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
        if ($host === '' || isset($parts['user']) || isset($parts['pass']) || ! in_array($port, [80, 443, 8080, 8443], true)) {
            return null;
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : self::resolve($host);
        if (! $ips) {
            return null;
        }
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return null;
            }
        }

        return [$host, $port, $ips[0]];
    }

    /** @return list<string> */
    private static function resolve(string $host): array
    {
        if (self::$resolver) {
            return array_values((self::$resolver)($host));
        }
        $ips = @gethostbynamel($host);

        return is_array($ips) ? $ips : [];
    }

    private static function absolute(string $link, string $base): ?string
    {
        if ($link === '' || str_starts_with($link, 'data:')) {
            return null;
        }
        if (str_starts_with($link, '//')) {
            $link = parse_url($base, PHP_URL_SCHEME).':'.$link;
        } elseif (! preg_match('#^[a-z][a-z0-9+.-]*:#i', $link)) {
            $parts = parse_url($base);
            $origin = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
            if (str_starts_with($link, '/')) {
                $link = $origin.$link;
            } else {
                $dir = preg_replace('#/[^/]*$#', '/', $parts['path'] ?? '/');
                $link = $origin.($dir === '' ? '/' : $dir).$link;
            }
        }

        return safe_url($link);
    }

    /** Check it really is an image, shrink it if wide, and save a JPEG copy. */
    private static function store(string $binary): ?string
    {
        $info = @getimagesizefromstring($binary);
        if (! $info || ! in_array($info['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            return null;
        }
        $source = @imagecreatefromstring($binary);
        if (! $source instanceof GdImage) {
            return null;
        }
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_WIDTH / max(1, $width));
        $w = max(1, (int) round($width * $scale));
        $h = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($w, $h);
        // Transparent PNGs get a white ground instead of black.
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $w, $h, $width, $height);

        ob_start();
        imagejpeg($canvas, null, 82);
        $jpeg = (string) ob_get_clean();

        $path = self::DIR.'/'.Str::random(32).'.jpg';
        Storage::disk('public')->put($path, $jpeg);

        return $path;
    }

    /** A FileUpload state can arrive as a string or a one-item array. */
    private static function path(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = reset($value) ?: null;
        }

        return is_string($value) && $value !== '' ? $value : null;
    }
}
