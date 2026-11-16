<?php

declare(strict_types=1);

namespace Fortress\Core;

final class Request
{
    private static ?self $current = null;

    /** @var array<string, mixed> */
    public readonly array $query;
    /** @var array<string, mixed> */
    public readonly array $post;
    /** @var array<string, mixed> */
    public readonly array $cookies;
    /** @var array<string, mixed> */
    public readonly array $files;
    /** @var array<string, string> */
    public readonly array $headers;
    public readonly string $method;
    public string $path;
    public readonly string $ip;
    public readonly string $userAgent;

    private function __construct()
    {
        $this->method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $this->query = $_GET;
        $this->cookies = $_COOKIE;
        $this->files = $_FILES;
        $this->headers = self::readHeaders();
        $this->post = self::readBody();
        $this->path = self::resolvePath();
        $this->ip = self::resolveIp();
        $this->userAgent = mb_substr((string) ($this->headers['user-agent'] ?? ''), 0, 255);
    }

    /**
     * Form posts come from $_POST; JSON payloads (AI studio, live studio) are
     * decoded here so every controller can keep using input()/boolean().
     *
     * @return array<string, mixed>
     */
    private function readBody(): array
    {
        if ($_POST !== []) {
            return $_POST;
        }
        $contentType = strtolower((string) ($this->headers['content-type'] ?? ''));
        if (!str_contains($contentType, 'application/json')) {
            return [];
        }
        $raw = file_get_contents('php://input');
        if (!is_string($raw) || $raw === '' || strlen($raw) > 2 * 1024 * 1024) {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public static function capture(): self
    {
        self::$current = new self();
        return self::$current;
    }

    public static function current(): self
    {
        return self::$current ??= new self();
    }

    public static function setCurrent(self $request): void
    {
        self::$current = $request;
    }

    /**
     * Point this request at another route without touching anything else.
     * Used by the public panel demo: /demo-admin/content is dispatched as
     * /admin/content, so the demo runs the real controllers and templates.
     */
    public function rebasePath(string $path): void
    {
        $this->path = '/' . ltrim($path, '/');
    }

    public static function basePath(): string
    {
        return fortress_base_path();
    }

    /** @return array<string, string> */
    private static function readHeaders(): array
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = (string) $value;
            }
        }
        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['content-type'] = (string) $_SERVER['CONTENT_TYPE'];
        }
        if (isset($_SERVER['CONTENT_LENGTH'])) {
            $headers['content-length'] = (string) $_SERVER['CONTENT_LENGTH'];
        }
        return $headers;
    }

    private static function resolvePath(): string
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) ? rawurldecode($path) : '/';

        $base = self::basePath();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }

        $path = '/' . ltrim($path, '/');
        $path = preg_replace('#/+#', '/', $path) ?? '/';
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }
        if (str_contains($path, "\0") || str_contains($path, '..')) {
            return '/__invalid__';
        }
        return $path === '' ? '/' : $path;
    }

    private static function resolveIp(): string
    {
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $trusted = (array) App::config('security.trusted_proxies', []);
        $forwarded = (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');

        if ($trusted !== [] && in_array($remote, $trusted, true) && $forwarded !== '') {
            foreach (explode(',', $forwarded) as $candidate) {
                $candidate = trim($candidate);
                if (filter_var($candidate, FILTER_VALIDATE_IP) !== false) {
                    return $candidate;
                }
            }
        }
        return filter_var($remote, FILTER_VALIDATE_IP) !== false ? $remote : '0.0.0.0';
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function isSecure(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        $trusted = (array) App::config('security.trusted_proxies', []);
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        if ($trusted !== [] && in_array($remote, $trusted, true)) {
            return strtolower((string) ($this->headers['x-forwarded-proto'] ?? '')) === 'https';
        }
        return false;
    }

    public function scheme(): string
    {
        return $this->isSecure() ? 'https' : 'http';
    }

    public function host(): string
    {
        $host = (string) ($this->headers['host'] ?? '');
        if (preg_match('/^[A-Za-z0-9.\-]+(?::\d{1,5})?$/', $host) === 1 || preg_match('/^\[[0-9a-fA-F:]+\](?::\d{1,5})?$/', $host) === 1) {
            return $host;
        }
        $configured = parse_url((string) App::config('base_url', ''), PHP_URL_HOST);
        return is_string($configured) && $configured !== '' ? $configured : 'localhost';
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        $value = $this->query[$key] ?? $default;
        return is_string($value) ? trim($value) : $value;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $value = $this->post[$key] ?? $this->query[$key] ?? $default;
        return is_string($value) ? trim($value) : $value;
    }

    public function integer(string $key, int $default = 0): int
    {
        $value = $this->input($key, $default);
        return is_numeric($value) ? (int) $value : $default;
    }

    public function boolean(string $key): bool
    {
        $value = $this->input($key, false);
        return in_array($value, [true, 1, '1', 'on', 'yes', 'true'], true);
    }

    /** @return array<string, mixed>|null */
    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        return is_array($file) ? $file : null;
    }

    public function wantsJson(): bool
    {
        if (str_starts_with($this->path, '/api/')) {
            return true;
        }
        return str_contains(strtolower((string) $this->header('accept', '')), 'application/json');
    }

    public function absoluteUrl(): string
    {
        return $this->scheme() . '://' . $this->host() . $this->path;
    }
}
