<?php

declare(strict_types=1);

namespace Fortress\Core;

final class Theme
{
    /**
     * Accent tints. The theme decides structure, the tint decides the single
     * colour used across the public site and the back office.
     */
    public const TINTS = [
        'azure' => ['hex' => '#0a66ff', 'dark' => '#0043c8', 'soft' => '#e9f0ff'],
        'ink' => ['hex' => '#0b0d10', 'dark' => '#000000', 'soft' => '#f1f2f4'],
        'emerald' => ['hex' => '#00a06b', 'dark' => '#00714c', 'soft' => '#e4f7f0'],
        'violet' => ['hex' => '#6a3cff', 'dark' => '#4720d6', 'soft' => '#efeaff'],
    ];

    public static function tint(): string
    {
        $value = Settings::get('theme_tint', 'azure');

        return isset(self::TINTS[$value]) ? $value : 'azure';
    }

    /** @return list<array{name: string, hex: string}> */
    public static function tints(): array
    {
        $list = [];
        foreach (self::TINTS as $name => $definition) {
            $list[] = [
                'name' => $name,
                'hex' => $definition['hex'],
                'label' => t('theme.tint_' . $name),
            ];
        }

        return $list;
    }

    /** @return list<array{name: string, title: string, version: string, author: string, description: string}> */
    public static function all(): array
    {
        $themes = [];
        foreach (glob(FORTRESS_APP . '/themes/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $file = $dir . '/theme.json';
            if (!is_file($file)) {
                continue;
            }
            $meta = json_decode((string) file_get_contents($file), true);
            if (!is_array($meta)) {
                continue;
            }
            $themes[] = [
                'name' => basename($dir),
                'title' => (string) ($meta['title'] ?? basename($dir)),
                'version' => (string) ($meta['version'] ?? '1.0.0'),
                'author' => (string) ($meta['author'] ?? ''),
                'description' => (string) ($meta['description'] ?? ''),
                'scheme' => ($meta['scheme'] ?? 'light') === 'dark' ? 'dark' : 'light',
            ];
        }
        usort($themes, static fn (array $a, array $b): int => strcmp($a['title'], $b['title']));
        return $themes;
    }

    /** Themes that were renamed: a stored name keeps working after an upgrade. */
    private const ALIASES = [
        'midnight' => 'photo',
    ];

    public static function current(): string
    {
        $requested = Settings::get('theme', 'aurora');
        $requested = self::ALIASES[$requested] ?? $requested;
        foreach (self::all() as $theme) {
            if ($theme['name'] === $requested && is_file(FORTRESS_APP . '/themes/' . $requested . '/theme.css')) {
                return $requested;
            }
        }
        return 'aurora';
    }

    /** @return array<string, mixed> */
    public static function meta(): array
    {
        $file = FORTRESS_APP . '/themes/' . self::current() . '/theme.json';
        $meta = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];
        return is_array($meta) ? $meta : [];
    }

    public static function resolve(string $template): string
    {
        if (preg_match('/^[A-Za-z0-9_\/-]+$/', $template) !== 1 || str_contains($template, '..')) {
            throw new \RuntimeException('Invalid template name.');
        }
        $override = FORTRESS_APP . '/themes/' . self::current() . '/views/' . $template . '.php';
        if (is_file($override)) {
            return $override;
        }
        $core = FORTRESS_APP . '/views/' . $template . '.php';
        if (!is_file($core)) {
            throw new \RuntimeException('Template not found: ' . $template);
        }
        return $core;
    }

    public static function serve(string $file): Response
    {
        if (!in_array($file, ['theme.css', 'theme.js'], true)) {
            throw new HttpException(404);
        }
        $path = FORTRESS_APP . '/themes/' . self::current() . '/' . $file;
        if (!is_file($path)) {
            throw new HttpException(404);
        }
        $mime = $file === 'theme.css' ? 'text/css; charset=utf-8' : 'text/javascript; charset=utf-8';
        $response = Response::file($path, $mime, false, $file, 3600);
        return $response->withHeader('X-Content-Type-Options', 'nosniff');
    }

    /** The scheme a theme ships by default: 'light' or 'dark'. */
    public static function scheme(string $name): string
    {
        foreach (self::all() as $theme) {
            if ($theme['name'] === $name) {
                return $theme['scheme'];
            }
        }
        return 'light';
    }

    /**
     * Is this a theme that actually ships a stylesheet? Guards the demo routes,
     * which take the theme name from the URL.
     */
    public static function exists(string $name): bool
    {
        if (preg_match('/^[a-z0-9][a-z0-9-]{1,40}$/', $name) !== 1) {
            return false;
        }
        foreach (self::all() as $theme) {
            if ($theme['name'] === $name) {
                return is_file(FORTRESS_APP . '/themes/' . $name . '/theme.css');
            }
        }
        return false;
    }

    /** Serve the stylesheet of a named theme, whatever the active one is. */
    public static function serveFor(string $name, string $file): Response
    {
        if (!in_array($file, ['theme.css', 'theme.js'], true) || !self::exists($name)) {
            throw new HttpException(404);
        }
        $path = FORTRESS_APP . '/themes/' . $name . '/' . $file;
        if (!is_file($path)) {
            throw new HttpException(404);
        }
        $mime = $file === 'theme.css' ? 'text/css; charset=utf-8' : 'text/javascript; charset=utf-8';
        return Response::file($path, $mime, false, $file, 3600)
            ->withHeader('X-Content-Type-Options', 'nosniff');
    }
}
