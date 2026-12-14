<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Starter content points at bundled images under public/images. The admin's file
 * fields read from the "public" storage disk, where those files are not, so they
 * would show the field empty and drop the image on save. Copying the file onto the
 * disk under the same path keeps it: media_url() still serves the bundled copy.
 */
class LegacyMedia
{
    public static function ensureOnPublicDisk(?string $path): void
    {
        if (blank($path) || ! str_starts_with($path, 'images/') || str_contains($path, '..')) {
            return;
        }

        $disk = Storage::disk('public');
        $source = public_path($path);

        if ($disk->exists($path) || ! is_file($source)) {
            return;
        }

        $disk->put($path, file_get_contents($source));
    }

    /** Remove an uploaded file that nothing points at any more. */
    public static function deleteUpload(?string $path): void
    {
        if (blank($path) || str_contains($path, '..')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}
