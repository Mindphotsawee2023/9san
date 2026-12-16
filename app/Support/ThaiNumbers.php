<?php

namespace App\Support;

/**
 * Thai account and PromptPay numbers in their usual written form.
 *
 * - Bank account, 10 digits: 123-4-56789-0 (KTB, ttb, SCB, KBank, BBL, LH Bank).
 *   Other lengths (GSB and BAAC use 12) have no agreed layout and are kept as typed.
 * - PromptPay phone, 10 digits starting with 0: 081-234-5678.
 * - PromptPay citizen or tax ID, 13 digits: 1-2345-67890-12-3.
 *
 * The admin form applies the same layouts while typing (see PaymentAccountFields).
 */
class ThaiNumbers
{
    public static function digits(?string $value): string
    {
        return preg_replace('/\D/', '', (string) $value);
    }

    public static function account(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $d = self::digits($value);

        return strlen($d) === 10 && strlen($d) === strlen(preg_replace('/[\s\-]/', '', $value))
            ? substr($d, 0, 3).'-'.$d[3].'-'.substr($d, 4, 5).'-'.$d[9]
            : $value;
    }

    public static function promptPay(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $d = self::digits($value);
        if (strlen($d) !== strlen(preg_replace('/[\s\-]/', '', $value))) {
            return $value;
        }
        if (strlen($d) === 10 && $d[0] === '0') {
            return substr($d, 0, 3).'-'.substr($d, 3, 3).'-'.substr($d, 6);
        }
        if (strlen($d) === 13) {
            return $d[0].'-'.substr($d, 1, 4).'-'.substr($d, 5, 5).'-'.substr($d, 10, 2).'-'.$d[12];
        }

        return $value;
    }

    /** A phone number (10 digits starting with 0) or a 13-digit ID whose check digit is right. */
    public static function isPromptPay(?string $value): bool
    {
        $d = self::digits($value);

        return (strlen($d) === 10 && $d[0] === '0') || (strlen($d) === 13 && self::checkDigitOk($d));
    }

    /** Thai citizen and tax IDs: the last digit is (11 - Σ digit×weight mod 11) mod 10, weights 13…2. */
    public static function checkDigitOk(string $id): bool
    {
        if (! preg_match('/^\d{13}$/', $id)) {
            return false;
        }
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $id[$i] * (13 - $i);
        }

        return (11 - $sum % 11) % 10 === (int) $id[12];
    }
}
