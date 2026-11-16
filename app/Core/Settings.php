<?php

declare(strict_types=1);

namespace Fortress\Core;

final class Settings
{
    public const DEFAULTS = [
        'site_name' => 'Fortress CMS',
        'site_tagline' => 'The security-first micro CMS.',
        'site_description' => 'A fast, secure and multilingual PHP CMS with a first-class plugin API.',
        'footer_text' => '',
        'contact_email' => '',
        'default_locale' => 'en',
        'enabled_locales' => '["en","fr","es","de"]',
        'posts_per_page' => '9',
        'theme' => 'studio',
        'theme_tint' => 'azure',
        'home_mode' => 'landing',
        'landing_enabled' => '1',
        'force_https' => '0',
        'seo_index' => '1',
        'security_contact' => '',
        'require_2fa' => '0',
        'session_idle_minutes' => '45',
        'api_rate_limit' => '120',
        'upload_max_mb' => '10',
        'video_max_mb' => '50',
        'api_cors_origins' => '[]',
        'debug' => '0',

        /* AI engine — manual by default, like Drupal or WordPress. */
        'ai_enabled' => '0',
        'ai_provider' => 'openai',
        'ai_key_openai' => '',
        'ai_key_anthropic' => '',
        'ai_key_deepseek' => '',
        'ai_key_openrouter' => '',
        'ai_key_mistral' => '',
        'ai_model_openai' => 'gpt-4o-mini',
        'ai_model_anthropic' => 'claude-sonnet-4-5',
        'ai_model_deepseek' => 'deepseek-chat',
        'ai_model_openrouter' => 'openrouter/auto',
        'ai_model_mistral' => 'mistral-large-latest',
        'ai_temperature' => '0.7',
        'ai_max_tokens' => '2000',
        'ai_automation' => 'manual',
        'ai_tone' => '',
        'ai_autopilot_topics' => '',
        'ai_autopilot_per_run' => '1',
        'ai_autopilot_locales' => '["en"]',
        'ai_autopilot_lead_days' => '3',
        'ai_autopilot_publish' => '0',
        'ai_max_per_day' => '5',
        'ai_cron_token' => '',

        /* Machine-readable content for LLMs. */
        'llms_enabled' => '1',
        'llms_full' => '1',
        'llms_article_links' => '1',

        /* GDPR / ePrivacy consent. */
        'consent_enabled' => '1',
        'consent_version' => '1',
        'consent_categories' => '["preferences","analytics","marketing"]',
        'consent_policy_slug' => 'privacy',

        /* AI transparency: how machine-written content is announced. */
        'ai_disclosure' => 'badge',

        /* Live studio (video / podcast recorded in the browser). ~10 MB per
           minute of video at the encoder's 1.2 Mbit/s, so 30 min needs ~300 MB:
           the two caps are coherent out of the box. */
        'live_enabled' => '0',
        'live_video' => '1',
        'live_audio' => '1',
        'live_max_minutes' => '30',
        'live_max_mb' => '320',
        'live_retention_days' => '0',
    ];

    /** @var array<string, string>|null */
    private static ?array $cache = null;

    public static function load(Database $db): void
    {
        $rows = $db->fetchAll('SELECT skey, svalue FROM settings');
        $values = [];
        foreach ($rows as $row) {
            $values[(string) $row['skey']] = $row['svalue'] === null ? '' : (string) $row['svalue'];
        }
        self::$cache = $values + self::DEFAULTS;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }

    public static function get(string $key, ?string $default = null): string
    {
        self::$cache ??= self::DEFAULTS;
        $value = self::$cache[$key] ?? $default;
        if ($value === null) {
            return '';
        }
        return (string) $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key, $default ? '1' : '0');
        return in_array($value, ['1', 'true', 'on', 'yes'], true);
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = self::get($key, (string) $default);
        return is_numeric($value) ? (int) $value : $default;
    }

    /** @return list<string> */
    public static function jsonList(string $key): array
    {
        $decoded = json_decode(self::get($key, '[]'), true);
        if (!is_array($decoded)) {
            return [];
        }
        return array_values(array_filter(array_map(static fn ($v): string => (string) $v, $decoded), static fn (string $v): bool => $v !== ''));
    }

    public static function set(Database $db, string $key, string $value): void
    {
        self::$cache ??= self::DEFAULTS;
        $existing = $db->value('SELECT COUNT(*) FROM settings WHERE skey = ?', [$key]);
        if ((int) $existing > 0) {
            $db->update('settings', ['svalue' => $value], ['skey' => $key]);
        } else {
            $db->insert('settings', ['skey' => $key, 'svalue' => $value]);
        }
        self::$cache[$key] = $value;
    }

    /** @param array<string, scalar|null> $values */
    public static function setMany(Database $db, array $values): void
    {
        foreach ($values as $key => $value) {
            self::set($db, (string) $key, $value === null ? '' : (string) $value);
        }
    }

    /** @return list<string> */
    public static function enabledLocales(): array
    {
        $configured = self::jsonList('enabled_locales');
        $default = self::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        $locales = array_values(array_filter($configured, static fn (string $l): bool => in_array($l, FORTRESS_LOCALES, true)));
        if (!in_array($default, $locales, true)) {
            $locales[] = $default;
        }
        if ($locales === []) {
            $locales = [FORTRESS_DEFAULT_LOCALE];
        }
        return array_values(array_unique($locales));
    }
}
