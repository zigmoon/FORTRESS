<?php

declare(strict_types=1);

namespace Fortress\Core;

use RuntimeException;

final class Crypto
{
    private const PREFIX = 'enc.v1.';

    public static function encrypt(string $plain): string
    {
        if ($plain === '') {
            return '';
        }
        $key = self::key();
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        if ($cipher === false) {
            throw new RuntimeException('Encryption failed.');
        }
        return self::PREFIX . base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(string $payload): string
    {
        if ($payload === '' || !str_starts_with($payload, self::PREFIX)) {
            return '';
        }
        $raw = base64_decode(substr($payload, strlen(self::PREFIX)), true);
        if ($raw === false || strlen($raw) < 29) {
            return '';
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        return $plain === false ? '' : $plain;
    }

    private static function key(): string
    {
        if (!extension_loaded('openssl')) {
            throw new RuntimeException('The OpenSSL extension is required for encrypted secrets.');
        }
        $appKey = (string) App::config('app_key', '');
        $decoded = base64_decode($appKey, true);
        if ($decoded === false || strlen($decoded) < 16) {
            throw new RuntimeException('Invalid application key.');
        }
        return hash_hkdf('sha256', $decoded, 32, 'micro-cms-secret-v1');
    }
}
