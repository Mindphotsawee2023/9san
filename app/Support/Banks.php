<?php

namespace App\Support;

/**
 * Banks the admin can pick for a payment account, with their logos in public/images/banks.
 *
 * Names follow each bank's registered name (without "จำกัด (มหาชน)"); the abbreviation
 * is the one the bank uses itself (ttb, KBank and LH Bank are written that way by the banks).
 * Logos: thai-banks-logo package (ISC); they remain trademarks of each bank.
 */
class Banks
{
    /** Form value for "a bank not in the list / PromptPay only"; stored as bank_code null. */
    public const OTHER = 'other';

    public const LIST = [
        'ktb' => ['th' => 'ธนาคารกรุงไทย', 'en' => 'Krungthai Bank', 'abbr' => 'KTB'],
        'ttb' => ['th' => 'ธนาคารทหารไทยธนชาต', 'en' => 'TMBThanachart Bank', 'abbr' => 'ttb'],
        'scb' => ['th' => 'ธนาคารไทยพาณิชย์', 'en' => 'Siam Commercial Bank', 'abbr' => 'SCB'],
        'kbank' => ['th' => 'ธนาคารกสิกรไทย', 'en' => 'KASIKORNBANK', 'abbr' => 'KBank'],
        'bbl' => ['th' => 'ธนาคารกรุงเทพ', 'en' => 'Bangkok Bank', 'abbr' => 'BBL'],
        'baac' => ['th' => 'ธนาคารเพื่อการเกษตรและสหกรณ์การเกษตร', 'en' => 'Bank for Agriculture and Agricultural Cooperatives', 'abbr' => 'BAAC'],
        'lhb' => ['th' => 'ธนาคารแลนด์ แอนด์ เฮ้าส์', 'en' => 'Land and Houses Bank', 'abbr' => 'LH Bank'],
        'gsb' => ['th' => 'ธนาคารออมสิน', 'en' => 'Government Savings Bank', 'abbr' => 'GSB'],
    ];

    /** Words in an old free-text bank name that identify the bank (used once, when the list was added). */
    public const ALIASES = [
        'ktb' => ['กรุงไทย', 'krungthai', 'krung thai', 'ktb'],
        'ttb' => ['ทหารไทย', 'ธนชาต', 'ทีทีบี', 'ทีเอ็มบี', 'ttb', 'tmb', 'thanachart'],
        'scb' => ['ไทยพาณิชย์', 'scb', 'siam commercial'],
        'kbank' => ['กสิกร', 'kbank', 'kasikorn'],
        'bbl' => ['กรุงเทพ', 'บัวหลวง', 'bangkok bank', 'bbl', 'bualuang'],
        'baac' => ['ธ.ก.ส', 'ธกส', 'เพื่อการเกษตร', 'baac'],
        'lhb' => ['แลนด์ แอนด์ เฮ้าส์', 'แลนด์แอนด์เฮ้าส์', 'lh bank', 'land and houses', 'lhb'],
        'gsb' => ['ออมสิน', 'gsb', 'government savings'],
    ];

    public static function has(?string $code): bool
    {
        return $code !== null && isset(self::LIST[$code]);
    }

    public static function logo(?string $code): ?string
    {
        return self::has($code) ? asset('images/banks/'.$code.'.png') : null;
    }

    public static function abbr(?string $code): ?string
    {
        return self::has($code) ? self::LIST[$code]['abbr'] : null;
    }

    /** Name for the visitor's language: Thai on Thai pages, English otherwise. */
    public static function name(?string $code, ?string $locale = null): ?string
    {
        if (! self::has($code)) {
            return null;
        }

        return ($locale ?? app()->getLocale()) === 'th' ? self::LIST[$code]['th'] : self::LIST[$code]['en'];
    }

    /** Admin select options: logo, Thai name and abbreviation (HTML built only from the list above). */
    public static function options(): array
    {
        $options = [];
        foreach (self::LIST as $code => $bank) {
            $options[$code] = '<span style="display:inline-flex;align-items:center;gap:.6rem">'
                .'<img src="'.e(self::logo($code)).'" alt="" width="24" height="24" style="width:24px;height:24px;flex:none">'
                .'<span>'.e($bank['th']).' <span style="opacity:.6">('.e($bank['abbr']).')</span></span></span>';
        }
        $options[self::OTHER] = 'อื่น ๆ / พร้อมเพย์ (พิมพ์ชื่อเอง)';

        return $options;
    }

    /** The bank an old free-text name refers to, or null when it is not one of the listed banks. */
    public static function guess(?string $name): ?string
    {
        $name = mb_strtolower(trim((string) $name));
        if ($name === '') {
            return null;
        }
        foreach (self::ALIASES as $code => $words) {
            foreach ($words as $word) {
                if (str_contains($name, $word)) {
                    return $code;
                }
            }
        }

        return null;
    }
}
