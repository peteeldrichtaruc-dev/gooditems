<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers on every web response, including a Content-Security-Policy
 * with a per-request nonce (Vite and Ziggy put it on their script tags).
 *
 * What the pages load from elsewhere: the human check (Cloudflare Turnstile,
 * a script and an iframe) and uploads on the media disk's own address. Fonts
 * are self-hosted. PayMongo is a full-page redirect, so it needs no entry.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        /** @var Response $response */
        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        if (config('security.hsts') && $request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $name = config('security.csp_enforce') ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only';
        $headers->set($name, $this->policy($nonce));
        $headers->set('Reporting-Endpoints', 'csp="'.route('csp-report').'"');

        return $response;
    }

    private function policy(string $nonce): string
    {
        $turnstile = 'https://challenges.cloudflare.com';
        $media = $this->mediaOrigin();

        $directives = [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' {$turnstile}",
            // Vue binds style attributes (bar widths, positions), so inline styles stay allowed.
            "style-src 'self' 'unsafe-inline'",
            trim("img-src 'self' data: blob: {$media}"),
            "font-src 'self'",
            "connect-src 'self'",
            "frame-src {$turnstile}",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "object-src 'none'",
            'report-uri '.route('csp-report'),
            'report-to csp',
        ];

        if (app()->isProduction()) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }

    /** The scheme and host uploads are served from, when it isn't this site. */
    private function mediaOrigin(): string
    {
        $url = (string) config('filesystems.disks.'.config('filesystems.media').'.url');
        $parts = parse_url($url);

        if (! isset($parts['scheme'], $parts['host']) || $parts['host'] === parse_url((string) config('app.url'), PHP_URL_HOST)) {
            return '';
        }

        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}
