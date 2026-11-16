<?php

declare(strict_types=1);

namespace Fortress\Plugin;

use Fortress\Core\Auth;
use Fortress\Core\Csrf;
use Fortress\Core\Database;
use Fortress\Core\Hooks;
use Fortress\Core\HttpException;
use Fortress\Core\I18n;
use Fortress\Core\Media;
use Fortress\Core\RateLimiter;
use Fortress\Core\Request;
use Fortress\Core\Response;
use Fortress\Core\Settings;
use Fortress\Core\Str;
use Fortress\Core\View;

/**
 * The public API handed to every plugin.
 *
 * Plugins are trusted PHP code installed by an administrator, but this API
 * keeps them away from core internals and gives them safe, documented
 * primitives (hooks, routes, settings, storage, i18n, responses).
 */
final class PluginApi
{
    public function __construct(
        private PluginManager $manager,
        private string $pluginName,
        private array $manifest,
        private Database $db,
        private Request $request
    ) {
    }

    public function name(): string
    {
        return $this->pluginName;
    }

    /** @return array<string, mixed> */
    public function manifest(): array
    {
        return $this->manifest;
    }

    public function addAction(string $hook, callable $callback, int $priority = 10): void
    {
        Hooks::addAction($hook, $callback, $priority);
    }

    public function addFilter(string $hook, callable $callback, int $priority = 10): void
    {
        Hooks::addFilter($hook, $callback, $priority);
    }

    public function doAction(string $hook, mixed ...$args): void
    {
        Hooks::doAction($hook, ...$args);
    }

    public function applyFilters(string $hook, mixed $value, mixed ...$args): mixed
    {
        return Hooks::applyFilters($hook, $value, ...$args);
    }

    /**
     * Register a public route. Reserved prefixes (admin, api, assets, media)
     * cannot be claimed by plugins.
     */
    public function route(string $method, string $path, callable $handler): void
    {
        $this->manager->registerRoute($this->pluginName, $method, $path, $handler);
    }

    /**
     * Register a page in the admin panel. It becomes available at
     * /admin/plugins/{plugin}/{slug}.
     */
    public function adminMenu(string $label, string $slug, callable $handler, int $order = 10): void
    {
        $this->manager->registerAdminMenu($this->pluginName, $label, $slug, $handler, $order);
    }

    /** @return array<string, mixed> */
    public function settings(array $defaults = []): array
    {
        return $this->manager->getSettings($this->pluginName, $defaults);
    }

    /** @param array<string, mixed> $settings */
    public function saveSettings(array $settings): void
    {
        $this->manager->saveSettings($this->pluginName, $settings);
    }

    public function db(): Database
    {
        return $this->db;
    }

    public function request(): Request
    {
        return $this->request;
    }

    public function user(): ?array
    {
        $user = Auth::user();
        if ($user === null) {
            return null;
        }
        unset($user['password_hash'], $user['totp_secret'], $user['recovery_codes'], $user['session_version']);
        return $user;
    }

    public function url(string $path = '/'): string
    {
        return url($path);
    }

    public function absoluteUrl(string $path = '/'): string
    {
        return absolute_url($path);
    }

    public function locale(): string
    {
        return I18n::locale();
    }

    /** @param array<string, string|int> $replace */
    public function t(string $key, array $replace = [], ?string $locale = null): string
    {
        $locale = $locale ?? I18n::locale();
        static $cache = [];
        $cacheKey = $this->pluginName . ':' . $locale;
        if (!isset($cache[$cacheKey])) {
            $file = FORTRESS_PLUGINS . '/' . $this->pluginName . '/lang/' . preg_replace('/[^a-z]/', '', $locale) . '.php';
            $fallback = FORTRESS_PLUGINS . '/' . $this->pluginName . '/lang/en.php';
            $messages = is_file($file) ? require $file : [];
            $fallbackMessages = is_file($fallback) ? require $fallback : [];
            $cache[$cacheKey] = array_merge(is_array($fallbackMessages) ? $fallbackMessages : [], is_array($messages) ? $messages : []);
        }
        $line = (string) ($cache[$cacheKey][$key] ?? $key);
        $pairs = [];
        foreach ($replace as $name => $value) {
            $pairs[':' . ltrim((string) $name, ':')] = (string) $value;
        }
        return $pairs === [] ? $line : strtr($line, $pairs);
    }

    /** Render a template from plugins/{name}/views. */
    public function view(string $template, array $data = []): string
    {
        return View::plugin($this->pluginName, $template, $data + ['api' => $this]);
    }

    /** Render a full public page (site layout) with trusted plugin HTML. */
    public function renderSite(string $title, string $contentHtml, array $seo = []): Response
    {
        $html = View::site('site/plugin-page', [
            'title' => $title,
            'content' => $contentHtml,
            'seo' => $seo,
        ]);
        return Response::html($html);
    }

    public function json(mixed $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    public function html(string $html, int $status = 200): Response
    {
        return Response::html($html, $status);
    }

    public function redirect(string $path, int $status = 302): Response
    {
        return Response::redirect(Str::safeRedirect($path), $status);
    }

    public function csrfToken(): string
    {
        return Csrf::token();
    }

    public function verifyCsrf(): void
    {
        Csrf::verify($this->request);
    }

    /** @return array{allowed: bool, remaining: int, retry_after: int, hits: int} */
    public function rateLimit(string $bucket, int $limit, int $window): array
    {
        return RateLimiter::hit($this->db, 'plugin:' . $this->pluginName . ':' . $bucket, $limit, $window);
    }

    public function storagePath(): string
    {
        $dir = FORTRESS_STORAGE . '/plugin-data/' . $this->pluginName;
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        return $dir;
    }

    public function mediaUrl(int $id): ?string
    {
        $media = Media::find($id);
        return $media === null ? null : Media::url($media);
    }

    public function settingsValue(string $key, string $default = ''): string
    {
        $settings = $this->settings();
        $value = $settings[$key] ?? $default;
        return is_scalar($value) ? (string) $value : $default;
    }

    public function option(string $key, ?string $default = null): string
    {
        return Settings::get($key, $default);
    }

    public function log(string $message, array $context = []): void
    {
        $suffix = $context === [] ? '' : ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        error_log('[plugin:' . $this->pluginName . '] ' . $message . $suffix);
    }

    public function throwNotFound(): never
    {
        throw new HttpException(404);
    }
}
