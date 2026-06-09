<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class IntegrationStatus
{
    /**
     * Resolve a stored encrypted integration secret. Returns null when unset.
     */
    public static function secret(string $settingKey): ?string
    {
        $stored = Setting::get($settingKey);

        if (! is_string($stored) || $stored === '') {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (Throwable) {
            return $stored;
        }
    }

    public static function googleDistanceApiKey(): ?string
    {
        return self::secret('google_distance_api_key');
    }

    public static function isGoogleDistanceConfigured(): bool
    {
        $key = self::googleDistanceApiKey();

        return is_string($key) && $key !== '';
    }

    public static function googleDistanceWarning(): string
    {
        return 'Please configure your Google Distance API in Settings → Integrations for this to work.';
    }
}
