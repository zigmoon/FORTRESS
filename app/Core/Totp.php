<?php

declare(strict_types=1);

namespace Fortress\Core;

final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const PERIOD = 30;
    private const DIGITS = 6;

    public static function generateSecret(int $bytes = 20): string
    {
        return self::base32Encode(random_bytes($bytes));
    }

    public static function uri(string $secret, string $account, string $issuer = 'Fortress CMS'): string
    {
        $label = rawurlencode($issuer) . ':' . rawurlencode($account);
        return 'otpauth://totp/' . $label . '?secret=' . $secret
            . '&issuer=' . rawurlencode($issuer)
            . '&algorithm=SHA1&digits=' . self::DIGITS . '&period=' . self::PERIOD;
    }

    public static function code(string $secret, ?int $timestamp = null): string
    {
        $key = self::base32Decode($secret);
        if ($key === '') {
            return '';
        }
        $counter = intdiv($timestamp ?? time(), self::PERIOD);
        $hash = hash_hmac('sha1', pack('N2', 0, $counter), $key, true);
        $offset = ord($hash[19]) & 0x0f;
        $part = substr($hash, $offset, 4);
        $value = unpack('N', $part)[1] & 0x7fffffff;
        return str_pad((string) ($value % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * @return int|false Matched time counter (use it to prevent replay), false when invalid.
     */
    public static function verify(string $secret, string $code, int $window = 1): int|false
    {
        $code = preg_replace('/\D/', '', $code) ?? '';
        if (strlen($code) !== self::DIGITS) {
            return false;
        }
        $now = time();
        for ($offset = -$window; $offset <= $window; $offset++) {
            $counter = intdiv($now, self::PERIOD) + $offset;
            $expected = self::code($secret, $counter * self::PERIOD);
            if ($expected !== '' && hash_equals($expected, $code)) {
                return $counter;
            }
        }
        return false;
    }

    /** @return list<string> */
    public static function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $raw = strtoupper(bin2hex(random_bytes(5)));
            $codes[] = substr($raw, 0, 5) . '-' . substr($raw, 5, 5);
        }
        return $codes;
    }

    /** @param list<string> $codes */
    public static function hashRecoveryCodes(array $codes): string
    {
        $hashes = [];
        foreach ($codes as $code) {
            $hashes[] = Password::hash(strtoupper(trim($code)));
        }
        return (string) json_encode($hashes);
    }

    /**
     * @return bool True when a recovery code matched (the caller must persist the updated list).
     */
    public static function consumeRecoveryCode(string $storedJson, string $candidate, string &$remainingJson): bool
    {
        $hashes = json_decode($storedJson, true);
        if (!is_array($hashes)) {
            $remainingJson = '[]';
            return false;
        }
        $candidate = strtoupper(trim($candidate));
        foreach ($hashes as $index => $hash) {
            if (is_string($hash) && Password::verify($candidate, $hash)) {
                unset($hashes[$index]);
                $remainingJson = (string) json_encode(array_values($hashes));
                return true;
            }
        }
        $remainingJson = (string) json_encode(array_values($hashes));
        return false;
    }

    private static function base32Encode(string $data): string
    {
        $bits = '';
        foreach (str_split($data) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }
        $output = '';
        foreach (str_split($bits, 5) as $chunk) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            $output .= self::ALPHABET[bindec($chunk)];
        }
        return $output;
    }

    private static function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret) ?? '');
        if ($secret === '') {
            return '';
        }
        $bits = '';
        foreach (str_split($secret) as $char) {
            $position = strpos(self::ALPHABET, $char);
            if ($position === false) {
                return '';
            }
            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }
        $output = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $output .= chr(bindec($byte));
            }
        }
        return $output;
    }
}
