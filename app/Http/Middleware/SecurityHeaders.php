<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds baseline security headers to every response.
 *
 * The CSP still allows inline scripts/styles because the admin views rely on
 * them; it restricts where external code may load from, blocks framing, plugins
 * and base-tag/form hijacking.
 */
class SecurityHeaders
{
    private const CDNS = [
        'https://cdn.jsdelivr.net',
        'https://cdnjs.cloudflare.com',
        'https://js.pusher.com',
        'https://code.jquery.com',
        'https://cdn.tailwindcss.com',
        'https://cdn.tiny.cloud',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(), payment=(), usb=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');

        $hsts = (int) config('security.hsts_max_age');
        if ($hsts > 0 && $request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age='.$hsts);
        }

        $mode = config('security.csp_mode');
        if ($mode !== 'off' && $this->isHtml($response)) {
            $name = $mode === 'report-only' ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
            $headers->set($name, $this->policy($response->getStatusCode() >= 400));
        }

        return $response;
    }

    private function isHtml(Response $response): bool
    {
        $type = (string) $response->headers->get('Content-Type', '');

        return $type === '' || str_contains($type, 'text/html');
    }

    private function policy(bool $isErrorPage): string
    {
        $extra = config('security.csp_extra_sources', []);
        $cdns = implode(' ', array_merge(self::CDNS, $extra));

        // Error pages use the Tailwind Play CDN script, which compiles styles with eval.
        $scriptExtra = $isErrorPage ? " 'unsafe-eval'" : '';

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline'{$scriptExtra} {$cdns}",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com {$cdns}",
            "font-src 'self' data: https://fonts.gstatic.com {$cdns}",
            "img-src 'self' data: blob: https:",
            "media-src 'self' data: blob: https:",
            "connect-src 'self' ws: wss: https://*.pusher.com https://*.tiny.cloud {$cdns}",
            'frame-src https:',
            "worker-src 'self' blob:",
            "manifest-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);
    }
}
