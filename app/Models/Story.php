<?php

namespace App\Models;

use App\Support\LegacyMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

class Story extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    public array $translatable = ['title', 'intro', 'body'];

    protected function casts(): array
    {
        return [
            'publish_date' => 'date',
            'is_published' => 'boolean',
            'view_count' => 'integer',
            'share_count' => 'integer',
            'like_count' => 'integer',
        ];
    }

    public function likes(): HasMany
    {
        return $this->hasMany(StoryLike::class);
    }

    protected static function booted(): void
    {
        // Only images uploaded for stories are removed; bundled ones are shared.
        $forget = function (?string $path) {
            if (filled($path) && str_starts_with($path, 'stories/')) {
                LegacyMedia::deleteUpload($path);
            }
        };

        static::updated(function (Story $story) use ($forget) {
            if ($story->wasChanged('image_path')) {
                $forget($story->getOriginal('image_path'));
            }
        });
        static::deleted(fn (Story $story) => $forget($story->image_path));
    }

    /** Published stories whose publish date (if any) has arrived, newest first. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(fn (Builder $q) => $q->whereNull('publish_date')->orWhereDate('publish_date', '<=', today()))
            ->orderByDesc('publish_date')
            ->orderBy('sort_order')
            ->orderByDesc('id');
    }

    /** Intro, or the start of the body when there is no intro. */
    public function excerpt(int $length = 190): string
    {
        $intro = trim((string) $this->intro);

        return $intro !== '' ? $intro : Str::limit(Str::squish((string) $this->body), $length);
    }

    /** True when the body exists only in another language (shown through the Thai fallback). */
    public function isBodyMissingIn(string $locale): bool
    {
        return blank($this->getTranslations('body')[$locale] ?? null);
    }

    /** Body split into paragraphs at blank lines. */
    public function paragraphs(): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\R\s*\R/u', (string) $this->body)),
            fn (string $p) => $p !== '',
        ));
    }
}
