<?php

declare(strict_types=1);

namespace Fortress\Core;

/**
 * Public, read-only demonstration of the administration panel.
 *
 * The visitor browses the real panel — same routes, same controllers, same
 * templates — against a throwaway SQLite database seeded with fictional
 * content. Two guarantees hold by construction rather than by discipline:
 *
 *   1. it is not the live database: a separate file under storage/cache/demo,
 *      never opened by any other route;
 *   2. it cannot be written to: the connection is opened with
 *      `PRAGMA query_only = ON`, and App refuses every non-GET request to
 *      /demo-admin before routing.
 *
 * The demo is therefore safe to expose on a marketing site, and honest: what
 * the visitor clicks through is the panel, not a screenshot of it.
 */
final class Demo
{
    /** Prefix of the public demo, e.g. /demo-admin and /demo-admin/content. */
    public const PREFIX = '/demo-admin';

    private const DB_FILE = '/cache/demo/admin.sqlite';
    private const META_FILE = '/cache/demo/admin.json';

    /** Bumped when the seeded content changes, so stale databases are rebuilt. */
    private const REVISION = 4;

    private static ?array $user = null;

    public static function isPath(string $path): bool
    {
        return $path === self::PREFIX || str_starts_with($path, self::PREFIX . '/');
    }

    /** Turn /demo-admin/content into the real panel route /admin/content. */
    public static function rebase(string $path): string
    {
        $rest = substr($path, strlen(self::PREFIX));

        return $rest === '' || $rest === '/' ? '/admin' : '/admin' . $rest;
    }

    /**
     * The only POST the demo accepts: the editor preview. It renders Markdown to
     * HTML and returns it; no row is read, nothing is written. Every other write
     * stays refused with 405.
     */
    public static function isReadOnlyPost(string $path): bool
    {
        return self::rebase($path) === '/admin/content/preview';
    }

    /** True when this request is served by the demo (see App::run). */
    public static function enabled(): bool
    {
        return App::$demoMode;
    }

    /** True when the panel demo is published, whatever the current path. */
    public static function publiclyEnabled(): bool
    {
        return (bool) App::config('security.admin_demo', true);
    }

    public static function throttled(string $ip): ?int
    {
        $limit = RateLimiter::hitFile('demo-admin:' . $ip, 240, 600);

        return $limit['allowed'] ? null : (int) $limit['retry_after'];
    }

    /**
     * The demo connection: opened read-only, on a copy of the CMS schema that
     * lives outside the paths any other route can reach.
     */
    public static function database(): Database
    {
        $path = self::dbPath();
        if (!self::isFresh($path)) {
            self::build($path);
        }

        $db = new Database(['driver' => 'sqlite', 'path' => $path]);
        /* Last line of defence: even a bug in a GET handler cannot write. */
        $db->pdo()->exec('PRAGMA query_only = ON');

        return $db;
    }

    /** The fictional administrator the panel is signed in as. */
    public static function user(): array
    {
        if (self::$user === null) {
            $db = App::$db;
            $row = $db instanceof Database
                ? $db->fetch("SELECT * FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1")
                : null;
            self::$user = $row ?? [
                'id' => 0,
                'name' => 'Demo',
                'email' => 'demo@fortress.test',
                'role' => 'admin',
                'totp_enabled' => 0,
                'session_version' => 1,
            ];
        }

        return self::$user;
    }

    /**
     * A media row in the demo points at a generated sample (or at nothing, for
     * a PDF). Serve the shipped file when the filename matches the sample set,
     * and a drawn placeholder otherwise — never a broken image.
     */
    public static function serveMedia(int $id, string $requestedName): Response
    {
        $db = App::$db;
        $row = $db instanceof Database ? $db->fetch('SELECT * FROM media WHERE id = ?', [$id]) : null;

        if ($row !== null) {
            $filename = basename((string) $row['filename']);
            if ($requestedName !== '' && !hash_equals($filename, basename($requestedName))) {
                throw new HttpException(404);
            }
            $sample = FORTRESS_ROOT . '/assets/demo/' . $filename;
            if (in_array($filename, self::sampleFiles(), true) && is_file($sample)) {
                $mime = (string) $row['mime'];
                $response = Media::kind($mime) === 'video'
                    ? Response::rangedFile($sample, $mime, false, (string) $row['original_name'], 3600)
                    : Response::file($sample, $mime, $mime === 'application/pdf', (string) $row['original_name'], 3600);

                return $response->withHeader('Cross-Origin-Resource-Policy', 'cross-origin');
            }
        }

        return self::placeholder($id);
    }

    /** @return list<string> */
    private static function sampleFiles(): array
    {
        return [
            'studio-lumiere-du-matin.jpg',
            'portrait-augustine.png',
            'planches-contact-serie-7.webp',
            'archives-boites-1962.gif',
            'dossier-presse.pdf',
            'serie-7.mp4',
            'serie-7.webm',
        ];
    }

    /** Extension → MIME for the shipped sample set. */
    private const SAMPLE_MIME = [
        'jpg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'pdf' => 'application/pdf',
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
    ];

    /**
     * Serve one file of the shipped sample set on /demo-media/{id}/{name}. The
     * demo panel points its thumbnails here: a visitor's browser never reaches
     * the real library, and no database is opened just to show a picture.
     */
    public static function serveSample(string $requestedName): Response
    {
        $name = basename($requestedName);
        if ($name === '' || !in_array($name, self::sampleFiles(), true)) {
            throw new HttpException(404);
        }
        $path = FORTRESS_ROOT . '/assets/demo/' . $name;
        if (!is_file($path)) {
            throw new HttpException(404);
        }
        $mime = self::SAMPLE_MIME[strtolower((string) pathinfo($name, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
        $response = str_starts_with($mime, 'video/')
            ? Response::rangedFile($path, $mime, false, $name, 3600)
            : Response::file($path, $mime, $mime === 'application/pdf', $name, 3600);

        return $response->withHeader('Cross-Origin-Resource-Policy', 'cross-origin');
    }

    /**
     * Media thumbnails in the demo point at rows whose files intentionally do
     * not exist: rather than a broken image, serve a generated placeholder.
     */
    public static function placeholder(int $id): Response
    {
        $id = max(1, $id);
        $hue = [206, 214, 198, 222][$id % 4];
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 800" role="img" aria-label="Démo">'
            . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0" stop-color="hsl(' . $hue . ',18%,72%)"/>'
            . '<stop offset="1" stop-color="hsl(' . ($hue + 6) . ',16%,38%)"/>'
            . '</linearGradient></defs>'
            . '<rect width="1200" height="800" fill="url(#g)"/>'
            . '<g fill="none" stroke="#ffffff" stroke-opacity=".22" stroke-width="2">'
            . '<path d="M0 620 300 400l220 160 240-200 240 180 200-140"/>'
            . '<path d="M0 700 300 480l220 160 240-200 240 180 200-140"/>'
            . '</g>'
            . '<circle cx="960" cy="190" r="58" fill="#ffffff" fill-opacity=".28"/>'
            . '<text x="40" y="760" font-family="monospace" font-size="26" fill="#ffffff" fill-opacity=".6" letter-spacing="6">DÉMO</text>'
            . '</svg>';

        return Response::html($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private static function dbPath(): string
    {
        return FORTRESS_STORAGE . self::DB_FILE;
    }

    private static function metaPath(): string
    {
        return FORTRESS_STORAGE . self::META_FILE;
    }

    private static function isFresh(string $path): bool
    {
        if (!is_file($path) || !is_file(self::metaPath())) {
            return false;
        }
        $meta = json_decode((string) @file_get_contents(self::metaPath()), true);
        if (!is_array($meta)) {
            return false;
        }

        return (int) ($meta['revision'] ?? 0) === self::REVISION
            && (string) ($meta['schema'] ?? '') === FORTRESS_SCHEMA_VERSION
            && (string) ($meta['cms'] ?? '') === FORTRESS_VERSION;
    }

    /**
     * Seed into a temporary file, then move it into place: two visitors hitting
     * the demo at the same time can never observe a half-built database.
     */
    private static function build(string $path): void
    {
        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new HttpException(503, 'The demo needs a writable storage/cache directory.');
        }

        $lock = @fopen($dir . '/build.lock', 'c');
        if ($lock === false) {
            throw new HttpException(503, 'The demo is unavailable.');
        }
        @chmod($dir . '/build.lock', 0640);

        try {
            if (!flock($lock, LOCK_EX)) {
                throw new HttpException(503, 'The demo is unavailable.');
            }
            /* Another request may have finished building while we waited. */
            if (self::isFresh($path)) {
                return;
            }

            $temporary = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
            @unlink($temporary);
            try {
                self::seed($temporary);
                foreach (['', '-wal', '-shm'] as $suffix) {
                    @unlink($path . $suffix);
                }
                if (!@rename($temporary, $path)) {
                    throw new HttpException(503, 'The demo could not be published.');
                }
                @chmod($path, 0640);
                self::writeMeta();
            } catch (\Throwable $e) {
                foreach (['', '-wal', '-shm'] as $suffix) {
                    @unlink($temporary . $suffix);
                }
                throw $e;
            } finally {
                flock($lock, LOCK_UN);
            }
        } finally {
            fclose($lock);
        }
    }

    private static function writeMeta(): void
    {
        $meta = [
            'revision' => self::REVISION,
            'schema' => FORTRESS_SCHEMA_VERSION,
            'cms' => FORTRESS_VERSION,
            'built_at' => now_iso(),
        ];
        @file_put_contents(self::metaPath(), (string) json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
        @chmod(self::metaPath(), 0640);
    }

    private static function seed(string $path): void
    {
        $db = new Database(['driver' => 'sqlite', 'path' => $path]);
        (new Migrator($db))->run();

        $now = time();
        $stamp = static fn (int $offset): string => gmdate('Y-m-d\TH:i:s\Z', $now - $offset);

        Settings::setMany($db, [
            'site_name' => 'Northfield Studio',
            'site_tagline' => 'Notes, essais, photographies.',
            'site_description' => 'Un studio photographique indépendant : notes de terrain, essais et archives.',
            'footer_text' => 'Northfield Studio — 14 rue des Archives, Lyon.',
            'contact_email' => 'bonjour@northfield.studio',
            'security_contact' => 'security@northfield.studio',
            'default_locale' => 'fr',
            'enabled_locales' => '["fr","en","es","de"]',
            'posts_per_page' => '9',
            'theme' => 'photo',
            'theme_tint' => 'azure',
            'home_mode' => 'landing',
            'landing_enabled' => '1',
            'force_https' => '0',
            'seo_index' => '1',
            'require_2fa' => '1',
            'session_idle_minutes' => '45',
            'api_rate_limit' => '120',
            'upload_max_mb' => '5',
            'api_cors_origins' => '[]',
            'ai_enabled' => '1',
            'ai_provider' => 'mistral',
            'ai_automation' => 'assist',
            'ai_tone' => 'sobre, précis, sans emphase',
            'ai_cron_token' => 'demo-token-not-a-secret',
            'llms_enabled' => '1',
            'llms_full' => '1',
            'llms_article_links' => '1',
            'consent_enabled' => '1',
            'consent_version' => '1',
            'consent_policy_slug' => 'privacy',
            'ai_disclosure' => 'badge',
            'live_enabled' => '0',
        ]);

        $adminId = $db->insert('users', [
            'email' => 'demo@fortress.test',
            'name' => 'Camille Roux',
            'password_hash' => password_hash(bin2hex(random_bytes(32)), PASSWORD_BCRYPT, ['cost' => 12]),
            'role' => 'admin',
            'totp_secret' => null,
            'totp_enabled' => 1,
            'recovery_codes' => '[]',
            'session_version' => 1,
            'last_login_at' => $stamp(3600),
            'created_at' => $stamp(86400 * 120),
            'updated_at' => $stamp(3600),
        ]);

        $media = [];
        $samples = [
            ['studio-lumiere-du-matin.jpg', 'image/jpeg', 1600, 900, 'Studio, lumière du matin', 167_900],
            ['portrait-augustine.png', 'image/png', 900, 1200, 'Portrait d’Augustine', 89_100],
            ['planches-contact-serie-7.webp', 'image/webp', 1500, 1000, 'Planches contact, série 7', 31_700],
            ['archives-boites-1962.gif', 'image/gif', 1200, 800, 'Archives, boîtes de 1962', 217_000],
            ['dossier-presse.pdf', 'application/pdf', 0, 0, 'Dossier de presse', 1_100],
            ['serie-7.mp4', 'video/mp4', 0, 0, 'Série 7, montage court', 7_200],
            ['serie-7.webm', 'video/webm', 0, 0, 'Série 7, montage court (WebM)', 23_500],
        ];
        foreach ($samples as $index => [$file, $mime, $width, $height, $alt, $size]) {
            $media[] = $db->insert('media', [
                'filename' => $file,
                'original_name' => $file,
                'mime' => $mime,
                'size' => $size,
                'width' => $width,
                'height' => $height,
                'alt' => $alt,
                'uploaded_by' => $adminId,
                'created_at' => $stamp(86400 * (12 + $index) + 300),
            ]);
        }

        $seedContent = static function (array $item, array $translations) use ($db, $adminId): int {
            $id = $db->insert('content', [
                'type' => $item['type'],
                'status' => $item['status'],
                'author_id' => $adminId,
                'featured_image' => $item['featured_image'] ?? null,
                'in_menu' => $item['in_menu'] ?? 0,
                'menu_order' => $item['menu_order'] ?? 0,
                'is_home' => 0,
                'auto_publish' => 0,
                'ai_generated' => $item['ai_generated'] ?? 0,
                'ai_watermark' => $item['ai_generated'] ?? 0,
                'created_at' => $item['created_at'],
                'updated_at' => $item['updated_at'] ?? $item['created_at'],
                'published_at' => $item['published_at'],
            ]);
            foreach ($translations as $locale => [$title, $slug, $excerpt, $body]) {
                $db->insert('content_translations', [
                    'content_id' => $id,
                    'locale' => $locale,
                    'title' => $title,
                    'slug' => $slug,
                    'excerpt' => $excerpt,
                    'body_md' => $body,
                    'body_html' => Markdown::render($body),
                    'seo_title' => null,
                    'seo_description' => null,
                ]);
            }

            return $id;
        };

        $posts = [
            [
                'item' => ['type' => 'post', 'status' => 'published', 'featured_image' => $media[0], 'published_at' => $stamp(86400 * 2), 'created_at' => $stamp(86400 * 9)],
                'fr' => [
                    'Pourquoi nous avons écrit notre lecteur ZIP',
                    'pourquoi-notre-lecteur-zip',
                    'Pas de shell, pas d’extension, pas de phar inscriptible. Deux cents lignes et une somme de contrôle.',
                    "# Pourquoi nous avons écrit notre lecteur ZIP\n\nL’archive de ce site est fabriquée par le site lui-même. Nous aurions pu appeler `zip`, ou compter sur l’extension PHP : les deux ajoutent une dépendance que nous ne pouvons pas auditer en dix minutes.\n\n## Ce que fait le nôtre\n\n- définit les entrées une par une, jamais un dossier entier ;\n- stocke tel quel ce qui est déjà compressé (woff2, jpg, png) ;\n- écrit un ZIP 2.0 lisible par n’importe quel outil, sans astuce propriétaire.\n\n> Un format standard, un fichier de moins de trois cents lignes, et aucune commande exécutée au passage.\n\nLa conséquence pratique : l’archive téléchargée depuis ce site ne contient jamais de base de données, de sessions ni de journaux.",
                ],
                'en' => [
                    'Why we wrote our own ZIP reader',
                    'why-we-wrote-our-own-zip-reader',
                    'No shell, no extension, no writable phar. Two hundred lines and a checksum.',
                    "# Why we wrote our own ZIP reader\n\nThe archive for this site is built by the site itself. We could have shelled out to `zip`, or leaned on the PHP extension: both add a dependency we cannot audit in ten minutes.\n\n## What ours does\n\n- writes entries one by one, never a whole directory;\n- stores already-compressed types as-is (woff2, jpg, png);\n- emits plain ZIP 2.0 that any tool can read.\n\n> A standard format, a file under three hundred lines, and no command executed along the way.\n\nThe practical consequence: the archive you download here never contains a database, sessions or logs.",
                ],
            ],
            [
                'item' => ['type' => 'post', 'status' => 'published', 'featured_image' => $media[3], 'published_at' => $stamp(86400 * 6), 'created_at' => $stamp(86400 * 14)],
                'fr' => [
                    'llms.txt, généré par article',
                    'llms-txt-genere-par-article',
                    'Un index pour le site, un fichier par page, construits à la publication.',
                    "# llms.txt, généré par article\n\nUn modèle de langage qui visite ce site reçoit une carte : `llms.txt` liste les pages, `llms-full.txt` donne le texte complet, et chaque article possède son propre fichier Markdown.\n\n## Pourquoi le générer\n\nUne page HTML est un document pour un navigateur. Un fichier Markdown est un document pour un lecteur automatique. Servir les deux coûte une fonction et un en-tête.\n\n- `\u{2F}llms.txt` — l’index, par langue ;\n- `\u{2F}llms-full.txt` — tout le texte publié ;\n- `\u{2F}llms/{slug}.md` — un article, hors navigation.\n\nLe contenu n’est jamais dupliqué : il est rendu à la demande depuis la base.",
                ],
                'en' => [
                    'llms.txt, generated per article',
                    'llms-txt-generated-per-article',
                    'One index for the site, one file per page, built at publish time.',
                    "# llms.txt, generated per article\n\nA language model visiting this site gets a map: `llms.txt` lists pages, `llms-full.txt` carries the full text, and every article has its own Markdown file.\n\n## Why generate it\n\nAn HTML page is a document for a browser. A Markdown file is a document for an automated reader. Serving both costs one function and one header.\n\n- `\u{2F}llms.txt` — the index, per locale;\n- `\u{2F}llms-full.txt` — all published text;\n- `\u{2F}llms/{slug}.md` — one article, without navigation.\n\nNothing is duplicated: it is rendered on demand from the database.",
                ],
            ],
            [
                'item' => ['type' => 'post', 'status' => 'published', 'featured_image' => $media[1], 'published_at' => $stamp(86400 * 11), 'created_at' => $stamp(86400 * 20)],
                'fr' => [
                    'Apportez votre clé IA',
                    'apportez-votre-cle-ia',
                    'Manuel par défaut. Vous décidez de ce que l’assistant peut toucher.',
                    "# Apportez votre clé IA\n\nLe moteur est éteint après l’installation. Il s’allume quand vous fournissez une clé, et il reste en mode manuel tant que vous ne changez pas ce réglage.\n\n## Trois modes\n\n1. **Manuel** — l’IA ne fait rien sans un clic.\n2. **Assisté** — elle propose, vous relisez.\n3. **Auto** — elle prépare des brouillons, jamais des publications, sauf si vous le demandez explicitement.\n\nLa clé est chiffrée au repos et n’est jamais réaffichée. Chaque appel est journalisé avec son fournisseur, son modèle, sa durée et son coût en jetons.",
                ],
                'en' => [
                    'Bring your own key',
                    'bring-your-own-key',
                    'Manual by default. You decide what the assistant may touch.',
                    "# Bring your own key\n\nThe engine is off after installation. It turns on when you supply a key, and it stays in manual mode until you change that setting.\n\n## Three modes\n\n1. **Manual** — the AI does nothing without a click.\n2. **Assist** — it proposes, you review.\n3. **Auto** — it prepares drafts, never publications, unless you ask for that explicitly.\n\nThe key is encrypted at rest and never echoed back. Every call is logged with its provider, model, duration and token use.",
                ],
            ],
            [
                'item' => ['type' => 'post', 'status' => 'published', 'published_at' => $stamp(86400 * 15), 'created_at' => $stamp(86400 * 26)],
                'fr' => [
                    'Quatre langues, un seul modèle',
                    'quatre-langues-un-seul-modele',
                    'Un article, quatre traductions, quatre slugs. Pas de duplicata dans la base.',
                    "# Quatre langues, un seul modèle\n\nUne entrée, plusieurs traductions : c’est la seule structure qui tienne quand le site grandit.\n\n## Ce que cela change\n\n- chaque langue a son slug, donc ses URL propres ;\n- une traduction manquante retombe sur la langue par défaut, sans page vide ;\n- le sélecteur de langue ne casse jamais un lien profond.\n\nLe tout tient dans deux tables, et le rendu ne fait qu’une requête par page.",
                ],
                'en' => [
                    'Four locales, one model',
                    'four-locales-one-model',
                    'One article, four translations, four slugs. No duplicates in the database.',
                    "# Four locales, one model\n\nOne entry, several translations: that is the only structure that holds as a site grows.\n\n## What it changes\n\n- each locale has its own slug, hence its own URL;\n- a missing translation falls back to the default language, never to a blank page;\n- the language switcher never breaks a deep link.\n\nAll of it fits in two tables, and a page render costs a single query.",
                ],
            ],
            [
                'item' => ['type' => 'post', 'status' => 'published', 'featured_image' => $media[2], 'published_at' => $stamp(86400 * 22), 'created_at' => $stamp(86400 * 30), 'ai_generated' => 1],
                'fr' => [
                    'La photographie comme mise en page',
                    'la-photographie-comme-mise-en-page',
                    'Le thème Photo retire tout ce qui n’est pas l’image. Cet article a été préparé avec l’assistant.',
                    "# La photographie comme mise en page\n\nLa plupart des thèmes traitent l’image comme un ornement : une vignette en haut de carte, un rayon de six pixels, une légende grise. Celui-ci part de l’inverse.\n\n## Trois décisions\n\n- la première image d’une liste occupe toute la largeur ;\n- les légendes passent en mono, jamais en prose ;\n- le fond est sombre, parce qu’une photo se juge sur du noir.\n\n> Si le texte doit gagner, il gagne par la mesure, pas par la couleur.\n\nCet article porte la marque IA : il a été rédigé avec l’assistant, relu et publié par un humain.",
                ],
                'en' => [
                    'The photograph as the layout',
                    'the-photograph-as-the-layout',
                    'The Photo theme removes everything that is not the image. This article was prepared with the assistant.',
                    "# The photograph as the layout\n\nMost themes treat the image as an ornament: a thumbnail on a card, a six-pixel radius, a grey caption. This one starts from the opposite end.\n\n## Three decisions\n\n- the first image in a list takes the full width;\n- captions are set in mono, never in prose;\n- the ground is dark, because a photograph is judged against black.\n\n> If the text must win, it wins by measure, not by colour.\n\nThis article carries the AI mark: drafted with the assistant, reviewed and published by a human.",
                ],
            ],
            [
                'item' => ['type' => 'post', 'status' => 'draft', 'featured_image' => $media[0], 'published_at' => null, 'created_at' => $stamp(86400 * 1)],
                'fr' => [
                    'Notes de terrain : un studio en juillet',
                    'notes-de-terrain-un-studio-en-juillet',
                    'Brouillon — ce que change une pièce sans fenêtre.',
                    "# Notes de terrain : un studio en juillet\n\n*Brouillon, non publié.*\n\nTrois semaines dans une pièce sans fenêtre, une lampe et un fond. Ce qui reste quand on retire le décor.\n\n## À finir\n\n- relever les mesures des trois dernières séances ;\n- demander les autorisations de publication ;\n- choisir la série de couvertures.",
                ],
                'en' => [
                    'Field notes: a studio in July',
                    'field-notes-a-studio-in-july',
                    'Draft — what a room without windows changes.',
                    "# Field notes: a studio in July\n\n*Draft, unpublished.*\n\nThree weeks in a room with no windows, one lamp and a backdrop. What remains once the set is gone.\n\n## To finish\n\n- collect the measurements from the last three sessions;\n- ask for publication permissions;\n- pick the cover series.",
                ],
            ],
        ];

        foreach ($posts as $post) {
            $seedContent($post['item'], ['fr' => $post['fr'], 'en' => $post['en']]);
        }

        $pages = [
            [
                'item' => ['type' => 'page', 'status' => 'published', 'in_menu' => 1, 'menu_order' => 10, 'published_at' => $stamp(86400 * 60), 'created_at' => $stamp(86400 * 60)],
                'fr' => ['À propos', 'about', 'Le studio, en trois phrases.', "# À propos\n\nNorthfield est un studio photographique indépendant installé à Lyon depuis 2016. Nous travaillons sur commande et sur des séries longues.\n\n## L’équipe\n\nDeux photographes, une archiviste, et ce site — qui tourne sur Fortress CMS, sans dépendance externe.\n\nCe site est une **démonstration** : les personnes, les images et les textes sont fictifs."],
                'en' => ['About', 'about', 'The studio, in three sentences.', "# About\n\nNorthfield is an independent photography studio based in Lyon since 2016. We work on commission and on long-form series.\n\n## The team\n\nTwo photographers, one archivist, and this site — which runs on Fortress CMS, with no external dependency.\n\nThis site is a **demonstration**: the people, images and texts are fictional."],
                'es' => ['Acerca de', 'about', 'El estudio, en tres frases.', "# Acerca de\n\nNorthfield es un estudio fotográfico independiente con sede en Lyon desde 2016. Trabajamos por encargo y en series largas.\n\n## El equipo\n\nDos fotógrafos, una archivista y este sitio, que funciona con Fortress CMS sin dependencias externas.\n\nEste sitio es una **demostración**: las personas, las imágenes y los textos son ficticios."],
                'de' => ['Über uns', 'about', 'Das Studio in drei Sätzen.', "# Über uns\n\nNorthfield ist ein unabhängiges Fotostudio mit Sitz in Lyon seit 2016. Wir arbeiten auf Auftrag und an langen Serien.\n\n## Das Team\n\nZwei Fotografen, eine Archivarin und diese Website – die mit Fortress CMS ohne externe Abhängigkeiten läuft.\n\nDiese Website ist eine **Demonstration**: Personen, Bilder und Texte sind fiktiv."],
            ],
            [
                'item' => ['type' => 'page', 'status' => 'published', 'in_menu' => 0, 'menu_order' => 20, 'published_at' => $stamp(86400 * 45), 'created_at' => $stamp(86400 * 45)],
                'fr' => ['Confidentialité', 'privacy', 'Ce que le site conserve, et ce qu’il ne conserve pas.', "# Confidentialité\n\nCette démonstration ne conserve presque rien : les décisions de consentement sont signées et l’adresse IP y est pseudonymisée.\n\n## Ce qui est stocké\n\n- contenus et métadonnées des médias ;\n- événements d’audit de sécurité ;\n- empreintes des clés API.\n\nAucun script d’analyse, aucun pixel publicitaire, aucune police externe n’est chargé."],
                'en' => ['Privacy', 'privacy', 'What the site keeps, and what it does not.', "# Privacy\n\nThis demonstration keeps almost nothing: consent decisions are signed and the IP address in them is pseudonymised.\n\n## What is stored\n\n- content and media metadata;\n- security audit events;\n- API key hashes.\n\nNo analytics script, advertising pixel or external font is loaded."],
                'es' => ['Privacidad', 'privacy', 'Lo que el sitio guarda y lo que no.', "# Privacidad\n\nEsta demostración guarda casi nada: las decisiones de consentimiento están firmadas y la dirección IP aparece seudonimizada.\n\n## Qué se almacena\n\n- contenidos y metadatos de medios;\n- eventos de auditoría de seguridad;\n- hashes de claves API.\n\nNo se carga ningún script de analítica, píxel publicitario ni fuente externa."],
                'de' => ['Datenschutz', 'privacy', 'Was die Website speichert und was nicht.', "# Datenschutz\n\nDiese Demonstration speichert fast nichts: Einwilligungen sind signiert und die IP-Adresse darin ist pseudonymisiert.\n\n## Was gespeichert wird\n\n- Inhalte und Medienmetadaten;\n- Sicherheits-Audit-Ereignisse;\n- Hashes der API-Schlüssel.\n\nEs werden keine Analyse-Skripte, Werbepixel oder externen Schriften geladen."],
            ],
        ];

        foreach ($pages as $page) {
            $item = $page['item'];
            unset($page['item']);
            $seedContent($item, $page);
        }

        foreach ([
            ['auth.login', 'user:1', 3600],
            ['content.saved', 'content:1', 7200],
            ['media.uploaded', 'media:1', 7300],
            ['theme.updated', 'photo', 86400 * 3],
            ['api_key.created', 'api_key:1', 86400 * 5],
            ['install.completed', 'instance', 86400 * 120],
        ] as [$action, $target, $offset]) {
            $db->insert('audit_log', [
                'at' => $stamp($offset),
                'actor_id' => $adminId,
                'actor_email' => 'demo@fortress.test',
                'action' => $action,
                'target' => $target,
                'ip' => '203.0.113.' . (10 + $offset % 40),
                'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_5) AppleWebKit/605.1.15',
                'meta' => null,
            ]);
        }

        $db->insert('api_keys', [
            'label' => 'Site vitrine (lecture)',
            'key_hash' => hash('sha256', 'fortress_demo_key_not_valid_' . bin2hex(random_bytes(8))),
            'prefix' => 'fortress_demo…',
            'scopes' => '["content:read","media:read"]',
            'created_by' => $adminId,
            'last_used_at' => $stamp(1800),
            'expires_at' => null,
            'revoked_at' => null,
            'created_at' => $stamp(86400 * 5),
        ]);

        $db->insert('api_keys', [
            'label' => 'Migration 2024 (révoquée)',
            'key_hash' => hash('sha256', 'fortress_demo_revoked_' . bin2hex(random_bytes(8))),
            'prefix' => 'fortress_demo…',
            'scopes' => '["content:write"]',
            'created_by' => $adminId,
            'last_used_at' => null,
            'expires_at' => null,
            'revoked_at' => $stamp(86400 * 2),
            'created_at' => $stamp(86400 * 40),
        ]);

        /* Both example plugins ship with the CMS; one is enabled here so the
           Plugins screen shows both states. Discovery is read-only in demo. */
        foreach (['contact-form' => 0, 'seo-pro' => 1] as $name => $enabled) {
            $db->insert('plugins', [
                'name' => $name,
                'version' => '1.1.0',
                'enabled' => $enabled,
                'checksum' => '',
                'settings' => '{}',
                'installed_at' => $stamp(86400 * 100),
                'updated_at' => $stamp(86400 * 100),
            ]);
        }

        /* Leave a single file behind: no -wal/-shm to carry along on rename. */
        $db->pdo()->exec('PRAGMA wal_checkpoint(TRUNCATE)');
        $db->pdo()->exec('PRAGMA journal_mode = DELETE');
    }
}
