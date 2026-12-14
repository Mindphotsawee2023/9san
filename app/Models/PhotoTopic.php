<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class PhotoTopic extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    public array $translatable = ['name'];

    protected static function booted(): void
    {
        // Keep the photos: they fall back to the gallery's "other" group.
        static::deleting(fn (PhotoTopic $topic) => Photo::where('photo_topic_id', $topic->id)->update(['photo_topic_id' => null]));
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class)->orderBy('sort_order');
    }
}
