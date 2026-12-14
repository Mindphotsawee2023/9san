<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class CourseSample extends Model
{
    use HasTranslations;

    public const MAX_PER_COURSE = 12;

    protected $guarded = ['id'];

    public array $translatable = ['title'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
