<?php

declare(strict_types=1);

namespace Fortress\Core;

use PDO;
use RuntimeException;

final class Installer
{
    /** @return list<array{label: string, ok: bool, detail: string, required: bool, hint: string}> */
    public static function requirements(): array
    {
        $drivers = class_exists(PDO::class) ? PDO::getAvailableDrivers() : [];
        $storageOk = is_dir(FORTRESS_STORAGE) && is_writable(FORTRESS_STORAGE);
        foreach (['logs', 'cache', 'uploads', 'sessions'] as $dir) {
            $path = FORTRESS_STORAGE . '/' . $dir;
            if (!is_dir($path)) {
                @mkdir($path, 0750, true);
            }
            if (!is_dir($path) || !is_writable($path)) {
                $storageOk = false;
            }
        }

        return [
            [
                'label' => t('install.req.php'),
                'ok' => PHP_VERSION_ID >= 80200,
                'detail' => PHP_VERSION,
                'required' => true,
                'hint' => t('install.req.php_hint'),
            ],
            [
                'label' => t('install.req.pdo'),
                'ok' => extension_loaded('pdo'),
                'detail' => extension_loaded('pdo') ? t('install.req.enabled') : t('install.req.missing'),
                'required' => true,
                'hint' => t('install.req.pdo_hint'),
            ],
            [
                'label' => t('install.req.sqlite'),
                'ok' => in_array('sqlite', $drivers, true),
                'detail' => in_array('sqlite', $drivers, true) ? t('install.req.enabled') : t('install.req.missing'),
                'required' => false,
                'hint' => t('install.req.sqlite_hint'),
            ],
            [
                'label' => t('install.req.mysql'),
                'ok' => in_array('mysql', $drivers, true),
                'detail' => in_array('mysql', $drivers, true) ? t('install.req.enabled') : t('install.req.missing'),
                'required' => false,
                'hint' => t('install.req.mysql_hint'),
            ],
            [
                'label' => t('install.req.pgsql'),
                'ok' => in_array('pgsql', $drivers, true),
                'detail' => in_array('pgsql', $drivers, true) ? t('install.req.enabled') : t('install.req.missing'),
                'required' => false,
                'hint' => t('install.req.pgsql_hint'),
            ],
            [
                'label' => t('install.req.openssl'),
                'ok' => extension_loaded('openssl'),
                'detail' => extension_loaded('openssl') ? t('install.req.enabled') : t('install.req.missing'),
                'required' => true,
                'hint' => t('install.req.openssl_hint'),
            ],
            [
                'label' => t('install.req.mbstring'),
                'ok' => extension_loaded('mbstring'),
                'detail' => extension_loaded('mbstring') ? t('install.req.enabled') : t('install.req.fallback'),
                'required' => false,
                'hint' => t('install.req.mbstring_hint'),
            ],
            [
                'label' => t('install.req.fileinfo'),
                'ok' => extension_loaded('fileinfo'),
                'detail' => extension_loaded('fileinfo') ? t('install.req.enabled') : t('install.req.missing'),
                'required' => true,
                'hint' => t('install.req.fileinfo_hint'),
            ],
            [
                'label' => t('install.req.json'),
                'ok' => function_exists('json_encode'),
                'detail' => function_exists('json_encode') ? t('install.req.enabled') : t('install.req.missing'),
                'required' => true,
                'hint' => t('install.req.json_hint'),
            ],
            [
                'label' => t('install.req.sessions'),
                'ok' => function_exists('session_start'),
                'detail' => function_exists('session_start') ? t('install.req.enabled') : t('install.req.missing'),
                'required' => true,
                'hint' => t('install.req.sessions_hint'),
            ],
            [
                'label' => t('install.req.writable'),
                'ok' => $storageOk,
                'detail' => $storageOk ? t('install.req.writable_ok') : t('install.req.writable_no'),
                'required' => true,
                'hint' => t('install.req.writable_hint'),
            ],
            [
                'label' => t('install.req.https'),
                'ok' => Request::current()->isSecure(),
                'detail' => Request::current()->isSecure() ? t('install.req.enabled') : t('install.req.http_only'),
                'required' => false,
                'hint' => t('install.req.https_hint'),
            ],
        ];
    }

    public static function canInstall(): bool
    {
        $drivers = PDO::getAvailableDrivers();
        if (array_intersect(Database::DRIVERS, $drivers) === []) {
            return false;
        }
        foreach (self::requirements() as $requirement) {
            if ($requirement['required'] && !$requirement['ok']) {
                return false;
            }
        }
        return true;
    }

    /**
     * @return list<array{name: string, label: string, available: bool, stars: int, rating: string, summary: string, recommended: string, notes: list<array{type: string, text: string}>}>
     */
    public static function drivers(): array
    {
        $drivers = class_exists(PDO::class) ? PDO::getAvailableDrivers() : [];
        return [
            [
                'name' => 'sqlite',
                'label' => t('install.db.sqlite'),
                'available' => in_array('sqlite', $drivers, true),
                'stars' => 4,
                'rating' => t('install.db.sqlite_rating'),
                'summary' => t('install.db.sqlite_summary'),
                'recommended' => t('install.db.recommended'),
                'notes' => [
                    ['type' => 'good', 'text' => t('install.db.sqlite_n1')],
                    ['type' => 'good', 'text' => t('install.db.sqlite_n2')],
                    ['type' => 'warn', 'text' => t('install.db.sqlite_n3')],
                ],
            ],
            [
                'name' => 'mysql',
                'label' => t('install.db.mysql'),
                'available' => in_array('mysql', $drivers, true),
                'stars' => 5,
                'rating' => t('install.db.mysql_rating'),
                'summary' => t('install.db.mysql_summary'),
                'recommended' => '',
                'notes' => [
                    ['type' => 'good', 'text' => t('install.db.mysql_n1')],
                    ['type' => 'good', 'text' => t('install.db.mysql_n2')],
                    ['type' => 'warn', 'text' => t('install.db.mysql_n3')],
                    ['type' => 'warn', 'text' => t('install.db.mysql_n4')],
                ],
            ],
            [
                'name' => 'pgsql',
                'label' => t('install.db.pgsql'),
                'available' => in_array('pgsql', $drivers, true),
                'stars' => 5,
                'rating' => t('install.db.pgsql_rating'),
                'summary' => t('install.db.pgsql_summary'),
                'recommended' => '',
                'notes' => [
                    ['type' => 'good', 'text' => t('install.db.pgsql_n1')],
                    ['type' => 'good', 'text' => t('install.db.pgsql_n2')],
                    ['type' => 'warn', 'text' => t('install.db.pgsql_n3')],
                    ['type' => 'warn', 'text' => t('install.db.pgsql_n4')],
                ],
            ],
        ];
    }

    /** @param array<string, mixed> $config */
    public static function testDatabase(array $config): string
    {
        $db = new Database($config);
        $db->value('SELECT 1');
        return match ($db->driver()) {
            'mysql' => 'MySQL ' . (string) $db->value('SELECT VERSION()'),
            'pgsql' => 'PostgreSQL ' . (string) $db->value('SHOW server_version'),
            default => 'SQLite ' . (string) $db->value('SELECT sqlite_version()'),
        };
    }

    public static function baseUrl(): string
    {
        $request = Request::current();
        return $request->scheme() . '://' . $request->host() . fortress_base_path();
    }

    /**
     * @param array<string, mixed> $dbConfig
     * @param array<string, mixed> $site
     * @param array<string, mixed> $admin
     */
    public static function install(array $dbConfig, array $site, array $admin): int
    {
        if (fortress_is_installed()) {
            throw new RuntimeException(t('install.already_installed'));
        }

        $config = [
            'app_key' => base64_encode(random_bytes(32)),
            'base_url' => rtrim((string) ($site['base_url'] ?? ''), '/'),
            'db' => $dbConfig,
            'security' => [
                'force_https' => (bool) ($site['force_https'] ?? false),
                'trusted_proxies' => [],
                'session_name' => 'fortress_sid',
            ],
            'installed_at' => now_iso(),
        ];

        self::writeConfig($config);

        try {
            $db = new Database($dbConfig);
            (new Migrator($db))->run();
            Settings::flush();
            Settings::load($db);

            $locales = array_values(array_intersect(FORTRESS_LOCALES, (array) ($site['enabled_locales'] ?? ['en'])));
            if ($locales === []) {
                $locales = ['en'];
            }
            $defaultLocale = I18n::valid((string) ($site['default_locale'] ?? 'en')) ? (string) $site['default_locale'] : 'en';
            if (!in_array($defaultLocale, $locales, true)) {
                $locales[] = $defaultLocale;
            }

            Settings::setMany($db, [
                'site_name' => (string) ($site['site_name'] ?? 'Fortress CMS'),
                'site_tagline' => (string) ($site['site_tagline'] ?? ''),
                'site_description' => (string) ($site['site_description'] ?? ''),
                'contact_email' => (string) ($site['contact_email'] ?? ''),
                'security_contact' => (string) ($site['security_contact'] ?? ''),
                'default_locale' => $defaultLocale,
                'enabled_locales' => (string) json_encode(array_values($locales)),
                'posts_per_page' => '9',
                'theme' => 'aurora',
                'home_mode' => 'landing',
                'landing_enabled' => '1',
                'force_https' => !empty($site['force_https']) ? '1' : '0',
                'seo_index' => '1',
                'require_2fa' => '0',
                'session_idle_minutes' => '45',
                'api_rate_limit' => '120',
                'upload_max_mb' => '10',
                'video_max_mb' => '50',
                'api_cors_origins' => '[]',
                'debug' => '0',
                'ai_enabled' => '0',
                'ai_provider' => 'openai',
                'ai_automation' => 'manual',
                'ai_cron_token' => bin2hex(random_bytes(24)),
                'llms_enabled' => '1',
                'llms_full' => '1',
                'llms_article_links' => '1',
                'live_enabled' => '0',
            ]);

            $email = Str::normalizeEmail((string) $admin['email']);
            $existing = $db->fetch('SELECT * FROM users WHERE email = ?', [$email]);
            if ($existing !== null) {
                $db->update('users', [
                    'name' => (string) $admin['name'],
                    'password_hash' => Password::hash((string) $admin['password']),
                    'role' => 'admin',
                    'updated_at' => now_iso(),
                ], ['id' => (int) $existing['id']]);
                $adminId = (int) $existing['id'];
            } else {
                $adminId = $db->insert('users', [
                    'email' => $email,
                    'name' => (string) $admin['name'],
                    'password_hash' => Password::hash((string) $admin['password']),
                    'role' => 'admin',
                    'totp_secret' => null,
                    'totp_enabled' => 0,
                    'recovery_codes' => null,
                    'session_version' => 1,
                    'last_login_at' => null,
                    'created_at' => now_iso(),
                    'updated_at' => now_iso(),
                ]);
            }

            Content::boot($db);
            Media::boot($db);
            I18n::init($defaultLocale, $defaultLocale);

            if ((int) $db->value('SELECT COUNT(*) FROM content') === 0) {
                $mediaIds = self::seedDemoMedia($adminId);
                self::seedDemoContent($adminId, $email, $locales, $mediaIds);
            }

            self::writeLock();
            self::hardenPermissions();

            Audit::log($db, 'install.completed', 'instance', ['version' => FORTRESS_VERSION], $adminId, $email);
            Hooks::doAction('install.completed', $db, $adminId);

            return $adminId;
        } catch (\Throwable $e) {
            @unlink(FORTRESS_CONFIG);
            @unlink(FORTRESS_LOCK);
            Settings::flush();
            throw $e;
        }
    }

    /** @return array<string, mixed>|null */
    public static function lockInfo(): ?array
    {
        if (!is_file(FORTRESS_LOCK)) {
            return null;
        }
        $data = json_decode((string) file_get_contents(FORTRESS_LOCK), true);
        return is_array($data) ? $data : null;
    }

    /** @param array<string, mixed> $config */
    private static function writeConfig(array $config): void
    {
        $content = "<?php\n\n// Generated by the Fortress CMS installer. Keep this file private.\nreturn " . var_export($config, true) . ";\n";
        self::atomicWrite(FORTRESS_CONFIG, $content, 0640);
    }

    private static function writeLock(): void
    {
        $payload = [
            'installed_at' => now_iso(),
            'version' => FORTRESS_VERSION,
            'php' => PHP_VERSION,
            'config_sha256' => is_file(FORTRESS_CONFIG) ? hash_file('sha256', FORTRESS_CONFIG) : '',
        ];
        self::atomicWrite(FORTRESS_LOCK, (string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), 0640);
    }

    private static function atomicWrite(string $path, string $content, int $mode): void
    {
        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
            throw new RuntimeException(t('install.error.storage'));
        }
        $tmp = $path . '.tmp.' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $content, LOCK_EX) === false) {
            @unlink($tmp);
            throw new RuntimeException(t('install.error.storage'));
        }
        @chmod($tmp, $mode);
        if (!@rename($tmp, $path)) {
            @unlink($tmp);
            throw new RuntimeException(t('install.error.storage'));
        }
        @chmod($path, $mode);
    }

    private static function hardenPermissions(): void
    {
        @chmod(FORTRESS_CONFIG, 0640);
        @chmod(FORTRESS_LOCK, 0640);
        foreach (['logs', 'cache', 'uploads', 'sessions'] as $dir) {
            $path = FORTRESS_STORAGE . '/' . $dir;
            if (is_dir($path)) {
                @chmod($path, 0750);
            }
        }
    }

    /** @param list<string> $locales */
    /**
     * Copy the demo media set shipped in assets/demo/ into storage/uploads/ and
     * register it. Every supported type is represented — jpg, png, webp, gif,
     * pdf, mp4, webm — so a fresh install has something real to look at in the
     * media library instead of an empty screen.
     *
     * @return array<string, int> key => media id
     */
    private static function seedDemoMedia(int $adminId): array
    {
        $source = FORTRESS_ROOT . '/assets/demo';
        if (!is_dir($source) || !is_dir(FORTRESS_UPLOADS)) {
            return [];
        }

        $samples = [
            'studio' => ['studio-lumiere-du-matin.jpg', 'image/jpeg', 1600, 900, 'Studio, lumière du matin'],
            'portrait' => ['portrait-augustine.png', 'image/png', 900, 1200, 'Portrait d’Augustine'],
            'planches' => ['planches-contact-serie-7.webp', 'image/webp', 1500, 1000, 'Planches contact, série 7'],
            'archive' => ['archives-boites-1962.gif', 'image/gif', 1200, 800, 'Archives, boîtes de 1962'],
            'pdf' => ['dossier-presse.pdf', 'application/pdf', 0, 0, 'Dossier de presse'],
            'mp4' => ['serie-7.mp4', 'video/mp4', 0, 0, 'Série 7, montage court'],
            'webm' => ['serie-7.webm', 'video/webm', 0, 0, 'Série 7, montage court (WebM)'],
        ];

        $ids = [];
        foreach ($samples as $key => [$file, $mime, $width, $height, $alt]) {
            $from = $source . '/' . $file;
            if (!is_file($from)) {
                continue;
            }
            $filename = gmdate('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . pathinfo($file, PATHINFO_EXTENSION);
            $target = FORTRESS_UPLOADS . '/' . $filename;
            if (!@copy($from, $target)) {
                continue;
            }
            @chmod($target, 0640);

            $ids[$key] = Media::register(
                $filename,
                $file,
                $mime,
                (int) filesize($target),
                $width,
                $height,
                $alt,
                $adminId
            );
        }

        return $ids;
    }

    private static function seedDemoContent(int $adminId, string $email, array $locales, array $media = []): void
    {
        $titles = [
            'about' => ['en' => 'About', 'fr' => 'À propos', 'es' => 'Acerca de', 'de' => 'Über uns'],
            'privacy' => ['en' => 'Privacy', 'fr' => 'Confidentialité', 'es' => 'Privacidad', 'de' => 'Datenschutz'],
            'welcome' => ['en' => 'Welcome to Fortress CMS', 'fr' => 'Bienvenue dans Fortress CMS', 'es' => 'Bienvenido a Fortress CMS', 'de' => 'Willkommen bei Fortress CMS'],
        ];
        $bodies = [
            'about' => [
                'en' => "# About this site\n\nThis website runs on **Fortress CMS**, a security-first PHP content management system.\n\n- No third-party runtime dependencies\n- Argon2id password hashing and optional TOTP two-factor authentication\n- Strict Content-Security-Policy, CSRF protection and prepared statements\n- Built-in translations: English, French, Spanish and German\n\nUse the administration panel to replace this page with your own content.",
                'fr' => "# À propos de ce site\n\nCe site utilise **Fortress CMS**, un CMS PHP pensé d'abord pour la sécurité.\n\n- Aucune dépendance externe à l'exécution\n- Hachage Argon2id et authentification à deux facteurs TOTP en option\n- Content-Security-Policy stricte, protection CSRF et requêtes préparées\n- Traductions intégrées : anglais, français, espagnol et allemand\n\nUtilisez l'administration pour remplacer cette page par votre propre contenu.",
                'es' => "# Acerca de este sitio\n\nEste sitio funciona con **Fortress CMS**, un CMS PHP centrado en la seguridad.\n\n- Sin dependencias externas en tiempo de ejecución\n- Hash Argon2id y autenticación de dos factores TOTP opcional\n- Content-Security-Policy estricta, protección CSRF y consultas preparadas\n- Traducciones integradas: inglés, francés, español y alemán\n\nUsa el panel de administración para sustituir esta página por tu propio contenido.",
                'de' => "# Über diese Website\n\nDiese Website läuft mit **Fortress CMS**, einem PHP-CMS mit Sicherheit an erster Stelle.\n\n- Keine externen Laufzeitabhängigkeiten\n- Argon2id-Passwort-Hashing und optionale TOTP-Zwei-Faktor-Authentifizierung\n- Strikte Content-Security-Policy, CSRF-Schutz und Prepared Statements\n- Integrierte Übersetzungen: Englisch, Französisch, Spanisch und Deutsch\n\nNutze die Verwaltung, um diese Seite durch eigene Inhalte zu ersetzen.",
            ],
            'privacy' => [
                'en' => "# Privacy\n\nFortress CMS stores only the data required to operate the site: content, media metadata, security audit events and API key hashes.\n\nPasswords are hashed with Argon2id and API keys are stored as SHA-256 hashes. No analytics script, advertising pixel or external font is loaded by default.\n\nContact the site owner for access or deletion requests.",
                'fr' => "# Confidentialité\n\nFortress CMS ne conserve que les données nécessaires au fonctionnement du site : contenus, métadonnées des médias, événements d'audit de sécurité et empreintes des clés API.\n\nLes mots de passe sont hachés avec Argon2id et les clés API sont stockées sous forme d'empreintes SHA-256. Aucun script d'analyse, pixel publicitaire ou police externe n'est chargé par défaut.\n\nContactez le propriétaire du site pour toute demande d'accès ou de suppression.",
                'es' => "# Privacidad\n\nFortress CMS solo almacena los datos necesarios para operar el sitio: contenidos, metadatos de medios, eventos de auditoría de seguridad y hashes de claves API.\n\nLas contraseñas se protegen con Argon2id y las claves API se guardan como hashes SHA-256. Por defecto no se carga ningún script de analítica, píxel publicitario ni fuente externa.\n\nContacta con el propietario del sitio para solicitudes de acceso o eliminación.",
                'de' => "# Datenschutz\n\nFortress CMS speichert nur die für den Betrieb nötigen Daten: Inhalte, Medienmetadaten, Sicherheits-Audit-Ereignisse und Hashes von API-Schlüsseln.\n\nPasswörter werden mit Argon2id gehasht, API-Schlüssel als SHA-256-Hash gespeichert. Standardmäßig werden keine Analyse-Skripte, Werbepixel oder externen Schriften geladen.\n\nFür Auskunfts- oder Löschungsanfragen wende dich an den Seitenbetreiber.",
            ],
            'welcome' => [
                'en' => "# Welcome\n\nYou are reading a post stored in **Fortress CMS**. The same content can exist in English, French, Spanish and German, each with its own translated slug.\n\n## Security by default\n\nThe administration panel is protected by CSRF tokens, rate limiting, strict session handling and optional TOTP. Uploads are validated by MIME type and served through PHP with `nosniff`.\n\n## Extend with plugins\n\nPlugins receive a documented API: hooks, filters, routes, admin pages, settings, i18n and rate limiting. See the in-app documentation for examples.\n\n> Delete this post when you are ready to publish your own content.",
                'fr' => "# Bienvenue\n\nVous lisez un article stocké dans **Fortress CMS**. Le même contenu peut exister en anglais, français, espagnol et allemand, avec un slug traduit pour chaque langue.\n\n## Sécurité par défaut\n\nL'administration est protégée par des jetons CSRF, une limitation du débit, une gestion de session stricte et TOTP en option. Les fichiers envoyés sont validés par type MIME et servis via PHP avec `nosniff`.\n\n## Étendre avec des plugins\n\nLes plugins disposent d'une API documentée : hooks, filtres, routes, pages d'administration, réglages, i18n et limitation du débit. Consultez la documentation intégrée pour des exemples.\n\n> Supprimez cet article lorsque vous êtes prêt à publier vos propres contenus.",
                'es' => "# Bienvenido\n\nEstás leyendo una entrada almacenada en **Fortress CMS**. El mismo contenido puede existir en inglés, francés, español y alemán, cada uno con su propio slug traducido.\n\n## Seguridad por defecto\n\nEl panel de administración está protegido con tokens CSRF, limitación de peticiones, gestión estricta de sesiones y TOTP opcional. Las subidas se validan por tipo MIME y se sirven mediante PHP con `nosniff`.\n\n## Amplía con plugins\n\nLos plugins reciben una API documentada: hooks, filtros, rutas, páginas de administración, ajustes, i18n y limitación de peticiones. Consulta la documentación integrada para ver ejemplos.\n\n> Elimina esta entrada cuando estés listo para publicar tu propio contenido.",
                'de' => "# Willkommen\n\nDu liest einen Beitrag aus **Fortress CMS**. Derselbe Inhalt kann auf Englisch, Französisch, Spanisch und Deutsch existieren – jeweils mit einem übersetzten Slug.\n\n## Sicherheit standardmäßig\n\nDie Verwaltung ist durch CSRF-Token, Rate-Limiting, strikte Sitzungsverwaltung und optionales TOTP geschützt. Uploads werden nach MIME-Typ geprüft und über PHP mit `nosniff` ausgeliefert.\n\n## Mit Plugins erweitern\n\nPlugins erhalten eine dokumentierte API: Hooks, Filter, Routen, Admin-Seiten, Einstellungen, i18n und Rate-Limiting. Beispiele findest du in der integrierten Dokumentation.\n\n> Lösche diesen Beitrag, sobald du eigene Inhalte veröffentlichen möchtest.",
            ],
        ];

        $aboutTranslations = [];
        $privacyTranslations = [];
        $welcomeTranslations = [];
        foreach ($locales as $locale) {
            $aboutTranslations[$locale] = [
                'title' => $titles['about'][$locale] ?? $titles['about']['en'],
                'slug' => 'about',
                'excerpt' => '',
                'body_md' => $bodies['about'][$locale] ?? $bodies['about']['en'],
            ];
            $privacyTranslations[$locale] = [
                'title' => $titles['privacy'][$locale] ?? $titles['privacy']['en'],
                'slug' => 'privacy',
                'excerpt' => '',
                'body_md' => $bodies['privacy'][$locale] ?? $bodies['privacy']['en'],
            ];
            $welcomeTranslations[$locale] = [
                'title' => $titles['welcome'][$locale] ?? $titles['welcome']['en'],
                'slug' => 'welcome-' . $locale,
                'excerpt' => '',
                'body_md' => $bodies['welcome'][$locale] ?? $bodies['welcome']['en'],
            ];
        }

        self::seedContent([
            'type' => 'page',
            'status' => 'published',
            'in_menu' => true,
            'menu_order' => 10,
            'is_home' => false,
            'translations' => $aboutTranslations,
        ], $adminId, $email);

        self::seedContent([
            'type' => 'page',
            'status' => 'published',
            'in_menu' => false,
            'menu_order' => 20,
            'is_home' => false,
            'translations' => $privacyTranslations,
        ], $adminId, $email);

        self::seedContent([
            'type' => 'post',
            'status' => 'published',
            'in_menu' => false,
            'featured_image' => $media['studio'] ?? 0,
            'translations' => $welcomeTranslations,
        ], $adminId, $email);
    }

    /** @param array<string, mixed> $data */
    private static function seedContent(array $data, int $adminId, string $email): void
    {
        $result = Content::save($data, $adminId, $email);
        if (!$result['ok']) {
            error_log('[install] demo content "' . ($data['type'] ?? '?') . '" not created: ' . implode(' ', $result['errors'] ?? []));
        }
    }
}
