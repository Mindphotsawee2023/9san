<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One visitor's like of a story; the visitor is a hashed anonymous cookie id. */
class StoryLike extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class);
    }
}
