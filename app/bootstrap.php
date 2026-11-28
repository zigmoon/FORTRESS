<?php

declare(strict_types=1);

/**
 * Fortress CMS PHP edition — bootstrap.
 *
 * No Composer dependency: this file only wires constants, autoloading,
 * polyfills, hardened error handling and view helpers.
 */

define('FORTRESS_VERSION', '1.6.0');
define('FORTRESS_SCHEMA_VERSION', '1.2.0');
define('FORTRESS_PHP_MIN', '8.2.0');
define('FORTRESS_ROOT', dirname(__DIR__));
define('FORTRESS_APP', FORTRESS_ROOT . '/app');
define('FORTRESS_STORAGE', FORTRESS_ROOT . '/storage');
define('FORTRESS_PLUGINS', FORTRESS_ROOT . '/plugins');
define('FORTRESS_CONFIG', FORTRESS_STORAGE . '/config.php');
define('FORTRESS_LOCK', FORTRESS_STORAGE . '/install.lock');
define('FORTRESS_LOG_DIR', FORTRESS_STORAGE . '/logs');
define('FORTRESS_UPLOADS', FORTRESS_STORAGE . '/uploads');
define('FORTRESS_LOCALES', ['en', 'fr', 'es', 'de']);
define('FORTRESS_DEFAULT_LOCALE', 'en');
define('FORTRESS_START', microtime(true));

date_default_timezone_set('UTC');

/* --------------------------------------------------------------------------
 * Autoloader (PSR-4 style, zero dependency)
 * ----------------------------------------------------------------------- */

spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'Fortress\\Core\\' => FORTRESS_APP . '/Core/',
        'Fortress\\Controllers\\' => FORTRESS_APP . '/Controllers/',
        'Fortress\\Plugin\\' => FORTRESS_APP . '/Plugin/',
    ];

    foreach ($prefixes as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $relative = substr($class, strlen($prefix));
            if (!preg_match('/^[A-Za-z0-9_\\\\]+$/', $relative)) {
                return;
            }
            $file = $dir . str_replace('\\', '/', $relative) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
            return;
        }
    }
});

/* --------------------------------------------------------------------------
 * Multibyte fallbacks (mbstring is recommended, not mandatory)
 * ----------------------------------------------------------------------- */

if (!function_exists('mb_strlen')) {
    function mb_strlen(string $string, ?string $encoding = null): int
    {
        $chars = preg_split('//u', $string, -1, PREG_SPLIT_NO_EMPTY);
        return is_array($chars) ? count($chars) : strlen($string);
    }
}

if (!function_exists('mb_substr')) {
    function mb_substr(string $string, int $start, ?int $length = null, ?string $encoding = null): string
    {
        $chars = preg_split('//u', $string, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($chars)) {
            return substr($string, $start, $length);
        }
        $slice = $length === null ? array_slice($chars, $start) : array_slice($chars, $start, $length);
        return implode('', $slice);
    }
}

if (!function_exists('mb_strtolower')) {
    function mb_strtolower(string $string, ?string $encoding = null): string
    {
        return strtolower($string);
    }
}

if (!function_exists('mb_strtoupper')) {
    function mb_strtoupper(string $string, ?string $encoding = null): string
    {
        return strtoupper($string);
    }
}

if (!function_exists('mb_str_split')) {
    function mb_str_split(string $string, int $length = 1, ?string $encoding = null): array
    {
        if ($length === 1) {
            $chars = preg_split('//u', $string, -1, PREG_SPLIT_NO_EMPTY);
            return is_array($chars) ? $chars : str_split($string);
        }
        return str_split($string, $length);
    }
}

if (!function_exists('mb_internal_encoding')) {
    function mb_internal_encoding(?string $encoding = null): string|bool
    {
        return $encoding === null ? 'UTF-8' : true;
    }
}

/* --------------------------------------------------------------------------
 * Error handling: never leak internals, always log.
 * ----------------------------------------------------------------------- */

@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
@ini_set('expose_php', '0');
@ini_set('allow_url_include', '0');

if (is_dir(FORTRESS_LOG_DIR) || @mkdir(FORTRESS_LOG_DIR, 0750, true)) {
    @ini_set('error_log', FORTRESS_LOG_DIR . '/php-error.log');
}

error_reporting(E_ALL);

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    if ($severity === E_DEPRECATED || $severity === E_USER_DEPRECATED) {
        error_log(sprintf('[deprecated] %s in %s:%d', $message, $file, $line));
        return true;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

register_shutdown_function(static function (): void {
    $error = error_get_last();
    if ($error === null || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        return;
    }
    error_log(sprintf('[fatal] %s in %s:%d', $error['message'], $error['file'], $error['line']));
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><meta charset="utf-8"><title>Internal error</title>'
            . '<body style="font-family:system-ui;padding:3rem;max-width:60ch;margin:auto">'
            . '<h1>Internal server error</h1><p>The request could not be completed. '
            . 'The incident has been logged.</p></body>';
    }
});

/* --------------------------------------------------------------------------
 * Helpers used by views, controllers and plugins
 * ----------------------------------------------------------------------- */

function fortress_is_installed(): bool
{
    return is_file(FORTRESS_CONFIG) && is_file(FORTRESS_LOCK);
}

function fortress_base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $env = getenv('FORTRESS_BASE_PATH');
    if (is_string($env) && $env !== '') {
        return $base = '/' . trim(str_replace('\\', '/', $env), '/');
    }

    $normalize = static fn (string $path): string => rtrim(str_replace('\\', '/', $path), '/');
    $documentRoot = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
    $documentReal = $documentRoot !== '' ? realpath($documentRoot) : false;
    $appReal = realpath(FORTRESS_ROOT);

    if ($documentReal !== false && $appReal !== false) {
        $doc = $normalize($documentReal);
        $app = $normalize($appReal);
        if ($app === $doc) {
            return $base = '';
        }
        if (str_starts_with($app, $doc . '/')) {
            return $base = '/' . trim(substr($app, strlen($doc)), '/');
        }
    }

    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    if (preg_match('#/(?:index|install)\.php$#', $script) === 1) {
        $dir = $normalize(dirname($script));
        return $base = ($dir === '' || $dir === '.') ? '' : $dir;
    }

    return $base = '';
}

function url(string $path = '/'): string
{
    $path = '/' . ltrim($path, '/');

    /* Inside the public panel demo every link to /admin/* stays inside it, so
       the visitor can never be bounced to the real (login-guarded) panel. */
    if (\Fortress\Core\App::$demoMode && ($path === '/admin' || str_starts_with($path, '/admin/'))) {
        $path = '/demo-admin' . ($path === '/admin' ? '' : substr($path, strlen('/admin')));
    }

    return fortress_base_path() . ($path === '/' ? '/' : $path);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function t(string $key, array $replace = [], ?string $locale = null): string
{
    return \Fortress\Core\I18n::t($key, $replace, $locale);
}

function locale(): string
{
    return \Fortress\Core\I18n::locale();
}

function csrf_token(): string
{
    return \Fortress\Core\Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function csp_nonce(): string
{
    return \Fortress\Core\App::$nonce;
}

function config(string $key, mixed $default = null): mixed
{
    return \Fortress\Core\App::config($key, $default);
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = FORTRESS_ROOT . '/assets/' . $path;
    $version = is_file($file) ? (string) filemtime($file) : FORTRESS_VERSION;
    return url('/assets/' . $path) . '?v=' . $version;
}

function absolute_url(string $path = '/'): string
{
    $base = rtrim((string) config('base_url', ''), '/');
    if ($base !== '') {
        return $base . ($path === '/' ? '/' : '/' . ltrim($path, '/'));
    }
    $request = \Fortress\Core\Request::current();
    return $request->scheme() . '://' . $request->host() . url($path);
}

function current_user(): ?array
{
    return \Fortress\Core\Auth::user();
}

function now_iso(): string
{
    return gmdate('Y-m-d\TH:i:s\Z');
}

function is_https(): bool
{
    return \Fortress\Core\Request::current()->isSecure();
}

/**
 * Build a human-readable duration for Retry-After messaging.
 */
function human_duration(int $seconds): string
{
    if ($seconds < 60) {
        return $seconds . 's';
    }
    if ($seconds < 3600) {
        return (string) ceil($seconds / 60) . ' min';
    }
    return (string) ceil($seconds / 3600) . ' h';
}

function human_size(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return number_format($bytes / 1024, 0) . ' KB';
    }
    return number_format($bytes / 1048576, 1) . ' MB';
}

if (PHP_VERSION_ID < 80200) {
    http_response_code(500);
    exit('Fortress CMS requires PHP 8.2 or newer.');
}
