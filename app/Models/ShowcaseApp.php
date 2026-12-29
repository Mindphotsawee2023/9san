<?php

namespace App\Models;

use App\Models\Concerns\HasPaymentAccounts;
use App\Support\LegacyMedia;
use App\Support\Watermark;
use App\Support\WorkCover;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;
use Throwable;

/**
 * An item shown under "Our Services" (บริการของเรา, formerly "Our Apps"): an app, a web template, ...
 *
 * Screenshots are shown only as watermarked copies (public disk, apps/wm/); the
 * untouched originals and the PDF manual stay on the private "local" disk.
 */
class ShowcaseApp extends Model
{
    use HasPaymentAccounts;
    use HasTranslations;

    public const WATERMARKED_DIR = 'apps/wm';

    public const ORIGINALS_DIR = 'apps-originals';

    public const MANUALS_DIR = 'apps/manuals';

    protected $guarded = ['id'];

    public array $translatable = ['title', 'summary', 'scope', 'manual'];

    protected function casts(): array
    {
        return [
            'screenshots' => 'array',
            'versions' => 'array',
            'works' => 'array',
            'is_published' => 'boolean',
            'view_count' => 'integer',
            'download_count' => 'integer',
            'demo_count' => 'integer',
            'like_count' => 'integer',
            'price' => 'decimal:2',
        ];
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ServiceCategory::class)->orderBy('sort_order')->orderBy('service_categories.id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(AppOrder::class);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(ShowcaseAppLike::class);
    }

    /** Adds buyers_count: paid orders (pending and cancelled ones are not buyers). */
    public function scopeWithBuyerCount(Builder $query): void
    {
        $query->withCount(['orders as buyers_count' => fn (Builder $orders) => $orders->paid()]);
    }

    /** The demo or download link, when it is a safe http(s) address. */
    public function demoUrl(): ?string
    {
        return safe_url($this->link_url);
    }

    /**
     * Heading of the scope list: the scope title of the first category that has one
     * ("ขอบเขตเว็บ" for web templates), else a general heading. Needs categories loaded.
     */
    public function workScopeTitle(): string
    {
        foreach ($this->categories as $category) {
            $title = trim((string) $category->scope_title);
            if ($title !== '') {
                return $title;
            }
        }

        return __('ขอบเขตของงาน');
    }

    public function isFree(): bool
    {
        return (float) $this->price <= 0;
    }

    /** Visitors can order a published, paid app once there is an account to pay into. */
    public function canBeOrdered(): bool
    {
        return $this->is_published && ! $this->isFree() && $this->acceptsPayment();
    }

    /** "990 บาท" or "ฟรี", in the visitor's language. */
    public function priceLabel(): string
    {
        return $this->isFree()
            ? __('ฟรี')
            : __(':amount บาท', ['amount' => rtrim(rtrim(number_format((float) $this->price, 2), '0'), '.')]);
    }

    /**
     * Version history entered by the owner: [['version' => '1.2', 'date' => 'Y-m-d', 'note' => '...'], ...].
     * Entries without a version or a valid date are ignored.
     */
    public function versionHistory(): array
    {
        $entries = [];
        foreach (array_reverse($this->versions ?? []) as $entry) {
            $version = trim((string) ($entry['version'] ?? ''));
            if ($version === '' || blank($entry['date'] ?? null)) {
                continue;
            }
            try {
                $date = Carbon::parse((string) $entry['date']);
            } catch (Throwable) {
                continue;
            }
            $entries[] = ['version' => $version, 'date' => $date, 'note' => trim((string) ($entry['note'] ?? ''))];
        }

        // Newest first. The list was reversed above and usort is stable,
        // so of two entries on the same day the one added later comes first.
        usort($entries, fn (array $a, array $b) => $b['date'] <=> $a['date']);

        return $entries;
    }

    /** The newest entry of the version history, or null. */
    public function latestVersion(): ?array
    {
        return $this->versionHistory()[0] ?? null;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected static function booted(): void
    {
        static::saving(function (ShowcaseApp $app) {
            if (blank($app->slug)) {
                $app->slug = self::uniqueSlug($app->getTranslation('title', 'en', false) ?: $app->getTranslation('title', 'th', false), $app->id);
            }
            if ($app->screenshots) {
                $app->screenshots = array_values(array_map(self::watermarkUpload(...), $app->screenshots));
            }
            self::movePdfToPrivate($app->manual_pdf_path);
            // Works without an uploaded cover get one from their link (the page's share image).
            // A work still without a cover is tried again on every save, even if nothing changed.
            if ($app->isDirty('works') || WorkCover::missing($app->works ?? [])) {
                $app->works = WorkCover::fill($app->works ?? []);
            }
        });

        // Files that nothing points at any more are removed, originals included.
        static::updated(function (ShowcaseApp $app) {
            if ($app->wasChanged('screenshots')) {
                $kept = array_map(fn (string $path) => pathinfo($path, PATHINFO_FILENAME), $app->screenshots ?? []);
                foreach (self::decodeList($app->getOriginal('screenshots')) as $path) {
                    if (! in_array(pathinfo($path, PATHINFO_FILENAME), $kept, true)) {
                        self::forgetScreenshot($path);
                    }
                }
            }
            if ($app->wasChanged('manual_pdf_path')) {
                self::forgetPdf($app->getOriginal('manual_pdf_path'));
            }
            if ($app->wasChanged('works')) {
                $kept = array_column($app->works ?? [], 'cover');
                foreach (self::workCovers($app->getOriginal('works')) as $path) {
                    if (! in_array($path, $kept, true)) {
                        WorkCover::forget($path);
                    }
                }
            }
        });
        static::deleted(function (ShowcaseApp $app) {
            foreach ($app->screenshots ?? [] as $path) {
                self::forgetScreenshot($path);
            }
            self::forgetPdf($app->manual_pdf_path);
            foreach (self::workCovers($app->works) as $path) {
                WorkCover::forget($path);
            }
        });
    }

    /**
     * Works for the page, in the owner's order: title, a safe http(s) link, the cover
     * (null when there is none: the page then shows the site's initial on a colour).
     *
     * @return list<array{title: string, url: string, host: string, cover: ?string, initial: string, tint: int}>
     */
    public function workList(): array
    {
        $list = [];
        foreach ($this->works ?? [] as $work) {
            $title = trim((string) ($work['title'] ?? ''));
            $url = safe_url($work['url'] ?? null);
            if ($title === '' || ! $url) {
                continue;
            }
            $host = preg_replace('/^www\./i', '', (string) parse_url($url, PHP_URL_HOST));
            // "Main name · tagline" shows as a bold name with a smaller line under it.
            [$name, $sub] = array_pad(array_map('trim', preg_split('/\s+[·|]\s+/u', $title, 2)), 2, '');
            $list[] = [
                'title' => $title,
                'name' => $name !== '' ? $name : $title,
                'sub' => $sub,
                'url' => $url,
                'host' => $host,
                'cover' => filled($work['cover'] ?? null) ? (string) $work['cover'] : null,
                'initial' => mb_strtoupper(mb_substr($host !== '' ? $host : $title, 0, 1)),
                'tint' => crc32($host) % 5,
            ];
        }

        return $list;
    }

    /** Stored cover paths of a works list (raw JSON or array). */
    private static function workCovers(mixed $works): array
    {
        $list = is_string($works) ? json_decode($works, true) : $works;

        return is_array($list)
            ? array_values(array_filter(array_map(fn ($work) => is_array($work) ? ($work['cover'] ?? null) : null, $list), 'is_string'))
            : [];
    }

    /** Published apps, in the owner's order, most recently updated first among equals. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->orderBy('sort_order')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');
    }

    /** First screenshot, used as the card image. */
    public function cover(): ?string
    {
        return $this->screenshots[0] ?? null;
    }

    /** True when a PDF manual is stored privately and can be shown in the viewer. */
    public function hasManualPdf(): bool
    {
        return filled($this->manual_pdf_path) && Storage::disk('local')->exists($this->manual_pdf_path);
    }

    /** Download name for the manual: the English title ("App Oil.pdf"), else the slug. */
    public function manualFileName(): string
    {
        $name = preg_replace('/[\x00-\x1F\x7F\\\\\/:*?"<>|%]+/u', '', (string) $this->getTranslation('title', 'en', false));
        $name = trim(preg_replace('/\s+/u', ' ', $name), ' .');

        return Str::limit($name !== '' ? $name : $this->slug, 120, '').'.pdf';
    }

    /** Scope as a list: one item per non-empty line, leading bullets removed. */
    public function scopeItems(): array
    {
        return array_values(array_filter(
            array_map(fn (string $line) => trim(preg_replace('/^\s*(?:[-*•·]|\d+[.)])\s*/u', '', $line)), preg_split('/\R/u', (string) $this->scope)),
            fn (string $line) => $line !== '',
        ));
    }

    /** Manual split into paragraphs at blank lines. */
    public function manualParagraphs(): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\R\s*\R/u', (string) $this->manual)),
            fn (string $p) => $p !== '',
        ));
    }

    /**
     * Keep the uploaded original privately and publish a watermarked copy instead.
     * Paths already in the watermarked folder are left as they are.
     */
    public static function watermarkUpload(string $path): string
    {
        $public = Storage::disk('public');
        if (str_starts_with($path, self::WATERMARKED_DIR.'/') || str_contains($path, '..') || ! $public->exists($path)) {
            return $path;
        }

        $binary = $public->get($path);
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $target = self::WATERMARKED_DIR.'/'.pathinfo($path, PATHINFO_FILENAME).'.'.Watermark::outputExtension($extension);

        try {
            $public->put($target, Watermark::apply($binary, $extension));
        } catch (Throwable $e) {
            report($e);

            return $path;
        }

        Storage::disk('local')->put(self::ORIGINALS_DIR.'/'.basename($path), $binary);
        $public->delete($path);

        return $target;
    }

    /** A manual uploaded before it was made private moves off the public disk. */
    public static function movePdfToPrivate(?string $path): void
    {
        if (blank($path) || str_contains($path, '..')) {
            return;
        }
        $local = Storage::disk('local');
        $public = Storage::disk('public');
        if (! $local->exists($path) && $public->exists($path)) {
            $local->put($path, $public->get($path));
            $public->delete($path);
        }
    }

    private static function forgetScreenshot(?string $path): void
    {
        if (blank($path) || str_contains($path, '..')) {
            return;
        }
        LegacyMedia::deleteUpload($path);

        $name = pathinfo($path, PATHINFO_FILENAME);
        $local = Storage::disk('local');
        foreach ($local->files(self::ORIGINALS_DIR) as $original) {
            if (pathinfo($original, PATHINFO_FILENAME) === $name) {
                $local->delete($original);
            }
        }
    }

    private static function forgetPdf(?string $path): void
    {
        if (blank($path) || str_contains($path, '..')) {
            return;
        }
        Storage::disk('local')->delete($path);
        Storage::disk('public')->delete($path);
    }

    private static function uniqueSlug(?string $title, ?int $ignoreId): string
    {
        $base = Str::slug((string) $title) ?: 'app';
        $slug = $base;
        for ($i = 2; static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    private static function decodeList(mixed $value): array
    {
        $list = is_string($value) ? json_decode($value, true) : $value;

        return is_array($list) ? array_values(array_filter($list, 'is_string')) : [];
    }
}
