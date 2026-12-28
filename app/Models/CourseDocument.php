<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Spatie\Translatable\HasTranslations;

/** A course-detail PDF, shown under the agenda on the course page. */
class CourseDocument extends Model
{
    use HasTranslations;

    public const MAX_PER_COURSE = 20;

    protected $guarded = ['id'];

    public array $translatable = ['title'];

    protected function casts(): array
    {
        return ['view_count' => 'integer', 'download_count' => 'integer'];
    }

    protected static function booted(): void
    {
        // The owner removed this row or replaced its file: drop the stored file, unless another row still uses it.
        static::deleted(fn (CourseDocument $document) => self::forgetFile($document->file_path));
        static::updated(function (CourseDocument $document) {
            if ($document->wasChanged('file_path')) {
                self::forgetFile($document->getOriginal('file_path'));
            }
        });
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** Course documents are PDFs only; the file list asks every row. */
    public function isImage(): bool
    {
        return false;
    }

    public function displayName(): string
    {
        return filled($this->title) ? $this->title : ($this->filename ?: basename($this->file_path));
    }

    public static function forgetFile(?string $path): void
    {
        if (blank($path) || self::where('file_path', $path)->exists()) {
            return;
        }
        Storage::disk('public')->delete($path);
    }
}
