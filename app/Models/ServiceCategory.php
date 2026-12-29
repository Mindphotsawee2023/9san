<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

/** A category on the "Our Services" page; an item can sit in several. */
class ServiceCategory extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    /** scope_title: heading of a service's scope list in this category, e.g. "ขอบเขตเว็บ"; empty = the general one. */
    public array $translatable = ['name', 'scope_title'];

    public function apps(): BelongsToMany
    {
        return $this->belongsToMany(ShowcaseApp::class);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    protected static function booted(): void
    {
        static::saving(function (ServiceCategory $category) {
            if (blank($category->slug)) {
                $category->slug = self::uniqueSlug($category->getTranslation('name', 'en', false) ?: $category->getTranslation('name', 'th', false), $category->id);
            }
        });
    }

    /** "web-templates" from the English name; Thai-only names get "category-N". */
    private static function uniqueSlug(?string $name, ?int $ignoreId): string
    {
        $base = Str::slug((string) $name) ?: 'category';
        $slug = $base;
        for ($i = 2; static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
