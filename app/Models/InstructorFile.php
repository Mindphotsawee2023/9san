<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Spatie\Translatable\HasTranslations;

/**
 * A certificate of an instructor (kind "certificate"). Course-detail PDFs belong to the
 * course instead: see CourseDocument.
 */
class InstructorFile extends Model
{
    use HasTranslations;

    public const CERTIFICATE = 'certificate';

    public const MAX_PER_KIND = 20;

    protected $guarded = ['id'];

    public array $translatable = ['title'];

    protected static function booted(): void
    {
        // The owner removed this row or replaced its file: drop the stored file, unless another row still uses it.
        static::deleted(fn (InstructorFile $file) => self::forgetFile($file->file_path));
        static::updated(function (InstructorFile $file) {
            if ($file->wasChanged('file_path')) {
                self::forgetFile($file->getOriginal('file_path'));
            }
        });
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    public function isImage(): bool
    {
        return in_array(strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    public function displayName(): string
    {
        return filled($this->title) ? $this->title : ($this->filename ?: basename($this->file_path));
    }

    /** Delete a stored file unless an instructor or another file row still uses it. */
    public static function forgetFile(?string $path): void
    {
        if (blank($path)
            || self::where('file_path', $path)->exists()
            || Instructor::where('certificate_path', $path)->orWhere('portrait_path', $path)->exists()) {
            return;
        }
        Storage::disk('public')->delete($path);
    }
}
