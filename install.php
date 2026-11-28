<?php

declare(strict_types=1);

/**
 * Fortress CMS — first-run installer.
 *
 * index.php redirects here until storage/config.php and storage/install.lock
 * exist. The installer is self-contained, CSRF-protected, rate limited and
 * locks itself permanently once the installation succeeds.
 */

require __DIR__ . '/app/bootstrap.php';

use Fortress\Core\App;
use Fortress\Core\Csrf;
use Fortress\Core\Database;
use Fortress\Core\HttpException;
use Fortress\Core\I18n;
use Fortress\Core\Installer;
use Fortress\Core\RateLimiter;
use Fortress\Core\Request;
use Fortress\Core\SecurityHeaders;
use Fortress\Core\Session;
use Fortress\Core\Str;
use Fortress\Core\View;

$request = Request::capture();
App::$nonce = base64_encode(random_bytes(16));
SecurityHeaders::send(App::$nonce, false);

Session::start(['name' => 'fortress_install_sid']);
I18n::init(null, 'en');

$errors = [];
$step = 'requirements';

/* Optional deployment token: set FORTRESS_SETUP_TOKEN in the environment. */
$expectedToken = (string) (getenv('FORTRESS_SETUP_TOKEN') ?: '');
if ($expectedToken !== '' && !Session::get('install_token_ok')) {
    $provided = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
    if (hash_equals($expectedToken, $provided)) {
        Session::put('install_token_ok', true);
        $tokenOk = false;
    }
}
$tokenRequired = $expectedToken !== '' && !Session::get('install_token_ok');

$installed = fortress_is_installed();
$installDone = (bool) Session::get('install_done');

if ($installed && !$installDone) {
    $step = 'locked';
} elseif ($installDone) {
    $step = 'success';
} elseif ($tokenRequired) {
    $step = 'forbidden';
} else {
    $requested = (string) ($_GET['step'] ?? $_POST['step'] ?? 'requirements');
    $allowed = ['requirements', 'database', 'site', 'admin'];
    if (!in_array($requested, $allowed, true)) {
        $requested = 'requirements';
    }
    $state = Session::get('install', []);
    $state = is_array($state) ? $state : [];

    if ($requested === 'site' && !isset($state['db'])) {
        $requested = 'database';
    }
    if ($requested === 'admin' && !isset($state['site'])) {
        $requested = 'site';
    }
    $step = $requested;
}

$state = Session::get('install', []);
$state = is_array($state) ? $state : [];
$dbDefaults = [
    'driver' => 'sqlite',
    'host' => '127.0.0.1',
    'port' => '3306',
    'database' => '',
    'username' => '',
    'password' => '',
];
$siteDefaults = [
    'site_name' => 'Fortress CMS',
    'site_tagline' => 'The French CMS that takes security seriously.',
    'site_description' => 'A French, dependency-free PHP CMS with strict security defaults, built-in AI, llms.txt and a live studio.',
    'contact_email' => '',
    'security_contact' => '',
    'base_url' => Installer::baseUrl(),
    'default_locale' => 'en',
    'enabled_locales' => FORTRESS_LOCALES,
    'force_https' => $request->isSecure(),
];
$adminDefaults = ['name' => '', 'email' => ''];

$db = array_merge($dbDefaults, is_array($state['db'] ?? null) ? $state['db'] : []);
unset($db['password']);
$site = array_merge($siteDefaults, is_array($state['site'] ?? null) ? $state['site'] : []);
$admin = $adminDefaults;

if ($request->isPost() && in_array($step, ['requirements', 'database', 'site', 'admin'], true)) {
    $limit = RateLimiter::hitFile('install:' . $request->ip, 40, 3600);
    if (!$limit['allowed']) {
        $errors[] = t('install.error.rate_limited', [':time' => human_duration($limit['retry_after'])]);
    } else {
        try {
            Csrf::verify($request);
        } catch (HttpException $e) {
            $errors[] = $e->getMessage();
        }
    }

    if ($errors === []) {
        switch ($step) {
            case 'requirements':
                Session::flash('info', t('install.step.requirements_done'));
                header('Location: ' . url('/install.php?step=database'));
                exit;

            case 'database':
                $driver = (string) $request->input('driver', 'sqlite');
                if (!in_array($driver, Database::DRIVERS, true)) {
                    $errors[] = t('install.error.driver');
                    break;
                }
                $sqlite = $driver === 'sqlite';
                $defaultPort = $driver === 'pgsql' ? 5432 : 3306;
                $db = [
                    'driver' => $driver,
                    'host' => trim((string) $request->input('host', '127.0.0.1')),
                    'port' => (string) max(1, min(65535, $request->integer('port', $defaultPort))),
                    'database' => trim((string) $request->input('database', '')),
                    'username' => trim((string) $request->input('username', '')),
                    'password' => (string) ($request->post['password'] ?? ''),
                ];
                if ($sqlite) {
                    $dbConfig = ['driver' => 'sqlite', 'path' => FORTRESS_STORAGE . '/app.db'];
                    $db = array_merge($dbDefaults, ['driver' => 'sqlite']);
                } else {
                    // PostgreSQL also accepts a Unix socket directory as host.
                    $hostPattern = $driver === 'pgsql'
                        ? '/^[A-Za-z0-9._:\/\[\]-]{1,190}$/'
                        : '/^[A-Za-z0-9._:\[\]-]{1,190}$/';
                    if (!preg_match($hostPattern, $db['host'])) {
                        $errors[] = t('install.error.database_detail');
                    }
                    $namePattern = $driver === 'pgsql'
                        ? '/^[A-Za-z_][A-Za-z0-9_]{0,62}$/'
                        : '/^[A-Za-z0-9_\-]{1,64}$/';
                    if (!preg_match($namePattern, $db['database'])) {
                        $errors[] = t('install.error.db_name');
                    }
                    if ($db['username'] === '') {
                        $errors[] = t('install.error.db_user');
                    }
                    $dbConfig = [
                        'driver' => $driver,
                        'host' => $db['host'],
                        'port' => (int) $db['port'],
                        'database' => $db['database'],
                        'username' => $db['username'],
                        'password' => $db['password'],
                    ];
                }
                if ($errors === []) {
                    try {
                        $version = Installer::testDatabase($dbConfig);
                        Session::put('install', ['db' => $dbConfig, 'db_version' => $version]);
                        Session::flash('success', t('install.database_ok', [':version' => $version]));
                        header('Location: ' . url('/install.php?step=site'));
                        exit;
                    } catch (\Throwable $e) {
                        error_log('[install] database: ' . $e->getMessage());
                        $errors[] = t('install.error.database') . ' ' . t('install.error.database_detail');
                    }
                }
                break;

            case 'site':
                $site = [
                    'site_name' => trim((string) $request->input('site_name', '')),
                    'site_tagline' => trim((string) $request->input('site_tagline', '')),
                    'site_description' => trim((string) $request->input('site_description', '')),
                    'contact_email' => Str::normalizeEmail((string) $request->input('contact_email', '')),
                    'security_contact' => trim((string) $request->input('security_contact', '')),
                    'base_url' => rtrim(trim((string) $request->input('base_url', '')), '/'),
                    'default_locale' => (string) $request->input('default_locale', 'en'),
                    'enabled_locales' => array_values(array_intersect(FORTRESS_LOCALES, array_map('strval', is_array($request->input('enabled_locales')) ? $request->input('enabled_locales') : []))),
                    'force_https' => $request->boolean('force_https'),
                ];
                if (mb_strlen($site['site_name']) < 1 || mb_strlen($site['site_name']) > 100) {
                    $errors[] = t('install.error.site_name');
                }
                if ($site['contact_email'] !== '' && !Str::isValidEmail($site['contact_email'])) {
                    $errors[] = t('install.error.email');
                }
                if (!I18n::valid($site['default_locale'])) {
                    $errors[] = t('install.error.locale');
                    $site['default_locale'] = 'en';
                }
                if ($site['enabled_locales'] === []) {
                    $site['enabled_locales'] = [$site['default_locale']];
                }
                if (!in_array($site['default_locale'], $site['enabled_locales'], true)) {
                    $site['enabled_locales'][] = $site['default_locale'];
                }
                if ($site['base_url'] !== '') {
                    $parts = parse_url($site['base_url']);
                    if (!is_array($parts) || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true) || empty($parts['host'])) {
                        $errors[] = t('install.error.base_url');
                    }
                }
                if ($errors === []) {
                    $state['site'] = $site;
                    Session::put('install', $state);
                    header('Location: ' . url('/install.php?step=admin'));
                    exit;
                }
                break;

            case 'admin':
                $admin = [
                    'name' => trim((string) $request->input('name', '')),
                    'email' => Str::normalizeEmail((string) $request->input('email', '')),
                ];
                $password = (string) ($request->post['password'] ?? '');
                $confirm = (string) ($request->post['password_confirm'] ?? '');
                if (mb_strlen($admin['name']) < 2 || mb_strlen($admin['name']) > 100) {
                    $errors[] = t('install.error.admin_name');
                }
                if (!Str::isValidEmail($admin['email'])) {
                    $errors[] = t('install.error.admin_email');
                }
                if ($password !== $confirm) {
                    $errors[] = t('install.error.password_mismatch');
                }
                $errors = array_merge($errors, \Fortress\Core\Password::validate($password, $admin['email'], $admin['name']));
                if ($errors === []) {
                    if (!isset($state['db'], $state['site'])) {
                        $errors[] = t('install.error.state');
                        break;
                    }
                    try {
                        Installer::install($state['db'], $state['site'], $admin + ['password' => $password]);
                        Session::forget('install');
                        Session::put('install_done', true);
                        header('Location: ' . url('/install.php?step=success'));
                        exit;
                    } catch (\Throwable $e) {
                        $ref = bin2hex(random_bytes(4));
                        error_log('[install:' . $ref . '] ' . $e->getMessage());
                        $errors[] = t('install.error.install') . ' Reference: ' . $ref;
                    }
                }
                break;
        }
    }
}

$data = [
    'step' => $step,
    'errors' => $errors,
    'requirements' => $step === 'requirements' ? Installer::requirements() : [],
    'canInstall' => Installer::canInstall(),
    'drivers' => Installer::drivers(),
    'db' => array_merge($db, ['password' => '']),
    'site' => $site,
    'admin' => $admin,
    'tokenRequired' => $tokenRequired,
    'lock' => Installer::lockInfo(),
    'php' => PHP_VERSION,
    'cmsVersion' => FORTRESS_VERSION,
];

try {
    echo View::render('install/wizard', $data, 'install/layout');
} catch (\Throwable $e) {
    error_log('[install] render: ' . $e->getMessage());
    http_response_code(500);
    echo View::fatalError(500, 'Installation error', 'The installer could not render. Check storage/logs/php-error.log.');
}
