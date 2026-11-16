<?php

declare(strict_types=1);

namespace Fortress\Controllers;

use Fortress\Core\ApiKey;
use Fortress\Core\Ai;
use Fortress\Core\App;
use Fortress\Core\Audit;
use Fortress\Core\Auth;
use Fortress\Core\Content;
use Fortress\Core\Crypto;
use Fortress\Core\Hooks;
use Fortress\Core\HttpException;
use Fortress\Core\I18n;
use Fortress\Core\Live;
use Fortress\Core\Markdown;
use Fortress\Core\Media;
use Fortress\Core\Password;
use Fortress\Core\Request;
use Fortress\Core\Response;
use Fortress\Core\Session;
use Fortress\Core\Settings;
use Fortress\Core\Str;
use Fortress\Core\Theme;
use Fortress\Core\Totp;
use Fortress\Core\View;
use Fortress\Plugin\PluginInstaller;

final class AdminController
{
    public function __construct(private Request $request)
    {
    }

    public function dashboard(array $params = []): Response    {
        $db = App::$db;
        if ($db === null) {
            throw new HttpException(500);
        }
        $counts = [
            'content' => (int) $db->value('SELECT COUNT(*) FROM content'),
            'pages' => (int) $db->value("SELECT COUNT(*) FROM content WHERE type = 'page'"),
            'posts' => (int) $db->value("SELECT COUNT(*) FROM content WHERE type = 'post'"),
            'drafts' => (int) $db->value("SELECT COUNT(*) FROM content WHERE status = 'draft'"),
            'media' => (int) $db->value('SELECT COUNT(*) FROM media'),
            'keys' => (int) $db->value('SELECT COUNT(*) FROM api_keys WHERE revoked_at IS NULL'),
            'plugins' => (int) $db->value('SELECT COUNT(*) FROM plugins WHERE enabled = 1'),
        ];
        $recentContent = Content::paginate(['page' => 1, 'per_page' => 5, 'admin' => true])['items'];
        $recentAudit = Audit::recent($db, 8);
        $user = Auth::user() ?? [];
        $plugins = App::$plugins?->all() ?? [];

        $checklist = [
            [
                'label' => t('admin.security.https'),
                'ok' => is_https() || in_array($this->request->host(), ['localhost', '127.0.0.1', 'localhost:8000'], true),
                'hint' => t('admin.security.https_hint'),
            ],
            [
                'label' => t('admin.security.twofa'),
                'ok' => (int) ($user['totp_enabled'] ?? 0) === 1,
                'hint' => t('admin.security.twofa_hint'),
                'url' => url('/admin/account'),
            ],
            [
                'label' => t('admin.security.require2fa'),
                'ok' => Settings::bool('require_2fa'),
                'hint' => t('admin.security.require2fa_hint'),
                'url' => url('/admin/settings'),
            ],
            [
                'label' => t('admin.security.lock'),
                'ok' => is_file(FORTRESS_LOCK),
                'hint' => t('admin.security.lock_hint'),
            ],
            [
                'label' => t('admin.security.debug'),
                'ok' => !Settings::bool('debug'),
                'hint' => t('admin.security.debug_hint'),
            ],
            [
                'label' => t('admin.security.contact'),
                'ok' => Settings::get('security_contact') !== '' || Settings::get('contact_email') !== '',
                'hint' => t('admin.security.contact_hint'),
                'url' => url('/admin/settings'),
            ],
        ];

        return Response::html(View::admin('admin/dashboard', [
            'title' => t('admin.dashboard.title'),
            'counts' => $counts,
            'recentContent' => $recentContent,
            'recentAudit' => $recentAudit,
            'checklist' => $checklist,
            'plugins' => $plugins,
            'aiEnabled' => Ai::enabled(),
            'aiReady' => Ai::isReady(),
            'aiStats' => Ai::stats($db),
            'aiMode' => Settings::get('ai_automation', 'manual'),
            'liveEnabled' => \Fortress\Core\Live::enabled(),
            'liveStats' => [
                'total' => (int) $db->value('SELECT COUNT(*) FROM live_sessions'),
                'published' => (int) $db->value("SELECT COUNT(*) FROM live_sessions WHERE status = 'published'"),
            ],
            'llmsEnabled' => \Fortress\Core\Llms::enabled(),
        ]));
    }

    public function account(array $params = []): Response
    {
        $user = Auth::user();
        if ($user === null) {
            throw new HttpException(401);
        }
        $setup = Session::get('_2fa_setup');
        $codesOnce = Session::pull('_2fa_codes_once');

        return Response::html($this->renderAccount($user, [
            'twofaSetup' => $setup,
            'recoveryCodes' => $codesOnce,
            'errors' => [],
            'activeTab' => (string) $this->request->query('tab', 'profile'),
        ]));
    }

    public function updateAccount(array $params = []): Response
    {
        $user = Auth::user();
        if ($user === null) {
            throw new HttpException(401);
        }
        $db = App::$db;
        if ($db === null) {
            throw new HttpException(500);
        }
        $action = (string) $this->request->input('action', '');
        $errors = [];
        $activeTab = 'profile';

        switch ($action) {
            case 'profile':
                $name = trim((string) $this->request->input('name', ''));
                $email = Str::normalizeEmail((string) $this->request->input('email', ''));
                if ($name === '' || mb_strlen($name) > 100) {
                    $errors[] = t('admin.account.name_invalid');
                }
                if (!Str::isValidEmail($email)) {
                    $errors[] = t('admin.account.email_invalid');
                }
                $exists = $db->value('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$email, (int) $user['id']]);
                if ((int) $exists > 0) {
                    $errors[] = t('admin.account.email_taken');
                }
                if ($errors === []) {
                    $db->update('users', ['name' => $name, 'email' => $email, 'updated_at' => now_iso()], ['id' => (int) $user['id']]);
                    Audit::log($db, 'account.profile', 'user:' . $user['id']);
                    Session::flash('success', t('admin.account.profile_saved'));
                    return Response::redirect(url('/admin/account'));
                }
                break;

            case 'password':
                $activeTab = 'security';
                $current = (string) ($this->request->post['current_password'] ?? '');
                $new = (string) ($this->request->post['password'] ?? '');
                $confirm = (string) ($this->request->post['password_confirm'] ?? '');
                if (!Password::verify($current, (string) $user['password_hash'])) {
                    $errors[] = t('admin.account.current_wrong');
                }
                if ($new !== $confirm) {
                    $errors[] = t('admin.account.password_mismatch');
                }
                $errors = array_merge($errors, Password::validate($new, (string) $user['email'], (string) $user['name']));
                if ($errors === []) {
                    $db->update('users', [
                        'password_hash' => Password::hash($new),
                        'updated_at' => now_iso(),
                    ], ['id' => (int) $user['id']]);
                    Auth::bumpSessionVersion($db, (int) $user['id']);
                    Audit::log($db, 'account.password', 'user:' . $user['id']);
                    Session::flash('success', t('admin.account.password_saved'));
                    return Response::redirect(url('/admin/account'));
                }
                break;

            case '2fa_begin':
                $activeTab = 'security';
                $secret = Totp::generateSecret();
                $codes = Totp::generateRecoveryCodes();
                Session::put('_2fa_setup', [
                    'secret' => Crypto::encrypt($secret),
                    'secret_plain' => $secret,
                    'codes' => Totp::hashRecoveryCodes($codes),
                    'plain_codes' => $codes,
                    'created_at' => time(),
                ]);
                Session::flash('info', t('admin.account.twofa_scan'));
                return Response::redirect(url('/admin/account'));

            case '2fa_enable':
                $activeTab = 'security';
                $setup = Session::pull('_2fa_setup');
                $code = (string) $this->request->input('code', '');
                if (!is_array($setup) || (int) ($setup['created_at'] ?? 0) < time() - 1800) {
                    $errors[] = t('admin.account.twofa_expired');
                    break;
                }
                $secret = Crypto::decrypt((string) ($setup['secret'] ?? ''));
                if ($secret === '' || Totp::verify($secret, $code) === false) {
                    Session::put('_2fa_setup', $setup);
                    $errors[] = t('auth.code_invalid');
                    break;
                }                $db->update('users', [
                    'totp_secret' => (string) $setup['secret'],
                    'totp_enabled' => 1,
                    'recovery_codes' => (string) $setup['codes'],
                    'updated_at' => now_iso(),
                ], ['id' => (int) $user['id']]);
                Auth::bumpSessionVersion($db, (int) $user['id']);
                Audit::log($db, 'account.2fa_enabled', 'user:' . $user['id']);
                Session::put('_2fa_codes_once', $setup['plain_codes'] ?? []);
                Session::flash('success', t('admin.account.twofa_enabled'));
                return Response::redirect(url('/admin/account'));

            case '2fa_disable':
                $activeTab = 'security';
                $password = (string) ($this->request->post['password'] ?? '');
                $code = (string) $this->request->input('code', '');
                if (!Password::verify($password, (string) $user['password_hash'])) {
                    $errors[] = t('admin.account.current_wrong');
                    break;
                }
                $secret = Crypto::decrypt((string) ($user['totp_secret'] ?? ''));
                $valid = $secret !== '' && Totp::verify($secret, $code) !== false;
                if (!$valid) {
                    $remaining = '[]';
                    $valid = Totp::consumeRecoveryCode((string) ($user['recovery_codes'] ?? ''), $code, $remaining);
                }
                if (!$valid) {
                    $errors[] = t('auth.code_invalid');
                    break;
                }
                $db->update('users', [
                    'totp_secret' => null,
                    'totp_enabled' => 0,
                    'recovery_codes' => null,
                    'updated_at' => now_iso(),
                ], ['id' => (int) $user['id']]);
                Auth::bumpSessionVersion($db, (int) $user['id']);
                Audit::log($db, 'account.2fa_disabled', 'user:' . $user['id']);
                Session::flash('success', t('admin.account.twofa_disabled'));
                return Response::redirect(url('/admin/account'));

            default:
                throw new HttpException(400);
        }

        $fresh = $db->fetch('SELECT * FROM users WHERE id = ?', [(int) $user['id']]) ?? $user;
        return Response::html($this->renderAccount($fresh, [
            'twofaSetup' => Session::get('_2fa_setup'),
            'recoveryCodes' => null,
            'errors' => $errors,
            'activeTab' => $activeTab,
        ]), 422);
    }

    public function settings(array $params = []): Response
    {
        return Response::html(View::admin('admin/settings', [
            'title' => t('admin.settings.title'),
            'themes' => Theme::all(),
            'locales' => FORTRESS_LOCALES,
            'errors' => [],
            'aiProviders' => Ai::providers(),
            'aiTransport' => Ai::transportAvailable(),
            'cronToken' => Settings::get('ai_cron_token', ''),
        ]));
    }

    public function updateSettings(array $params = []): Response
    {
        $db = App::$db;
        if ($db === null) {
            throw new HttpException(500);
        }
        $errors = [];

        $siteName = mb_substr(trim((string) $this->request->input('site_name', '')), 0, 100);
        if ($siteName === '') {
            $errors[] = t('admin.settings.site_name_required');
        }
        $contactEmail = Str::normalizeEmail((string) $this->request->input('contact_email', ''));
        if ($contactEmail !== '' && !Str::isValidEmail($contactEmail)) {
            $errors[] = t('admin.settings.email_invalid');
        }

        $defaultLocale = (string) $this->request->input('default_locale', FORTRESS_DEFAULT_LOCALE);
        if (!I18n::valid($defaultLocale)) {
            $errors[] = t('admin.settings.locale_invalid');
            $defaultLocale = FORTRESS_DEFAULT_LOCALE;
        }
        $postedLocales = $this->request->input('enabled_locales', []);
        $postedLocales = is_array($postedLocales) ? $postedLocales : [];
        $enabled = array_values(array_intersect(FORTRESS_LOCALES, array_map('strval', $postedLocales)));
        if (!in_array($defaultLocale, $enabled, true)) {
            $enabled[] = $defaultLocale;
        }
        if ($enabled === []) {
            $enabled = [$defaultLocale];
        }

        $themeNames = array_map(static fn (array $theme): string => $theme['name'], Theme::all());
        $theme = (string) $this->request->input('theme', 'aurora');
        if (!in_array($theme, $themeNames, true)) {
            $theme = 'aurora';
        }
        $homeMode = (string) $this->request->input('home_mode', 'landing');
        if (!in_array($homeMode, ['landing', 'page'], true)) {
            $homeMode = 'landing';
        }

        $originsRaw = (string) $this->request->input('api_cors_origins', '');
        $origins = [];
        foreach (preg_split('/[\r\n,]+/', $originsRaw) ?: [] as $origin) {
            $origin = trim($origin);
            if ($origin === '') {
                continue;
            }
            $parts = parse_url($origin);
            if (!is_array($parts) || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true) || empty($parts['host'])) {
                $errors[] = t('admin.settings.cors_invalid', [':origin' => $origin]);
                continue;
            }
            $origins[] = strtolower($origin);
        }

        $values = [
            'site_name' => $siteName,
            'site_tagline' => mb_substr(trim((string) $this->request->input('site_tagline', '')), 0, 190),
            'site_description' => mb_substr(trim((string) $this->request->input('site_description', '')), 0, 500),
            'footer_text' => mb_substr(trim((string) $this->request->input('footer_text', '')), 0, 500),
            'contact_email' => $contactEmail,
            'security_contact' => mb_substr(trim((string) $this->request->input('security_contact', '')), 0, 190),
            'default_locale' => $defaultLocale,
            'enabled_locales' => (string) json_encode(array_values($enabled)),
            'posts_per_page' => (string) max(1, min(50, $this->request->integer('posts_per_page', 9))),
            'theme' => $theme,
            'theme_tint' => isset(\Fortress\Core\Theme::TINTS[(string) $this->request->input('theme_tint', 'azure')])
                ? (string) $this->request->input('theme_tint', 'azure')
                : 'azure',
            'home_mode' => $homeMode,
            'landing_enabled' => $this->request->boolean('landing_enabled') ? '1' : '0',
            'force_https' => $this->request->boolean('force_https') ? '1' : '0',
            'seo_index' => $this->request->boolean('seo_index') ? '1' : '0',
            'require_2fa' => $this->request->boolean('require_2fa') ? '1' : '0',
            'session_idle_minutes' => (string) max(5, min(1440, $this->request->integer('session_idle_minutes', 45))),
            'api_rate_limit' => (string) max(10, min(10000, $this->request->integer('api_rate_limit', 120))),
            'upload_max_mb' => (string) max(1, min(10, $this->request->integer('upload_max_mb', 10))),
            'video_max_mb' => (string) max(8, min(50, $this->request->integer('video_max_mb', 50))),
            'api_cors_origins' => (string) json_encode($origins),
        ];

        if ($errors !== []) {
            return Response::html(View::admin('admin/settings', [
                'title' => t('admin.settings.title'),
                'themes' => Theme::all(),
                'locales' => FORTRESS_LOCALES,
                'errors' => $errors,
                'settingsOverride' => $values,
                'aiProviders' => Ai::providers(),
                'aiTransport' => Ai::transportAvailable(),
                'cronToken' => Settings::get('ai_cron_token', ''),
            ]), 422);
        }

        Settings::setMany($db, $values);

        /* AI engine: keys are encrypted at rest and never echoed back. */
        $providerNames = array_keys(Ai::PROVIDERS);
        $aiProvider = (string) $this->request->input('ai_provider', 'openai');
        if (!in_array($aiProvider, $providerNames, true)) {
            $aiProvider = 'openai';
        }
        $aiValues = [
            'ai_enabled' => $this->request->boolean('ai_enabled') ? '1' : '0',
            'ai_provider' => $aiProvider,
            'ai_automation' => in_array($this->request->input('ai_automation'), ['manual', 'assist', 'auto'], true)
                ? (string) $this->request->input('ai_automation')
                : 'manual',
            'ai_temperature' => (string) max(0, min(1.5, (float) str_replace(',', '.', (string) $this->request->input('ai_temperature', '0.7')))),
            'ai_max_tokens' => (string) max(256, min(8000, $this->request->integer('ai_max_tokens', 2000))),
            'ai_tone' => mb_substr(trim((string) $this->request->input('ai_tone', '')), 0, 120),
            'ai_max_per_day' => (string) max(1, min(50, $this->request->integer('ai_max_per_day', 5))),
            'ai_autopilot_per_run' => (string) max(1, min(5, $this->request->integer('ai_autopilot_per_run', 1))),
            'ai_autopilot_lead_days' => (string) max(0, min(90, $this->request->integer('ai_autopilot_lead_days', 3))),
            'ai_autopilot_publish' => $this->request->boolean('ai_autopilot_publish') ? '1' : '0',
        ];

        $topicsRaw = (string) $this->request->input('ai_autopilot_topics', '');
        $topics = [];
        foreach (preg_split('/\r\n|\r|\n/', $topicsRaw) ?: [] as $line) {
            $line = trim($line);
            if ($line !== '' && !str_starts_with($line, '#')) {
                $topics[] = mb_substr($line, 0, 200);
            }
            if (count($topics) >= 50) {
                break;
            }
        }
        $aiValues['ai_autopilot_topics'] = implode("\n", $topics);

        $autopilotLocales = $this->request->input('ai_autopilot_locales', []);
        $autopilotLocales = is_array($autopilotLocales) ? array_map('strval', $autopilotLocales) : [];
        $autopilotLocales = array_values(array_intersect($enabled, $autopilotLocales));
        if ($autopilotLocales === []) {
            $autopilotLocales = [$defaultLocale];
        }
        $aiValues['ai_autopilot_locales'] = (string) json_encode($autopilotLocales);

        foreach ($providerNames as $providerName) {
            $definition = Ai::PROVIDERS[$providerName];
            $modelInput = trim((string) $this->request->input('ai_model_' . $providerName, ''));
            if ($modelInput !== '' && preg_match('/^[A-Za-z0-9._:\/~@-]{1,120}$/', $modelInput) !== 1) {
                $errors[] = t('admin.settings.ai_model_invalid', [':provider' => $definition['label']]);
                continue;
            }
            $aiValues['ai_model_' . $providerName] = $modelInput !== '' ? $modelInput : $definition['default_model'];

            $newKey = trim((string) $this->request->input('ai_key_' . $providerName, ''));
            if ($this->request->boolean('ai_clear_key_' . $providerName)) {
                Ai::storeKey($providerName, '');
            } elseif ($newKey !== '') {
                if (strlen($newKey) > 400 || preg_match('/[\x00-\x20]/', $newKey) === 1) {
                    $errors[] = t('admin.settings.ai_key_invalid', [':provider' => $definition['label']]);
                } else {
                    Ai::storeKey($providerName, $newKey);
                }
            }
        }

        Settings::setMany($db, $aiValues);

        Settings::setMany($db, [
            'llms_enabled' => $this->request->boolean('llms_enabled') ? '1' : '0',
            'llms_full' => $this->request->boolean('llms_full') ? '1' : '0',
            'llms_article_links' => $this->request->boolean('llms_article_links') ? '1' : '0',

            'consent_enabled' => $this->request->boolean('consent_enabled') ? '1' : '0',
            'consent_version' => mb_substr(trim((string) $this->request->input('consent_version', '1')), 0, 20) ?: '1',
            'consent_categories' => (string) json_encode(array_values(array_intersect(
                ['preferences', 'analytics', 'marketing'],
                array_map('strval', is_array($this->request->input('consent_categories', [])) ? $this->request->input('consent_categories', []) : [])
            ))),
            'consent_policy_slug' => Str::validSlug((string) $this->request->input('consent_policy_slug', ''))
                ? (string) $this->request->input('consent_policy_slug', '')
                : '',
            'ai_disclosure' => in_array($this->request->input('ai_disclosure'), ['off', 'badge', 'full'], true)
                ? (string) $this->request->input('ai_disclosure')
                : 'badge',

            'live_enabled' => $this->request->boolean('live_enabled') ? '1' : '0',
            'live_video' => $this->request->boolean('live_video') ? '1' : '0',
            'live_audio' => $this->request->boolean('live_audio') ? '1' : '0',
            'live_max_minutes' => (string) max(1, min(120, $this->request->integer('live_max_minutes', Live::DEFAULT_MINUTES))),
            'live_max_mb' => (string) max(8, min(512, $this->request->integer('live_max_mb', Live::DEFAULT_MB))),
            'live_retention_days' => (string) max(0, min(3650, $this->request->integer('live_retention_days', 0))),
        ]);

        if ($errors !== []) {
            return Response::html(View::admin('admin/settings', [
                'title' => t('admin.settings.title'),
                'themes' => Theme::all(),
                'locales' => FORTRESS_LOCALES,
                'errors' => $errors,
                'settingsOverride' => [],
                'aiProviders' => Ai::providers(),
                'aiTransport' => Ai::transportAvailable(),
                'cronToken' => Settings::get('ai_cron_token', ''),
            ]), 422);
        }

        Audit::log($db, 'settings.updated', null, [
            'keys' => array_keys($values),
            'ai_enabled' => $aiValues['ai_enabled'],
            'ai_automation' => $aiValues['ai_automation'],
        ]);
        Session::flash('success', t('admin.settings.saved'));
        if ($values['force_https'] === '1' && !is_https()) {
            Session::flash('warning', t('admin.settings.https_warning'));
        }
        if ($values['require_2fa'] === '1') {
            $user = Auth::user();
            if ($user !== null && (int) ($user['totp_enabled'] ?? 0) === 0) {
                Session::flash('warning', t('admin.settings.require2fa_warning'));
            }
        }
        return Response::redirect(url('/admin/settings'));
    }

    /** Design surface: three front-office themes and the accent tints. */
    public function themes(array $params = []): Response
    {
        return Response::html(View::admin('admin/themes', [
            'title' => t('admin.themes.title'),
            'themes' => Theme::all(),
            'tints' => Theme::tints(),
            'currentTheme' => Theme::current(),
            'currentTint' => Theme::tint(),
        ]));
    }

    public function updateThemes(array $params = []): Response
    {
        $db = App::$db;
        if ($db === null) {
            throw new HttpException(500);
        }

        $names = array_map(static fn (array $theme): string => (string) $theme['name'], Theme::all());
        $theme = (string) $this->request->input('theme', 'aurora');
        if (!in_array($theme, $names, true)) {
            $theme = 'aurora';
        }
        $tint = (string) $this->request->input('theme_tint', 'azure');
        if (!isset(Theme::TINTS[$tint])) {
            $tint = 'azure';
        }

        Settings::setMany($db, ['theme' => $theme, 'theme_tint' => $tint]);
        Audit::log($db, 'theme.updated', $theme, ['tint' => $tint]);
        Session::flash('success', t('admin.themes.saved'));

        return Response::redirect(url('/admin/themes'));
    }

    public function plugins(array $params = []): Response
    {
        $manager = App::$plugins;
        if ($manager === null) {
            throw new HttpException(500);
        }
        return Response::html(View::admin('admin/plugins', [
            'title' => t('admin.plugins.title'),
            'plugins' => $manager->all(),
            'hooks' => Hooks::registered(),
            'canUpload' => PluginInstaller::enabled(),
            'maxMb' => (int) (PluginInstaller::MAX_BYTES / 1048576),
        ]));
    }

    /**
     * Install a plugin from an uploaded ZIP. Admin only, CSRF protected, and the
     * new plugin arrives disabled: the code is on disk, nothing is loaded.
     */
    public function installPlugin(array $params = []): Response
    {
        $user = Auth::user();
        if ($user === null) {
            throw new HttpException(401);
        }
        $file = $this->request->file('archive');
        if ($file === null) {
            Session::flash('error', t('admin.plugins.upload.invalid'));
            return Response::redirect(url('/admin/plugins'));
        }

        $result = PluginInstaller::install($file, (int) $user['id'], (string) $user['email']);
        if (!$result['ok']) {
            Session::flash('error', (string) ($result['message'] ?? t('admin.plugins.upload.invalid')));
            return Response::redirect(url('/admin/plugins'));
        }

        /* Re-scan so the new folder shows up immediately, disabled. */
        App::$plugins?->discover();
        Session::flash('success', t('admin.plugins.upload.installed', [':name' => (string) $result['name']]));

        return Response::redirect(url('/admin/plugins'));
    }

    public function togglePlugin(array $params): Response
    {
        $manager = App::$plugins;
        if ($manager === null) {
            throw new HttpException(500);
        }
        $name = (string) ($params['name'] ?? '');
        $enabled = $this->request->boolean('enabled');
        if (!$manager->setEnabled($name, $enabled)) {
            Session::flash('error', t('admin.plugins.not_found'));
        } else {
            Session::flash('success', $enabled ? t('admin.plugins.enabled') : t('admin.plugins.disabled'));
        }
        return Response::redirect(url('/admin/plugins'));
    }

    public function pluginPage(array $params): Response
    {
        $manager = App::$plugins;
        if ($manager === null) {
            throw new HttpException(500);
        }
        return $manager->runAdminPage(
            (string) ($params['name'] ?? ''),
            (string) ($params['page'] ?? ''),
            $this->request
        );
    }

    public function apiKeys(array $params = []): Response
    {
        $db = App::$db;
        if ($db === null) {
            throw new HttpException(500);
        }
        $newKey = Session::pull('_new_api_key');
        return Response::html(View::admin('admin/api-keys', [
            'title' => t('admin.api.title'),
            'keys' => ApiKey::all($db),
            'scopes' => ApiKey::SCOPES,
            'newKey' => $newKey,
        ]));
    }

    public function createApiKey(array $params = []): Response
    {
        $db = App::$db;
        $user = Auth::user();
        if ($db === null || $user === null) {
            throw new HttpException(500);
        }
        $scopes = $this->request->input('scopes', []);
        $scopes = is_array($scopes) ? array_map('strval', $scopes) : [];
        $days = $this->request->integer('expires_days', 0);
        if (!in_array($days, [0, 30, 90, 365], true)) {
            $days = 0;
        }
        $created = ApiKey::create(
            $db,
            (string) $this->request->input('label', 'API key'),
            $scopes,
            (int) $user['id'],
            $days
        );
        Session::put('_new_api_key', [
            'key' => $created['key'],
            'prefix' => $created['row']['prefix'] ?? '',
            'label' => $created['row']['label'] ?? '',
            'scopes' => $created['row']['scopes'] ?? '[]',
        ]);
        Session::flash('success', t('admin.api.created'));
        return Response::redirect(url('/admin/api-keys'));
    }

    public function revokeApiKey(array $params): Response
    {
        $db = App::$db;
        if ($db === null) {
            throw new HttpException(500);
        }
        if (ApiKey::revoke($db, (int) ($params['id'] ?? 0))) {
            Session::flash('success', t('admin.api.revoked'));
        } else {
            Session::flash('error', t('admin.api.not_found'));
        }
        return Response::redirect(url('/admin/api-keys'));
    }

    public function audit(array $params = []): Response
    {
        $db = App::$db;
        if ($db === null) {
            throw new HttpException(500);
        }
        $page = max(1, $this->request->integer('page', 1));
        $action = mb_substr(trim((string) $this->request->query('action', '')), 0, 100);
        $result = Audit::paginate($db, $page, 30, $action);
        return Response::html(View::admin('admin/audit', [
            'title' => t('admin.audit.title'),
            'result' => $result,
            'action' => $action,
            'actions' => Audit::actions($db),
        ]));
    }

    public function docs(array $params = []): Response
    {
        $sections = [];
        foreach (['PLUGIN-API.md' => 'admin.docs.plugin_api', 'REST-API.md' => 'admin.docs.rest_api', 'SECURITY.md' => 'admin.docs.security'] as $file => $labelKey) {
            $path = FORTRESS_ROOT . '/docs/' . $file;
            if (is_file($path)) {
                $sections[] = [
                    'title' => t($labelKey),
                    'html' => Markdown::render((string) file_get_contents($path)),
                ];
            }
        }
        return Response::html(View::admin('admin/docs', [
            'title' => t('admin.docs.title'),
            'sections' => $sections,
        ]));
    }

    /** @param array<string, mixed> $extra */
    private function renderAccount(array $user, array $extra): string
    {
        return View::admin('admin/account', $extra + [
            'title' => t('admin.account.title'),
            'account' => $user,
            'passwordStrength' => 0,
        ]);
    }
}
