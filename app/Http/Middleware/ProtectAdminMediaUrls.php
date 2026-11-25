<?php

namespace App\Http\Middleware;

use App\Support\SecureMediaHelper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rewrites every public/upload media URL in an admin response (HTML or JSON)
 * into an opaque, expiring /secure-media token URL.
 *
 * Because it works on the response body, it covers every page and every AJAX
 * JSON payload at once — no per-controller or per-view changes needed. The real
 * /upload/... path therefore never reaches the browser, view-source, or network.
 */
class ProtectAdminMediaUrls
{
    /**
     * Token lifetime for images. Long enough to survive the page sitting open,
     * the client-side canvas re-fetch, and AJAX table reloads — short tokens
     * (e.g. 30s) make images 404 the moment any of those lands late.
     */
    private const SHORT_TTL = 600;

    /** Longer token for click-to-open media (opened after the page settles). */
    private const LONG_TTL = 3600;

    /** Extensions that get the long TTL. */
    private const LONG_LIVED = ['mp4', 'mov', 'avi', 'wmv', 'webm', 'zip'];

    /**
     * Matches an optional scheme+host, then a relative "upload/....ext" path.
     *
     * Slashes are matched as "\\?/" so it works both in HTML (plain "/") and in
     * JSON, where Laravel escapes them as "\/". The path class excludes quotes and
     * angle brackets, so it stops at the attribute / JSON-string boundary while
     * still allowing spaces (e.g. "Baby Boy").
     */
    private const PATTERN = '~(?:https?:(?:\\\\?/){2}[^\s"\'<>]+?(?:\\\\?/))?(upload(?:\\\\?/)[^"\'<>]+?\.(?:png|jpe?g|webp|gif|bmp|svg|ico|mp4|mov|avi|wmv|webm|zip))~i';

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $type = (string) $response->headers->get('Content-Type', '');
        $isText = str_contains($type, 'text/html') || str_contains($type, 'application/json');

        // Only rewrite textual responses that actually carry a body we can read.
        if (! $isText || ! method_exists($response, 'getContent')) {
            return $response;
        }

        $content = $response->getContent();
        // Gate on "upload" (no slash) so it fires for both HTML ("upload/") and
        // JSON, where Laravel escapes the slash ("upload\/").
        if (! is_string($content) || $content === '' || ! str_contains($content, 'upload')) {
            return $response;
        }

        $stream = url('/secure-media');

        $rewritten = preg_replace_callback(self::PATTERN, function (array $m) use ($stream) {
            // $m[1] is the relative path. Unescape JSON slashes ("\/" -> "/") and
            // URL-encoding (e.g. %20 for spaces) to get the real filesystem path.
            $rel = rawurldecode(str_replace('\\/', '/', $m[1]));
            $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
            $ttl = in_array($ext, self::LONG_LIVED, true) ? self::LONG_TTL : self::SHORT_TTL;

            return $stream . '?token=' . SecureMediaHelper::encode($rel, $ttl);
        }, $content);

        if (is_string($rewritten)) {
            $response->setContent($rewritten);
        }

        return $response;
    }
}
