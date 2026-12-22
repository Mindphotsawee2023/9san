<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AreaImage extends Model
{
    public const MAX_PER_AREA = 8;

    /** Fill the frame and crop (default), or show the whole photo. */
    public const FITS = ['cover' => 'เต็มกรอบ (ค่าเริ่มต้น)', 'contain' => 'เต็มรูป'];

    /** The part of the photo kept in view when it is cropped, as a 3 x 3 grid. */
    public const FOCUSES = [
        'tl' => 'บนซ้าย', 't' => 'บน', 'tr' => 'บนขวา',
        'l' => 'ซ้าย', 'c' => 'กลาง', 'r' => 'ขวา',
        'bl' => 'ล่างซ้าย', 'b' => 'ล่าง', 'br' => 'ล่างขวา',
    ];

    protected $guarded = ['id'];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function isWhole(): bool
    {
        return $this->fit === 'contain';
    }

    /** CSS object-position for the chosen focus; anything unknown is the centre. */
    public function objectPosition(): string
    {
        return self::positionOf($this->focus);
    }

    public static function positionOf(?string $focus): string
    {
        $focus = array_key_exists((string) $focus, self::FOCUSES) ? $focus : 'c';
        $x = str_contains($focus, 'l') ? '0%' : (str_contains($focus, 'r') ? '100%' : '50%');
        $y = str_contains($focus, 't') ? '0%' : (str_contains($focus, 'b') ? '100%' : '50%');

        return "$x $y";
    }
}
