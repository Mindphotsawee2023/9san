<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * SlipOK API client (https://slipok.com/api-documentation/).
 * The owner enters the branch ID and API key at admin → ระบบ → ตรวจสลิปอัตโนมัติ;
 * the key is stored encrypted in settings, never in .env or the code.
 */
class SlipOk
{
    public const BASE_URL = 'https://api.slipok.com/api/line/apikey/';

    public const QUOTA_CACHE_KEY = 'slipok.quota';

    /** Below this many checks left, the admin is warned. */
    public const LOW_QUOTA = 50;

    public static function enabled(): bool
    {
        return (bool) self::setting('enabled', false);
    }

    public static function branchId(): ?string
    {
        $id = trim((string) self::setting('branch_id', ''));

        return $id === '' ? null : $id;
    }

    public static function apiKey(): ?string
    {
        $stored = self::setting('api_key');
        if (blank($stored)) {
            return null;
        }
        try {
            return Crypt::decryptString($stored);
        } catch (Throwable $e) {
            // APP_KEY changed since the key was saved: it has to be entered again.
            report($e);

            return null;
        }
    }

    public static function saveApiKey(string $key): void
    {
        Setting::put('slipok', 'api_key', Crypt::encryptString(trim($key)));
    }

    /** Switched on, with a branch and a key: slips are checked. */
    public static function ready(): bool
    {
        return self::enabled() && self::branchId() !== null && self::apiKey() !== null;
    }

    /** Last 4 characters of the saved key, for "saved key ends in …". */
    public static function apiKeyHint(): ?string
    {
        $key = self::apiKey();

        return $key === null ? null : mb_substr($key, -4);
    }

    /**
     * Send one slip image to SlipOK.
     *
     * @throws ConnectionException when SlipOK cannot be reached
     */
    public function checkImage(string $absolutePath): Response
    {
        return $this->request()
            ->attach('files', fopen($absolutePath, 'r'), basename($absolutePath))
            ->post(self::BASE_URL.rawurlencode((string) self::branchId()), ['log' => 'false']);
    }

    /**
     * Quota left on the package: {quota, overQuota, specialQuota, endDate, specialEndDate}.
     *
     * @throws ConnectionException when SlipOK cannot be reached
     */
    public function quota(?string $branchId = null, ?string $apiKey = null): Response
    {
        return $this->request($apiKey)->get(self::BASE_URL.rawurlencode((string) ($branchId ?? self::branchId())).'/quota');
    }

    /** Quota for the settings page, cached for 30 minutes; null when it cannot be read. */
    public function cachedQuota(bool $fresh = false): ?array
    {
        if ($fresh) {
            Cache::forget(self::QUOTA_CACHE_KEY);
        }
        if (! self::ready()) {
            return null;
        }

        return Cache::remember(self::QUOTA_CACHE_KEY, now()->addMinutes(30), function () {
            try {
                $response = $this->quota();

                return $response->successful() && $response->json('success') ? (array) $response->json('data') : null;
            } catch (Throwable $e) {
                report($e);

                return null;
            }
        });
    }

    private function request(?string $apiKey = null): PendingRequest
    {
        return Http::withHeaders(['x-authorization' => $apiKey ?? (string) self::apiKey()])
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(15);
    }

    private static function setting(string $key, mixed $default = null): mixed
    {
        try {
            return Setting::get('slipok', $key, $default);
        } catch (Throwable $e) {
            report($e);

            return $default;
        }
    }
}
