<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The AED audit photo fields capture images client-side (live camera or browse)
 * as base64 data URLs. This converts any captured data URL into a stored file on
 * the public disk and swaps the form value for the saved path. Existing paths
 * (unchanged edits) pass through untouched.
 */
class AedAuditPhotos
{
    public const FIELDS = [
        'joules_photo',
        'battery_photo',
        'pads_photo',
        'aed_front_photo',
        'aed_back_photo',
    ];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function persist(array $data): array
    {
        foreach (self::FIELDS as $field) {
            $value = $data[$field] ?? null;

            if (is_string($value) && str_starts_with($value, 'data:image/')) {
                $data[$field] = self::storeDataUrl($value);
            }
        }

        return $data;
    }

    private static function storeDataUrl(string $dataUrl): ?string
    {
        if (! preg_match('/^data:image\/([a-zA-Z0-9.+-]+);base64,(.+)$/s', $dataUrl, $matches)) {
            return null;
        }

        $extension = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        $binary = base64_decode($matches[2], true);

        if ($binary === false) {
            return null;
        }

        $path = 'aed-audits/'.Str::uuid()->toString().'.'.$extension;
        Storage::disk('public')->put($path, $binary);

        return $path;
    }
}
