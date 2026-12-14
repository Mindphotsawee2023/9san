<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Feedback extends Model
{
    public const VISIT_STATUSES = ['considering', 'visited'];

    public const TOPICS = ['atmosphere', 'facilities', 'booking', 'website', 'other'];

    /** Thai source labels; shown through __() so they follow the site language. */
    public const VISIT_LABELS = [
        'considering' => 'กำลังสนใจ ยังไม่เคยใช้บริการ',
        'visited' => 'เคยมาใช้บริการแล้ว',
    ];

    public const TOPIC_LABELS = [
        'atmosphere' => 'บรรยากาศและความร่มรื่น',
        'facilities' => 'สิ่งอำนวยความสะดวก',
        'booking' => 'การจองและการติดต่อ',
        'website' => 'ข้อมูลและการใช้งานเว็บไซต์',
        'other' => 'ข้อเสนอแนะอื่น ๆ',
    ];

    public const RATING_LABELS = [
        5 => 'ประทับใจมาก',
        4 => 'ประทับใจ',
        3 => 'ปานกลาง',
        2 => 'ควรปรับปรุง',
        1 => 'ควรปรับปรุงมาก',
    ];

    protected $table = 'feedback';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime', 'rating' => 'integer'];
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    /** Ratings of 1–2: worth the owner's attention first. */
    public function scopeLowRating(Builder $query): Builder
    {
        return $query->whereNotNull('rating')->where('rating', '<=', 2);
    }

    public function markRead(): void
    {
        if ($this->read_at === null) {
            $this->forceFill(['read_at' => now()])->save();
        }
    }

    public function markUnread(): void
    {
        $this->forceFill(['read_at' => null])->save();
    }
}
