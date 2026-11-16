<?php

declare(strict_types=1);

namespace Fortress\Plugin;

use Fortress\Core\App;
use Fortress\Core\Audit;
use Fortress\Core\Database;
use Fortress\Core\Demo;
use Fortress\Core\HttpException;
use Fortress\Core\I18n;
use Fortress\Core\Request;
use Fortress\Core\Response;
use Fortress\Core\Settings;
use Fortress\Core\View;

final class PluginManager
{
    /** @var array<string, array<string, mixed>> */
    private array $manifests = [];
    /** @var array<string, PluginApi> */
    private array $apis = [];
    /** @var array<string, string> */
    private array $errors = [];
    /** @var list<array{plugin: string, method: string, path: string, handler: callable}> */
    private array $routes = [];
    /** @var array<string, list<array{plugin: string, label: string, slug: string, handler: callable, order: int}>> */
    private array $adminMenus = [];
    /** @var array<string, true> */
    private array $loaded = [];

    public function __construct(private Database $db, private Request $request)
    {
        $this->discover();
    }

    public function discover(): void
    {
        $this->manifests = [];
        $this->errors = [];
        $directories = glob(FORTRESS_PLUGINS . '/*', GLOB_ONLYDIR) ?: [];
        sort($directories);

        foreach ($directories as $dir) {
            $name = basename($dir);
            $manifestPath = $dir . '/plugin.json';
            if (!is_file($manifestPath)) {
                continue;
            }
            $raw = @file_get_contents($manifestPath);
            if (!is_string($raw) || $raw === '') {
                $this->errors[$name] = 'Unreadable manifest.';
                continue;
            }
            $manifest = json_decode($raw, true);
            if (!is_array($manifest)) {
                $this->errors[$name] = 'Invalid JSON manifest.';
                continue;
            }
            $error = $this->validateManifest($name, $manifest);
            if ($error !== null) {
                $this->errors[$name] = $error;
                continue;
            }

            $entry = $dir . '/' . (string) $manifest['entry'];
            $entryHash = @hash_file('sha256', $entry);
            if (!is_string($entryHash) || $entryHash === '') {
                $this->errors[$name] = 'Unreadable entry file.';
                continue;
            }
            $checksum = hash('sha256', $raw . $entryHash);
            $manifest['_dir'] = $dir;
            $manifest['_checksum'] = $checksum;
            $this->manifests[$name] = $manifest;

            $now = now_iso();
            $existing = $this->db->fetch('SELECT * FROM plugins WHERE name = ?', [$name]);
            /* The demo database is read-only: discovery still lists the
               manifests, it just cannot record installed versions. */
            if (Demo::enabled()) {
                continue;
            }
            if ($existing === null) {
                $this->db->insert('plugins', [
                    'name' => $name,
                    'version' => (string) $manifest['version'],
                    'enabled' => 0,
                    'checksum' => $checksum,
                    'settings' => '{}',
                    'installed_at' => $now,
                    'updated_at' => $now,
                ]);
            } elseif (!hash_equals((string) ($existing['checksum'] ?? ''), $checksum)) {
                $this->db->update('plugins', [
                    'version' => (string) $manifest['version'],
                    'checksum' => $checksum,
                    'updated_at' => $now,
                ], ['name' => $name]);
            }
        }
    }

    public function loadEnabled(): void
    {
        $rows = $this->db->fetchAll('SELECT * FROM plugins WHERE enabled = 1 ORDER BY name ASC');
        foreach ($rows as $row) {
            $name = (string) $row['name'];
            if (!isset($this->manifests[$name])) {
                continue;
            }
            $manifest = $this->manifests[$name];
            try {
                $entry = FORTRESS_PLUGINS . '/' . $name . '/' . (string) $manifest['entry'];
                require_once $entry;
                $class = (string) $manifest['class'];
                if (!class_exists($class)) {
                    throw new \RuntimeException('Plugin class not found: ' . $class);
                }
                $plugin = new $class();
                if (!$plugin instanceof PluginInterface) {
                    throw new \RuntimeException('Plugin must implement PluginInterface.');
                }
                $api = new PluginApi($this, $name, $manifest, $this->db, $this->request);
                $this->apis[$name] = $api;
                $plugin->register($api);
                $this->loaded[$name] = true;
            } catch (\Throwable $e) {
                $this->errors[$name] = $e->getMessage();
                error_log('[plugin:' . $name . '] ' . $e->getMessage());
            }
        }
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        $rows = $this->db->fetchAll('SELECT * FROM plugins ORDER BY name ASC');
        $items = [];
        foreach ($rows as $row) {
            $name = (string) $row['name'];
            $manifest = $this->manifests[$name] ?? [];
            $settings = json_decode((string) ($row['settings'] ?? '{}'), true);
            $items[] = [
                'name' => $name,
                'version' => (string) $row['version'],
                'enabled' => (int) $row['enabled'] === 1,
                'loaded' => isset($this->loaded[$name]),
                'error' => $this->errors[$name] ?? null,
                'manifest' => $manifest,
                'title' => $this->title($manifest),
                'description' => $this->localized($manifest['description'] ?? ''),
                'author' => (string) ($manifest['author'] ?? ''),
                'capabilities' => is_array($manifest['capabilities'] ?? null) ? $manifest['capabilities'] : [],
                'requires' => is_array($manifest['requires'] ?? null) ? $manifest['requires'] : [],
                'settings' => is_array($settings) ? $settings : [],
                'installed_at' => $row['installed_at'],
                'updated_at' => $row['updated_at'],
            ];
        }
        return $items;
    }

    public function setEnabled(string $name, bool $enabled): bool
    {
        $row = $this->db->fetch('SELECT * FROM plugins WHERE name = ?', [$name]);
        if ($row === null) {
            return false;
        }
        $this->db->update('plugins', ['enabled' => $enabled ? 1 : 0, 'updated_at' => now_iso()], ['name' => $name]);
        Audit::log($this->db, $enabled ? 'plugin.enabled' : 'plugin.disabled', 'plugin:' . $name);
        return true;
    }

    /** @return array<string, mixed> */
    public function getSettings(string $name, array $defaults = []): array
    {
        $raw = $this->db->value('SELECT settings FROM plugins WHERE name = ?', [$name]);
        $stored = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($stored)) {
            $stored = [];
        }
        return $stored + $defaults;
    }

    /** @param array<string, mixed> $settings */
    public function saveSettings(string $name, array $settings): void
    {
        $this->db->update('plugins', [
            'settings' => (string) json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at' => now_iso(),
        ], ['name' => $name]);
        Audit::log($this->db, 'plugin.settings', 'plugin:' . $name);
    }

    public function registerRoute(string $plugin, string $method, string $path, callable $handler): void
    {
        $method = strtoupper($method);
        if (!in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            throw new \InvalidArgumentException('Unsupported HTTP method for plugin route.');
        }
        $path = '/' . trim($path, '/');
        if ($path === '/') {
            throw new \InvalidArgumentException('Plugin routes need a non-root path.');
        }
        $first = explode('/', trim($path, '/'))[0] ?? '';
        if (in_array(strtolower($first), ['admin', 'api', 'assets', 'media', 'install', 'install.php', 'theme.css', 'theme.js', 'blog', 'search', 'sitemap.xml', 'robots.txt', 'security.txt', 'health', 'en', 'fr', 'es', 'de', 'llms', 'llms.txt', 'llms-full.txt', 'live', 'cron', 'download', 'consent', 'ai', 'demo', 'demo-admin', 'demo-media', 'themes', 'extensions', 'documentation'], true)) {
            throw new \InvalidArgumentException('Reserved route prefix: ' . $first);
        }
        $this->routes[] = ['plugin' => $plugin, 'method' => $method, 'path' => $path, 'handler' => $handler];
    }

    /** @return list<array{plugin: string, method: string, path: string, handler: callable}> */
    public function routes(): array
    {
        return $this->routes;
    }

    public function registerAdminMenu(string $plugin, string $label, string $slug, callable $handler, int $order = 10): void
    {
        $slug = strtolower(trim($slug));
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1 || strlen($slug) > 40) {
            throw new \InvalidArgumentException('Invalid plugin admin page slug.');
        }
        $this->adminMenus[$plugin][] = [
            'plugin' => $plugin,
            'label' => $label,
            'slug' => $slug,
            'handler' => $handler,
            'order' => $order,
        ];
    }

    /** @return list<array{plugin: string, label: string, slug: string, url: string, order: int, title: string}> */
    public function adminMenus(): array
    {
        $items = [];
        foreach ($this->adminMenus as $plugin => $menus) {
            $manifest = $this->manifests[$plugin] ?? [];
            foreach ($menus as $menu) {
                $items[] = [
                    'plugin' => $plugin,
                    'label' => (string) $menu['label'],
                    'slug' => (string) $menu['slug'],
                    'url' => url('/admin/plugins/' . $plugin . '/' . $menu['slug']),
                    'order' => (int) $menu['order'],
                    'title' => $this->title($manifest),
                ];
            }
        }
        usort($items, static fn (array $a, array $b): int => [$a['order'], $a['label']] <=> [$b['order'], $b['label']]);
        return $items;
    }

    public function runAdminPage(string $plugin, string $slug, Request $request): Response
    {
        if (!isset($this->loaded[$plugin]) || !isset($this->adminMenus[$plugin])) {
            throw new HttpException(404);
        }
        $menu = null;
        foreach ($this->adminMenus[$plugin] as $candidate) {
            if ($candidate['slug'] === $slug) {
                $menu = $candidate;
                break;
            }
        }
        if ($menu === null) {
            throw new HttpException(404);
        }
        $result = ($menu['handler'])($request);
        if ($result instanceof Response) {
            return $result;
        }
        $html = is_string($result) ? $result : '';
        $manifest = $this->manifests[$plugin] ?? [];
        return Response::html(View::admin('admin/plugin-page', [
            'title' => (string) $menu['label'],
            'pluginBody' => $html,
            'pluginName' => $plugin,
            'pluginTitle' => $this->title($manifest),
        ]));
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    /** @return array<string, mixed>|null */
    public function manifest(string $name): ?array
    {
        return $this->manifests[$name] ?? null;
    }

    /** @return array<string, int> */
    public function hookReference(): array
    {
        return \Fortress\Core\Hooks::registered();
    }

    private function validateManifest(string $dirName, array $manifest): ?string
    {
        foreach (['name', 'version', 'entry', 'class', 'title'] as $required) {
            if (!isset($manifest[$required])) {
                return 'Missing required field: ' . $required;
            }
        }
        if ($manifest['name'] !== $dirName || preg_match('/^[a-z0-9][a-z0-9-]{1,63}$/', (string) $manifest['name']) !== 1) {
            return 'Plugin name must match its folder and use lowercase letters, digits and dashes.';
        }
        $entry = (string) $manifest['entry'];
        if ($entry !== basename($entry) || !str_ends_with($entry, '.php') || !is_file(FORTRESS_PLUGINS . '/' . $dirName . '/' . $entry)) {
            return 'Invalid entry file.';
        }
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_\\\\]*$/', (string) $manifest['class']) !== 1) {
            return 'Invalid plugin class name.';
        }
        $requires = is_array($manifest['requires'] ?? null) ? $manifest['requires'] : [];
        if (isset($requires['php']) && !self::satisfies(PHP_VERSION, (string) $requires['php'])) {
            return 'Requires PHP ' . $requires['php'];
        }
        if (isset($requires['cms']) && !self::satisfies(FORTRESS_VERSION, (string) $requires['cms'])) {
            return 'Requires Fortress CMS ' . $requires['cms'];
        }
        if (isset($manifest['title']) && !is_string($manifest['title']) && !is_array($manifest['title'])) {
            return 'Invalid title field.';
        }
        return null;
    }

    private function title(array $manifest): string
    {
        $title = $manifest['title'] ?? ($manifest['name'] ?? 'Plugin');
        return $this->localized($title);
    }

    private function localized(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }
        if (!is_array($value)) {
            return '';
        }
        $locale = I18n::locale();
        $default = Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        $result = $value[$locale] ?? $value[$default] ?? reset($value);
        return is_string($result) ? $result : '';
    }

    public static function satisfies(string $version, string $constraint): bool
    {
        $constraint = trim($constraint);
        if ($constraint === '' || $constraint === '*') {
            return true;
        }

        foreach (preg_split('/\s+/', $constraint) ?: [] as $token) {
            if ($token === '') {
                continue;
            }
            if (str_starts_with($token, '^')) {
                $base = substr($token, 1);
                $major = (int) explode('.', $base)[0];
                if (version_compare($version, $base, '<') || (int) explode('.', $version)[0] !== $major) {
                    return false;
                }
                continue;
            }
            if (str_starts_with($token, '~')) {
                $base = substr($token, 1);
                $parts = explode('.', $base);
                $upper = (int) $parts[0] . '.' . ((int) ($parts[1] ?? 0) + 1) . '.0';
                if (version_compare($version, $base, '<') || version_compare($version, $upper, '>=')) {
                    return false;
                }
                continue;
            }
            if (preg_match('/^(>=|<=|>|<|=)?\s*([0-9][0-9A-Za-z.\-]*)$/', $token, $m) !== 1) {
                continue;
            }
            $operator = $m[1] === '' ? '>=' : $m[1];
            if (!version_compare($version, $m[2], $operator)) {
                return false;
            }
        }
        return true;
    }
}
