<?php

declare(strict_types=1);

namespace Fortress\Core;

final class SecurityHeaders
{
    public static function send(string $nonce, bool $isAdmin, bool $frameSelf = false): void
    {
        if (headers_sent()) {
            return;
        }

        header_remove('X-Powered-By');
        header_remove('Server');

        $secure = Request::current()->isSecure();
        $csp = [
            "default-src 'self'",
            "base-uri 'none'",
            "form-action 'self'",
            "frame-ancestors " . ($frameSelf ? "'self'" : "'none'"),
            "object-src 'none'",
            "img-src 'self' data:",
            "font-src 'self'",
            "style-src 'self' 'nonce-" . $nonce . "'",
            "script-src 'self' 'nonce-" . $nonce . "'",
            "connect-src 'self'",
            "frame-src 'self'",
            "media-src 'self'",
            "manifest-src 'self'",
            "worker-src 'self'",
        ];
        if ($secure) {
            $csp[] = 'upgrade-insecure-requests';
        }

        header('Content-Security-Policy: ' . implode('; ', $csp));
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: ' . ($frameSelf ? 'SAMEORIGIN' : 'DENY'));
        header('Referrer-Policy: ' . ($isAdmin ? 'no-referrer' : 'strict-origin-when-cross-origin'));
        header(
            $isAdmin
                ? 'Permissions-Policy: camera=(self), microphone=(self), display-capture=(self), geolocation=(), payment=(), usb=(), fullscreen=(self), interest-cohort=()'
                : 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=(), fullscreen=(self), interest-cohort=()'
        );
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cross-Origin-Resource-Policy: same-origin');
        header('X-Permitted-Cross-Domain-Policies: none');
        header('X-XSS-Protection: 0');

        if ($secure) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }

        if ($isAdmin) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('X-Robots-Tag: noindex, nofollow, noarchive');
        }
    }
}
