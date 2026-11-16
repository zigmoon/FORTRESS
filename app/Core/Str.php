<?php

declare(strict_types=1);

namespace Fortress\Core;

final class Str
{
    /** Reserved first segments that must never be used as a content slug. */
    public const RESERVED_SLUGS = [
        'admin', 'api', 'assets', 'install', 'install.php', 'media', 'blog', 'search',
        'sitemap.xml', 'robots.txt', 'security.txt', 'theme.css', 'theme.js', 'health',
        'fr', 'es', 'de', 'en', 'well-known', 'feed', 'rss', 'login', 'logout',
        'llms', 'llms.txt', 'llms-full.txt', 'live', 'cron', 'download', 'consent', 'ai',
        'demo-admin', 'demo', 'demo-media', 'themes', 'extensions', 'documentation',
    ];

    public static function lower(string $value): string
    {
        return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    }

    public static function slug(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if ($converted !== false && $converted !== '') {
                $value = $converted;
            }
        }

        $map = [
            'ß' => 'ss', 'æ' => 'ae', 'œ' => 'oe', 'ø' => 'o', 'đ' => 'd', 'ł' => 'l',
            'ñ' => 'n', 'ç' => 'c', 'ü' => 'u', 'ö' => 'o', 'ä' => 'a',
        ];
        $value = strtr(self::lower($value), $map);
        $value = preg_replace('/[^a-z0-9]+/u', '-', $value) ?? '';
        $value = trim($value, '-');
        $value = preg_replace('/-{2,}/', '-', $value) ?? '';

        return rtrim(mb_substr($value, 0, 120), '-');
    }

    public static function uniqueSlug(string $slug): string
    {
        $slug = self::slug($slug);
        if ($slug === '') {
            $slug = 'item';
        }
        if (in_array($slug, self::RESERVED_SLUGS, true)) {
            $slug .= '-page';
        }
        return $slug;
    }

    public static function validSlug(string $slug): bool
    {
        return $slug !== ''
            && strlen($slug) <= 120
            && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) === 1
            && !in_array($slug, self::RESERVED_SLUGS, true);
    }

    public static function limit(string $text, int $limit, string $end = '…'): string
    {
        if ($limit <= 0) {
            return '';
        }
        if (mb_strlen($text) <= $limit) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, $limit)) . $end;
    }

    public static function random(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $value): string|false
    {
        return base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4), true);
    }

    public static function plain(string $html, int $limit = 0): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        $text = trim($text);
        return $limit > 0 ? self::limit($text, $limit) : $text;
    }

    public static function words(string $text): int
    {
        $words = preg_split('/\s+/u', trim(strip_tags($text)), -1, PREG_SPLIT_NO_EMPTY);
        return is_array($words) ? count($words) : 0;
    }

    public static function readingTime(string $text): int
    {
        return max(1, (int) ceil(self::words($text) / 200));
    }

    public static function isValidEmail(string $email): bool
    {
        return strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function normalizeEmail(string $email): string
    {
        return self::lower(trim($email));
    }

    public static function maskEmail(string $email): string
    {
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return '***';
        }
        $local = $parts[0];
        $visible = mb_substr($local, 0, 1);
        return $visible . str_repeat('*', max(3, mb_strlen($local) - 1)) . '@' . $parts[1];
    }

    public static function sanitizeFilename(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', $name) ?? 'file';
        $name = trim($name, '-.');
        return $name === '' ? 'file' : mb_substr($name, 0, 120);
    }

    /** Ensure a redirect target is local (no open redirect). */
    public static function safeRedirect(?string $target): string
    {
        $target = $target ?? '';
        if ($target === '' || $target[0] !== '/' || str_starts_with($target, '//')) {
            return '/admin';
        }
        if (str_contains($target, "\n") || str_contains($target, "\r")) {
            return '/admin';
        }
        return $target;
    }
}
