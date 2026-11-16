<?php

declare(strict_types=1);

namespace Fortress\Core;

final class View
{
    /** @param array<string, mixed> $data */
    public static function render(string $template, array $data = [], ?string $layout = null): string
    {
        $content = self::evaluate($template, $data);
        if ($layout !== null) {
            $data['content'] = $content;
            return self::evaluate($layout, $data);
        }
        return $content;
    }

    /** @param array<string, mixed> $data */
    public static function site(string $template, array $data = []): string
    {
        $locale = I18n::locale();
        $siteName = Settings::get('site_name', 'Fortress CMS');

        $defaultLinks = [];
        $defaultLocale = Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        foreach (Settings::enabledLocales() as $candidate) {
            $defaultLinks[$candidate] = $candidate === $defaultLocale ? url('/') : url('/' . $candidate);
        }

        $seo = array_merge([
            'title' => $siteName,
            'description' => Settings::get('site_description'),
            'canonical' => absolute_url(Request::current()->path),
            'robots' => Settings::bool('seo_index', true) ? 'index,follow' : 'noindex,nofollow',
            'type' => 'website',
            'image' => '',
            'published_at' => null,
            'modified_at' => null,
        ], is_array($data['seo'] ?? null) ? $data['seo'] : []);

        if (($seo['title'] ?? '') === '' || $seo['title'] === $siteName) {
            $seo['title'] = $siteName . ' — ' . Settings::get('site_tagline');
        } elseif (!str_contains((string) $seo['title'], $siteName)) {
            $seo['title'] = $seo['title'] . ' — ' . $siteName;
        }

        $data['seo'] = $seo;

        try {
            $navPages = Content::menu($locale);
        } catch (\Throwable) {
            $navPages = [];
        }

        return self::render($template, $data + [
            'locale' => $locale,
            'siteName' => $siteName,
            'siteTagline' => Settings::get('site_tagline'),
            'footerText' => Settings::get('footer_text'),
            'contactEmail' => Settings::get('contact_email'),
            'navPages' => $navPages,
            'languageLinks' => $defaultLinks,
            'jsonLd' => [],
            'bodyClass' => '',
        ], 'layout');
    }

    /** @param array<string, mixed> $data */
    public static function admin(string $template, array $data = []): string
    {
        $user = Auth::user();
        $isAdmin = Auth::isAdmin();
        $plugins = App::$plugins;
        $pluginMenus = $plugins !== null ? $plugins->adminMenus() : [];
        $flashes = Session::flashes();

        return self::render($template, $data + [
            'user' => $user,
            'isAdmin' => $isAdmin,
            'flashes' => $flashes,
            'pluginMenus' => $pluginMenus,
            'currentPath' => Request::current()->path,
            'siteName' => Settings::get('site_name', 'Fortress CMS'),
            'version' => FORTRESS_VERSION,
            'require2fa' => Settings::bool('require_2fa') && $user !== null && (int) ($user['totp_enabled'] ?? 0) === 0,
        ], 'admin/layout');
    }

    /** @param array<string, mixed> $data */
    public static function plugin(string $plugin, string $template, array $data = []): string
    {
        if (preg_match('/^[a-z0-9][a-z0-9-]{1,63}$/', $plugin) !== 1) {
            throw new \RuntimeException('Invalid plugin name.');
        }
        if (preg_match('/^[A-Za-z0-9_\/-]+$/', $template) !== 1 || str_contains($template, '..')) {
            throw new \RuntimeException('Invalid plugin template.');
        }
        $file = FORTRESS_PLUGINS . '/' . $plugin . '/views/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('Plugin template not found.');
        }
        return self::evaluateFile($file, $data);
    }

    public static function httpError(int $status, string $message, bool $isAdmin = false): string
    {
        $title = HttpException::reason($status);
        if ($isAdmin && Auth::check()) {
            try {
                return self::admin('admin/error', [
                    'title' => $title,
                    'status' => $status,
                    'message' => $message,
                ]);
            } catch (\Throwable) {
                // Fall back to the standalone page.
            }
        }
        if (App::$db !== null) {
            try {
                return self::site('errors/error', [
                    'title' => $title,
                    'status' => $status,
                    'message' => $message,
                    'seo' => ['title' => $title, 'robots' => 'noindex,nofollow'],
                ]);
            } catch (\Throwable) {
                // Fall back to the standalone page.
            }
        }
        return self::fatalError($status, $title, $message);
    }

    public static function fatalError(int $status, string $title, string $message = ''): string
    {
        $nonce = App::$nonce !== '' ? App::$nonce : base64_encode(random_bytes(8));
        $safeTitle = e($title);
        $safeMessage = e($message !== '' ? $message : t('error.generic'));
        $home = e(url('/'));
        $css = e(asset('site.css'));
        return <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>{$safeTitle}</title>
<link rel="stylesheet" href="{$css}">
<style nonce="{$nonce}">body{display:grid;place-items:center;min-height:100vh;margin:0;background:#fff;color:#0b0d10;font-family:system-ui,sans-serif}.fatal{max-width:44rem;padding:2rem;border-left:3px solid #0a66c2}.fatal h1{font-size:2rem;letter-spacing:-.03em}.fatal p{color:#454c58}.fatal a{color:#0a66c2}</style>
</head>
<body><main class="fatal"><p><strong>Fortress CMS</strong></p><h1>{$safeTitle}</h1><p>{$safeMessage}</p><p><a href="{$home}">← Home</a></p></main></body>
</html>
HTML;
    }

    /** @param array<string, mixed> $data */
    private static function evaluate(string $template, array $data): string
    {
        return self::evaluateFile(Theme::resolve($template), $data);
    }

    /** @param array<string, mixed> $data */
    private static function evaluateFile(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include $file;
            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
