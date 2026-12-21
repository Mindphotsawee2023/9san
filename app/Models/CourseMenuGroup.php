<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

/** A group of amenities on the course pages, e.g. course equipment or drinks. */
class CourseMenuGroup extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    public array $translatable = ['title'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (CourseMenuGroup $group) {
            $group->key ??= 'group-'.strtolower(Str::random(10));
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(CourseMenuItem::class, 'group_id');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** id => Thai title, for the group picker in admin. */
    public static function options(): array
    {
        return static::ordered()->get()->mapWithKeys(fn (self $group) => [$group->id => $group->getTranslation('title', 'th')])->all();
    }

    /** Groups shown on the course pages, each with its shown items; empty groups left out. */
    public static function forCoursePages(): Collection
    {
        return static::ordered()
            ->where('is_active', true)
            ->with(['items' => fn ($q) => $q->listed()->where('is_active', true)->orderBy('sort_order')->orderBy('id')])
            ->get()
            ->filter(fn (self $group) => $group->items->isNotEmpty())
            ->values();
    }
}
