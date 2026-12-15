<?php

namespace App\Filament\Support;

/**
 * Image types the admin accepts. Filament's ->image() allows every image/* type,
 * SVG included; an SVG can carry script that runs when its URL is opened on this
 * site's domain, so uploads are limited to plain bitmap formats.
 */
class Uploads
{
    public const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
}
