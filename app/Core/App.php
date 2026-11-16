<?php

declare(strict_types=1);

namespace Fortress\Core;

use Fortress\Plugin\PluginManager;

final class App
{
    /** @var array<string, mixed> */
    public static array $config = [];
    public static ?Database $db = null;
    public static ?PluginManager $plugins = null;
    public static string $nonce = '';
    public static bool $isAdmin = false;
    /** True when the current request is served by the public panel demo. */
    public static bool $demoMode = false;
    private static ?Request $request = null;

    public static function run(): void
    {
        if (is_file(FORTRESS_CONFIG)) {
            $config = require FORTRESS_CONFIG;
            if (is_array($config)) {
                self::$config = $config;
            }
        }

        $request = Request::capture();
        self::$request = $request;
        self::$nonce = base64_encode(random_bytes(16));
        /* The panel demo is addressed as /demo-admin…, but it runs the real
           /admin… routes; both are back-office requests for headers and SEO.
           An operator can switch the demo off in storage/config.php. */
        self::$demoMode = Demo::isPath($request->path) && (bool) self::config('security.admin_demo', true);
        self::$isAdmin = self::$demoMode
            || $request->path === '/admin'
            || str_starts_with($request->path, '/admin/');
        /* Only the theme demos may be framed, and only by this origin: that is
           what lets the landing page show a live preview without weakening the
           clickjacking protection everywhere else. */
        $frameSelf = str_starts_with($request->path, '/demo/');

        SecurityHeaders::send(self::$nonce, self::$isAdmin, $frameSelf);

        if (!fortress_is_installed()) {
            Response::redirect(url('/install.php'), 302)->send();
            return;
        }

        /* Where the browser thinks it is, before the demo rewrites the path. */
        $requestedPath = $request->path;

        try {
            if (self::$demoMode) {
                /* Read-only by policy, before anything else can happen. The one
                   POST allowed is the editor preview: it renders a string and
                   touches nothing, and without it the demo editor looks broken. */
                if (!in_array($request->method, ['GET', 'HEAD'], true) && !Demo::isReadOnlyPost($request->path)) {
                    throw new HttpException(405, 'The demonstration is read-only.', ['Allow' => 'GET, HEAD']);
                }
                $retry = Demo::throttled($request->ip);
                if ($retry !== null) {
                    throw new HttpException(429, 'Too many demo requests. Try again in ' . human_duration($retry) . '.', ['Retry-After' => (string) $retry]);
                }
                $request->rebasePath(Demo::rebase($request->path));
                self::$db = Demo::database();
            } else {
                self::$db = new Database((array) self::config('db', []));
            }
            Settings::load(self::$db);
            if (!self::$demoMode) {
                Migrator::ensure(self::$db);
                if (Settings::get('ai_cron_token', '') === '') {
                    Settings::set(self::$db, 'ai_cron_token', bin2hex(random_bytes(24)));
                }
            }
            Session::start([
                'name' => (string) self::config('security.session_name', 'fortress_sid'),
            ]);
            I18n::init(null, Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE));

            if (self::shouldForceHttps() && !$request->isSecure()) {
                Response::redirect('https://' . $request->host() . url($requestedPath), 308)->send();
                return;
            }

            Auth::boot(self::$db);
            Content::boot(self::$db);
            Media::boot(self::$db);

            self::$plugins = new PluginManager(self::$db, $request);
            self::$plugins->loadEnabled();

            self::applyCors($request);
            if ($request->method === 'OPTIONS' && str_starts_with($request->path, '/api/')) {
                Response::noContent()->send();
                return;
            }

            $router = new Router();
            $register = require FORTRESS_APP . '/routes.php';
            if (is_callable($register)) {
                $register($router);
            }

            foreach (self::$plugins->routes() as $route) {
                $router->add($route['method'], $route['path'], $route['handler']);
            }

            $router->add('GET', '/{slug}', [\Fortress\Controllers\SiteController::class, 'page']);

            $response = $router->dispatch($request);
            $response->send($request->method !== 'HEAD');
        } catch (HttpException $e) {
            self::handleHttpException($e, $request);
        } catch (\Throwable $e) {
            self::handleThrowable($e, $request);
        }
    }

    public static function request(): Request
    {
        return self::$request ??= Request::current();
    }

    public static function config(string $key, mixed $default = null): mixed
    {
        $value = self::$config;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    public static function url(string $path = '/'): string
    {
        return url($path);
    }

    private static function shouldForceHttps(): bool
    {
        return (bool) self::config('security.force_https', false) || Settings::bool('force_https');
    }

    private static function applyCors(Request $request): void
    {
        if (!str_starts_with($request->path, '/api/')) {
            return;
        }
        $origin = (string) $request->header('origin', '');
        $allowed = Settings::jsonList('api_cors_origins');
        if ($origin !== '' && in_array($origin, $allowed, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
            header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Authorization, Content-Type, Accept');
            header('Access-Control-Max-Age: 600');
        }
    }

    private static function handleHttpException(HttpException $e, Request $request): void
    {
        if ($e->status >= 300 && $e->status < 400) {
            $location = $e->headers['Location'] ?? url('/');
            Response::redirect($location, $e->status)->send();
            return;
        }

        $headers = $e->headers;
        if ($request->wantsJson()) {
            Response::json([
                'error' => [
                    'code' => strtolower(preg_replace('/[^a-z0-9]+/i', '_', HttpException::reason($e->status)) ?? 'error'),
                    'message' => $e->getMessage() !== '' ? $e->getMessage() : HttpException::reason($e->status),
                ],
            ], $e->status, $headers)->send();
            return;
        }

        Response::html(
            View::httpError($e->status, $e->getMessage(), self::$isAdmin),
            $e->status,
            $headers
        )->send($request->method !== 'HEAD');
    }

    private static function handleThrowable(\Throwable $e, Request $request): void
    {
        $ref = bin2hex(random_bytes(6));
        error_log(sprintf(
            '[error:%s] %s in %s:%d%s%s',
            $ref,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            PHP_EOL,
            $e->getTraceAsString()
        ));

        if ($request->wantsJson()) {
            Response::json([
                'error' => [
                    'code' => 'server_error',
                    'message' => 'An unexpected error occurred. Reference: ' . $ref,
                ],
            ], 500)->send();
            return;
        }

        $html = View::fatalError(
            500,
            'Internal server error',
            'The request could not be completed. Reference: ' . $ref
        );
        Response::html($html, 500)->send($request->method !== 'HEAD');
    }
}
