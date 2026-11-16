<?php

declare(strict_types=1);

namespace Fortress\Core;

final class Csrf
{
    private const KEY = '_csrf_token';

    public static function token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            Session::start();
        }
        $token = $_SESSION[self::KEY] ?? null;
        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            $_SESSION[self::KEY] = $token;
        }
        return $token;
    }

    public static function rotate(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            Session::start();
        }
        $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        return $_SESSION[self::KEY];
    }

    public static function check(Request $request): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }
        $expected = $_SESSION[self::KEY] ?? null;
        if (!is_string($expected) || $expected === '') {
            return false;
        }

        $candidate = $request->post['_token'] ?? $request->header('x-csrf-token');
        if (!is_string($candidate) || $candidate === '') {
            return false;
        }
        if (!hash_equals($expected, $candidate)) {
            return false;
        }

        return self::sameOrigin($request);
    }

    public static function verify(Request $request): void
    {
        if (!self::check($request)) {
            throw new HttpException(419, 'The security token is invalid or has expired.');
        }
    }

    private static function sameOrigin(Request $request): bool
    {
        $host = $request->host();
        foreach (['origin', 'referer'] as $header) {
            $value = $request->header($header);
            if ($value === null || $value === '') {
                continue;
            }
            if (strtolower(trim($value)) === 'null') {
                // Opaque origin (sandboxed iframe, embedded preview, file://).
                // There is no host to compare: the token and the SameSite=Lax
                // session cookie remain the enforcement, and the browser never
                // forwards the session cookie on cross-site POSTs.
                continue;
            }
            $parsed = parse_url($value);
            if ($parsed === false || !isset($parsed['host'])) {
                return false;
            }
            $candidate = $parsed['host'] . (isset($parsed['port']) ? ':' . $parsed['port'] : '');
            if (!hash_equals(strtolower($host), strtolower($candidate))) {
                return false;
            }
        }
        return true;
    }
}
