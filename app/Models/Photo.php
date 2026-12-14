<?php

namespace App\Models;

use App\Support\LegacyMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class Photo extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    public array $translatable = ['title', 'caption'];

    protected function casts(): array
    {
        return ['is_cover' => 'boolean'];
    }

    protected static function booted(): void
    {
        // A photo in an area is grouped by that area; a leftover topic would only confuse.
        static::saving(function (Photo $photo) {
            if ($photo->area_id !== null) {
                $photo->photo_topic_id = null;
            }
        });

        static::updated(function (Photo $photo) {
            if ($photo->wasChanged('path')) {
                self::forgetFile($photo->getOriginal('path'));
            }
        });

        static::deleted(fn (Photo $photo) => self::forgetFile($photo->path));
    }

    /** Delete an uploaded file once no photo points at it. Bundled public/images files are never touched. */
    private static function forgetFile(?string $path): void
    {
        if (filled($path) && static::where('path', $path)->doesntExist()) {
            LegacyMedia::deleteUpload($path);
        }
    }

    /** Gallery filter this photo belongs to: an area, else a topic, else "other". */
    public function groupKey(): string
    {
        return match (true) {
            $this->area_id !== null => 'area-'.$this->area_id,
            $this->photo_topic_id !== null => 'topic-'.$this->photo_topic_id,
            default => 'other',
        };
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(PhotoTopic::class, 'photo_topic_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }
}
