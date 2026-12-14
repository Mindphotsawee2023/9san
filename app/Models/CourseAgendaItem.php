<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class CourseAgendaItem extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    public array $translatable = ['activity'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
