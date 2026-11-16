<?php

declare(strict_types=1);

namespace Fortress\Core;

/**
 * GDPR / ePrivacy consent store.
 *
 * The visitor choice lives in a signed first-party cookie, so it survives page
 * caches and needs no session or database read on the hot path. Every decision
 * is also archived in `consent_log` (IP pseudonymised with an HMAC) because
 * accountability — being able to prove *when* and *what* was accepted — is the
 * part most consent banners get wrong.
 */
final class Consent
{
    public const COOKIE = 'fortress_consent';

    /** 180 days, the CNIL recommendation for a consent cookie. */
    public const LIFETIME = 15552000;

    /** Decisions accepted by the endpoint. */
    public const ACTIONS = ['all', 'essential', 'custom'];

    /**
     * Categories in disclosure order. `necessary` is a legitimate-interest
     * category and can never be switched off.
     *
     * @var array<string, array{required: bool}>
     */
    public const CATEGORIES = [
        'necessary' => ['required' => true],
        'preferences' => ['required' => false],
        'analytics' => ['required' => false],
        'marketing' => ['required' => false],
    ];

    public static function enabled(): bool
    {
        return Settings::bool('consent_enabled', true);
    }

    /** Policy revision: bumping it re-asks every visitor. */
    public static function version(): string
    {
        $version = trim(Settings::get('consent_version', '1'));

        return $version === '' ? '1' : mb_substr($version, 0, 20);
    }

    /** @return list<string> */
    public static function offered(): array
    {
        $configured = Settings::jsonList('consent_categories');
        $list = [];
        foreach (self::CATEGORIES as $category => $meta) {
            if ($meta['required'] || in_array($category, $configured, true)) {
                $list[] = $category;
            }
        }

        return $list;
    }

    /** Optional categories (everything but `necessary`). @return list<string> */
    public static function optional(): array
    {
        return array_values(array_filter(self::offered(), static fn (string $c): bool => !self::CATEGORIES[$c]['required']));
    }

    /** @return array{version: string, categories: list<string>, at: int}|null */
    public static function current(): ?array
    {
        $data = self::decode(Request::current()->cookies[self::COOKIE] ?? null);
        if ($data === null || (string) ($data['v'] ?? '') !== self::version()) {
            return null;
        }
        $categories = array_values(array_filter(
            array_map('strval', (array) ($data['c'] ?? [])),
            static fn (string $c): bool => isset(self::CATEGORIES[$c]) && in_array($c, self::offered(), true)
        ));

        return [
            'version' => (string) $data['v'],
            'categories' => $categories,
            'at' => (int) ($data['t'] ?? 0),
        ];
    }

    public static function decided(): bool
    {
        return self::current() !== null;
    }

    public static function allows(string $category): bool
    {
        if ((self::CATEGORIES[$category]['required'] ?? false) === true) {
            return true;
        }
        $current = self::current();

        return $current !== null && in_array($category, $current['categories'], true);
    }

    /** @return list<string> */
    public static function choices(): array
    {
        return self::current()['categories'] ?? [];
    }

    public static function encode(array $categories): string
    {
        $payload = (string) json_encode([
            'v' => self::version(),
            'c' => array_values(array_unique($categories)),
            't' => time(),
        ], JSON_UNESCAPED_SLASHES);
        $body = Str::base64UrlEncode($payload === '' ? '{}' : $payload);

        return $body . '.' . self::sign($body);
    }

    /** @return array<string, mixed>|null */
    public static function decode(?string $raw): ?array
    {
        if (!is_string($raw) || $raw === '' || !str_contains($raw, '.')) {
            return null;
        }
        [$body, $signature] = explode('.', $raw, 2);
        if (!hash_equals(self::sign($body), $signature)) {
            return null;
        }
        $json = Str::base64UrlDecode($body);
        if ($json === false) {
            return null;
        }
        $data = json_decode($json, true);

        return is_array($data) ? $data : null;
    }

    /** @param list<string> $categories */
    public static function remember(array $categories): void
    {
        $categories = array_values(array_unique(array_merge(
            ['necessary'],
            array_intersect($categories, self::offered())
        )));
        $value = self::encode($categories);
        if (!headers_sent()) {
            setcookie(self::COOKIE, $value, [
                'expires' => time() + self::LIFETIME,
                'path' => self::cookiePath(),
                'secure' => Request::current()->isSecure(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        $_COOKIE[self::COOKIE] = $value;
    }

    public static function forget(): void
    {
        if (!headers_sent()) {
            setcookie(self::COOKIE, '', [
                'expires' => time() - 42000,
                'path' => self::cookiePath(),
                'secure' => Request::current()->isSecure(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        unset($_COOKIE[self::COOKIE]);
    }

    /**
     * Archive a decision. Never throws: a logging failure must not break the
     * visitor's page.
     *
     * @param list<string> $categories
     */
    public static function record(array $categories, string $action): void
    {
        $db = App::$db;
        if ($db === null || !$db->tableExists('consent_log')) {
            return;
        }
        try {
            $db->insert('consent_log', [
                'at' => now_iso(),
                'policy_version' => self::version(),
                'categories' => (string) json_encode(array_values($categories)),
                'action' => mb_substr($action, 0, 20),
                'ip_hash' => self::ipHash(),
                'user_agent' => mb_substr((string) Request::current()->userAgent, 0, 190),
            ]);
        } catch (\Throwable) {
            // Consent proof is best effort; the cookie remains authoritative.
        }
    }

    /** @return array{total: int, full: int, essential: int, last: string} */
    public static function stats(): array
    {
        $db = App::$db;
        if ($db === null || !$db->tableExists('consent_log')) {
            return ['total' => 0, 'full' => 0, 'essential' => 0, 'last' => ''];
        }
        try {
            return [
                'total' => (int) $db->value('SELECT COUNT(*) FROM consent_log'),
                'full' => (int) $db->value("SELECT COUNT(*) FROM consent_log WHERE action = 'all'"),
                'essential' => (int) $db->value("SELECT COUNT(*) FROM consent_log WHERE action = 'essential'"),
                'last' => (string) $db->value('SELECT MAX(at) FROM consent_log'),
            ];
        } catch (\Throwable) {
            return ['total' => 0, 'full' => 0, 'essential' => 0, 'last' => ''];
        }
    }

    /** Keep 24 months of proof, then forget. */
    public static function prune(int $months = 24): void
    {
        $db = App::$db;
        if ($db === null || !$db->tableExists('consent_log')) {
            return;
        }
        try {
            $db->run('DELETE FROM consent_log WHERE at < ?', [gmdate('c', time() - $months * 30 * 86400)]);
        } catch (\Throwable) {
        }
    }

    public static function policyUrl(): string
    {
        $slug = trim(Settings::get('consent_policy_slug', ''));
        if ($slug === '' || !Str::validSlug($slug)) {
            return '';
        }
        try {
            if (Content::findBySlug($slug, I18n::locale()) === null) {
                return '';
            }
        } catch (\Throwable) {
            return '';
        }

        return url('/' . $slug) . (I18n::locale() === Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE) ? '' : '?lang=' . I18n::locale());
    }

    /** Rendered by the public layout after the footer. */
    public static function render(): string
    {
        if (!self::enabled()) {
            return '';
        }
        $current = self::current();

        return View::render('site/consent', [
            'consentCategories' => self::offered(),
            'consentDecided' => $current !== null,
            'consentChoices' => $current['categories'] ?? [],
            'consentPolicyUrl' => self::policyUrl(),
        ]);
    }

    private static function sign(string $body): string
    {
        return substr(hash_hmac('sha256', $body, self::key()), 0, 22);
    }

    private static function key(): string
    {
        $raw = (string) App::config('app_key', '');
        $decoded = base64_decode($raw, true);
        if ($decoded === false || strlen($decoded) < 16) {
            $decoded = hash('sha256', FORTRESS_STORAGE, true);
        }

        return hash_hkdf('sha256', $decoded, 32, 'fortress-consent-v1');
    }

    private static function ipHash(): string
    {
        return substr(hash_hmac('sha256', Request::current()->ip, self::key()), 0, 32);
    }

    private static function cookiePath(): string
    {
        $base = fortress_base_path();

        return $base === '' ? '/' : $base . '/';
    }
}
