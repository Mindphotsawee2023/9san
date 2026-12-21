<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

/** An amenity on the course pages: free (part of the course) or paid at the garden. */
class CourseMenuItem extends Model
{
    use HasTranslations;

    /** Old rows whose title was a group heading; the titles now live in course_menu_groups. */
    public const HEADING_KEYS = ['courseEquipment', 'courseRefreshments'];

    protected $guarded = ['id'];

    public array $translatable = ['title', 'description'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_free' => 'boolean',
            'price' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (CourseMenuItem $item) {
            if ($item->is_free) {
                $item->price = 0;
            }
            // The old `group` column is NOT NULL; keep it in step with the group's key.
            if ($item->isDirty('group_id') || blank($item->group)) {
                $item->group = CourseMenuGroup::whereKey($item->group_id)->value('key') ?? 'other';
            }
        });
    }

    /** Named menuGroup: `group` is still a column on this table. */
    public function menuGroup(): BelongsTo
    {
        return $this->belongsTo(CourseMenuGroup::class, 'group_id');
    }

    /** Every row but the old heading rows. */
    public function scopeListed(Builder $query): Builder
    {
        return $query->whereNotIn('key', self::HEADING_KEYS);
    }
}
