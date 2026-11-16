<?php

declare(strict_types=1);

namespace Fortress\Core;

final class Password
{
    private const MIN_LENGTH = 12;
    private const MAX_LENGTH = 200;

    private const COMMON = [
        'password', 'password1', 'password123', '123456', '12345678', '123456789',
        'qwerty', 'qwerty123', 'azerty', 'azerty123', 'admin', 'admin123', 'administrator',
        'letmein', 'welcome', 'welcome1', 'iloveyou', 'monkey', 'dragon', 'sunshine',
        'princess', 'football', 'baseball', 'abc123', 'passw0rd', 'p@ssw0rd', 'motdepasse',
        'contraseña', 'passwort', 'changeme', 'secret', 'test1234', 'fortress', 'micocms',
    ];

    public static function hash(string $password): string
    {
        $hash = password_hash($password, self::algo(), self::options());
        if (!is_string($hash) || $hash === '') {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        }
        if (!is_string($hash) || $hash === '') {
            throw new \RuntimeException('Password hashing is unavailable.');
        }
        return $hash;
    }

    public static function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public static function verifyDummy(string $password): void
    {
        static $dummy = null;
        if ($dummy === null) {
            $dummy = password_hash(bin2hex(random_bytes(16)), self::algo(), self::options());
        }
        password_verify($password, $dummy);
    }

    public static function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, self::algo(), self::options());
    }

    /** @return list<string> */
    public static function validate(string $password, string $email = '', string $name = ''): array
    {
        $errors = [];
        $length = mb_strlen($password);

        if ($length < self::MIN_LENGTH) {
            $errors[] = t('validation.password_min', [':min' => (string) self::MIN_LENGTH]);
        }
        if ($length > self::MAX_LENGTH) {
            $errors[] = t('validation.password_max', [':max' => (string) self::MAX_LENGTH]);
        }
        if (in_array(Str::lower($password), self::COMMON, true)) {
            $errors[] = t('validation.password_common');
        }
        if ($email !== '') {
            $local = explode('@', Str::lower($email))[0] ?? '';
            if (strlen($local) >= 3 && str_contains(Str::lower($password), $local)) {
                $errors[] = t('validation.password_email');
            }
        }
        if ($name !== '' && mb_strlen(trim($name)) >= 3 && Str::lower($password) === Str::lower(trim($name))) {
            $errors[] = t('validation.password_name');
        }
        if (preg_match('/^(.)\1+$/u', $password) === 1) {
            $errors[] = t('validation.password_repeated');
        }

        return $errors;
    }

    public static function strength(string $password): int
    {
        $score = 0;
        $length = mb_strlen($password);
        if ($length >= 8) {
            $score++;
        }
        if ($length >= 12) {
            $score++;
        }
        if ($length >= 16) {
            $score++;
        }
        if (preg_match('/[a-z]/', $password) && preg_match('/[A-Z]/', $password)) {
            $score++;
        }
        if (preg_match('/\d/', $password) && preg_match('/[^A-Za-z0-9]/', $password)) {
            $score++;
        }
        return min(4, $score);
    }

    private static function algo(): string|int
    {
        if (function_exists('password_algos') && in_array('argon2id', password_algos(), true)) {
            return PASSWORD_ARGON2ID;
        }
        return PASSWORD_BCRYPT;
    }

    /** @return array<string, int> */
    private static function options(): array
    {
        if (self::algo() === PASSWORD_BCRYPT) {
            return ['cost' => 12];
        }
        return ['memory_cost' => 65536, 'time_cost' => 4, 'threads' => 2];
    }
}
