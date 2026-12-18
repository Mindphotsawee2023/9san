<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Keeps phone_digits (the phone as bare digits, indexed) in step with phone,
 * so "check my booking" finds a number however it was typed.
 */
trait KeepsPhoneDigits
{
    protected static function bootKeepsPhoneDigits(): void
    {
        static::saving(function (Model $model) {
            if ($model->isDirty('phone') || $model->phone_digits === null) {
                $model->phone_digits = phone_digits($model->phone);
            }
        });
    }
}
