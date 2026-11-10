<?php

namespace App\Http\Controllers;

use App\Support\SecureMediaHelper;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Streams a media file addressed only by an encrypted, expiring token.
 *
 * The real path never appears in the page — the admin layout ships token URLs
 * (minted by ProtectAdminMediaUrls), and this controller redeems them. It refuses
 * anything expired, tampered, path-traversing, or outside public/upload.
 */
class SecureMediaController extends Controller
{
    /** Extension => MIME map for the media we allow to be streamed. */
    private const MIME = [
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
        'bmp'  => 'image/bmp',
        'svg'  => 'image/svg+xml',
        'ico'  => 'image/x-icon',
    ];

    public function stream(Request $request): BinaryFileResponse
    {
        $token = (string) $request->query('token', '');
        $rel   = $token !== '' ? SecureMediaHelper::decode($token) : null;

        // Invalid / tampered / expired token.
        abort_if($rel === null, 403);

        $rel = ltrim(str_replace('\\', '/', $rel), '/');

        // Must live under public/upload, with no traversal.
        abort_unless(str_starts_with($rel, 'upload/'), 403);
        abort_if(str_contains($rel, '..'), 403);

        $base = realpath(public_path('upload'));
        $full = realpath(public_path($rel));
        abort_if($base === false || $full === false, 404);
        abort_unless(str_starts_with($full, $base), 403);

        $ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
        abort_unless(isset(self::MIME[$ext]), 404);

        return response()->file($full, [
            'Content-Type'        => self::MIME[$ext],
            'Content-Disposition' => 'inline',
            'Cache-Control'       => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
