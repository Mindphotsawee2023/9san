<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One visitor's like of a service; the visitor is a hashed anonymous cookie id. */
class ShowcaseAppLike extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    public function app(): BelongsTo
    {
        return $this->belongsTo(ShowcaseApp::class, 'showcase_app_id');
    }
}
