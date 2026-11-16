<?php

declare(strict_types=1);

namespace Fortress\Core;

final class I18n
{
    private const NAMES = [
        'en' => ['English', 'English'],
        'fr' => ['Français', 'French'],
        'es' => ['Español', 'Spanish'],
        'de' => ['Deutsch', 'German'],
    ];

    private const MONTHS = [
        'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        'fr' => ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'],
        'es' => ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'],
        'de' => ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'],
    ];

    private static string $locale = FORTRESS_DEFAULT_LOCALE;
    private static string $fallback = FORTRESS_DEFAULT_LOCALE;
    /** @var array<string, string>|null */
    private static ?array $messages = null;
    /** @var array<string, string>|null */
    private static ?array $fallbackMessages = null;

    public static function init(?string $requested = null, ?string $default = null): string
    {
        $default = self::valid($default) ? (string) $default : FORTRESS_DEFAULT_LOCALE;

        $candidates = [
            self::valid($requested) ? $requested : null,
            self::valid(isset($_GET['lang']) && is_string($_GET['lang']) ? $_GET['lang'] : null) ? $_GET['lang'] : null,
            self::valid(isset($_COOKIE['fortress_lang']) && is_string($_COOKIE['fortress_lang']) ? $_COOKIE['fortress_lang'] : null) ? $_COOKIE['fortress_lang'] : null,
            isset($_SESSION['_locale']) && is_string($_SESSION['_locale']) && self::valid($_SESSION['_locale']) ? $_SESSION['_locale'] : null,
            $default,
        ];

        $locale = FORTRESS_DEFAULT_LOCALE;
        foreach ($candidates as $candidate) {
            if (is_string($candidate) && self::valid($candidate)) {
                $locale = $candidate;
                break;
            }
        }

        $enabled = Settings::enabledLocales();
        if (!in_array($locale, $enabled, true)) {
            $locale = in_array($default, $enabled, true) ? $default : ($enabled[0] ?? FORTRESS_DEFAULT_LOCALE);
        }

        self::$fallback = FORTRESS_DEFAULT_LOCALE;
        self::setLocale($locale);

        if (isset($_GET['lang']) && self::valid($_GET['lang']) && !headers_sent()) {
            setcookie('fortress_lang', $locale, [
                'expires' => time() + 31536000,
                'path' => fortress_base_path() === '' ? '/' : fortress_base_path() . '/',
                'secure' => Request::current()->isSecure(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            $_COOKIE['fortress_lang'] = $locale;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_locale'] = $locale;
        }

        return $locale;
    }

    public static function setLocale(string $locale): void
    {
        if (!self::valid($locale)) {
            $locale = self::$fallback;
        }
        self::$locale = $locale;
        self::$messages = null;
        self::$fallbackMessages = null;
        self::load();
    }

    public static function locale(): string
    {
        return self::$locale;
    }

    public static function valid(?string $locale): bool
    {
        return is_string($locale) && in_array($locale, FORTRESS_LOCALES, true);
    }

    public static function available(): array
    {
        return self::NAMES;
    }

    public static function nativeName(string $locale): string
    {
        return self::NAMES[$locale][0] ?? strtoupper($locale);
    }

    public static function englishName(string $locale): string
    {
        return self::NAMES[$locale][1] ?? strtoupper($locale);
    }

    public static function t(string $key, array $replace = [], ?string $locale = null): string
    {
        if ($locale !== null && self::valid($locale) && $locale !== self::$locale) {
            $messages = self::loadFor($locale);
            $fallback = self::loadFor(self::$fallback);
        } else {
            self::load();
            $messages = self::$messages ?? [];
            $fallback = self::$fallbackMessages ?? [];
        }

        $line = $messages[$key] ?? $fallback[$key] ?? $key;
        if ($replace !== []) {
            $pairs = [];
            foreach ($replace as $name => $value) {
                $pairs[':' . ltrim((string) $name, ':')] = (string) $value;
            }
            $line = strtr($line, $pairs);
        }
        return $line;
    }

    public static function has(string $key): bool
    {
        self::load();
        return isset(self::$messages[$key]) || isset(self::$fallbackMessages[$key]);
    }

    public static function date(?string $iso, string $style = 'medium'): string
    {
        if ($iso === null || $iso === '') {
            return '';
        }
        $timestamp = strtotime($iso);
        if ($timestamp === false) {
            return '';
        }
        $month = self::MONTHS[self::$locale][(int) date('n', $timestamp) - 1] ?? date('F', $timestamp);
        $day = (int) date('j', $timestamp);
        $year = date('Y', $timestamp);
        if (self::$locale === 'en') {
            return $style === 'short' ? substr($month, 0, 3) . ' ' . $day . ', ' . $year : $month . ' ' . $day . ', ' . $year;
        }
        return $day . ' ' . $month . ' ' . $year;
    }

    /** @return array<string, string> */
    private static function loadFor(string $locale): array
    {
        $file = FORTRESS_APP . '/lang/' . $locale . '.php';
        if (!is_file($file)) {
            return [];
        }
        $data = require $file;
        return is_array($data) ? array_filter($data, 'is_string') : [];
    }

    private static function load(): void
    {
        if (self::$messages !== null && self::$fallbackMessages !== null) {
            return;
        }
        self::$messages = self::loadFor(self::$locale);
        self::$fallbackMessages = self::$locale === self::$fallback ? self::$messages : self::loadFor(self::$fallback);
    }
}
