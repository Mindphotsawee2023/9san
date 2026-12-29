<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Phone and LINE shown in the "contact us" box on a service page (Our Services).
 *
 * The owner can give the services their own set (admin → ข้อมูลติดต่อ); with all three
 * fields empty, the contact page's set is used. The two sets are never mixed, so a
 * service phone never sits next to the garden's LINE.
 */
class ServiceContact
{
    public const KEY = 'services_contact';

    public const FIELDS = ['phone', 'line_id', 'line_url'];

    /** @return array{phone: string, tel: string, lineId: string, lineUrl: ?string} */
    public static function get(): array
    {
        $own = self::clean(Setting::get('pages', self::KEY, []));
        $set = array_filter($own) ? $own : self::clean(Setting::get('pages', 'contact', []));

        return [
            'phone' => $set['phone'],
            'tel' => preg_replace('/[^\d+]/', '', $set['phone']),
            'lineId' => $set['line_id'],
            'lineUrl' => safe_url($set['line_url']),
        ];
    }

    /** True when there is something to show. */
    public static function has(array $contact): bool
    {
        return $contact['tel'] !== '' || $contact['lineId'] !== '' || $contact['lineUrl'] !== null;
    }

    /** @return array{phone: string, line_id: string, line_url: string} */
    private static function clean(mixed $value): array
    {
        $value = is_array($value) ? $value : [];
        $out = [];
        foreach (self::FIELDS as $key) {
            $out[$key] = trim((string) ($value[$key] ?? ''));
        }

        return $out;
    }
}
