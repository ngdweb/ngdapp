<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;

/**
 * Turns a relative media path (e.g. "upload/ngd001/frame/Baby Boy/frame/x.webp")
 * into an opaque, URL-safe, time-limited token — and back.
 *
 * The token is an encrypted JSON payload {p: path, x: expiry-timestamp}. It cannot
 * be read or forged without the app key, and it dies on its own after the TTL.
 * Used by ProtectAdminMediaUrls (to mint tokens) and SecureMediaController (to redeem).
 */
class SecureMediaHelper
{
    /** Encrypt a relative path into a URL-safe token valid for $ttl seconds. */
    public static function encode(string $relativePath, int $ttl = 30): string
    {
        $payload = json_encode([
            'p' => ltrim(str_replace('\\', '/', $relativePath), '/'),
            'x' => now()->addSeconds(max(1, $ttl))->timestamp,
        ]);

        // Crypt::encryptString already base64s; wrap once more as URL-safe (no + / =).
        return rtrim(strtr(base64_encode(Crypt::encryptString($payload)), '+/', '-_'), '=');
    }

    /**
     * Decode a token back to its relative path, or null if it is
     * invalid, tampered, or expired.
     */
    public static function decode(string $token): ?string
    {
        try {
            $b64 = strtr($token, '-_', '+/');
            $b64 .= str_repeat('=', (4 - strlen($b64) % 4) % 4);
            $raw = base64_decode($b64, true);
            if ($raw === false) {
                return null;
            }
            $payload = json_decode(Crypt::decryptString($raw), true);
        } catch (\Throwable $e) {
            return null;
        }

        if (! is_array($payload) || empty($payload['p']) || empty($payload['x'])) {
            return null;
        }
        if (now()->timestamp > (int) $payload['x']) {
            return null; // expired
        }

        return (string) $payload['p'];
    }
}
