<?php

declare(strict_types=1);

/**
 * Fortress CMS — static landing export.
 *
 * Renders the public landing page (app/views/site/landing.php) once per locale
 * and writes a self-contained, PHP-free folder that can be uploaded as-is to
 * any classic web server (Apache, Nginx, shared hosting, object storage).
 *
 *     dist/landing-web/
 *     ├── index.html               French (site root)
 *     ├── en/ es/ de/index.html    the three other locales
 *     ├── assets/                  CSS, JS, fonts, SVG
 *     ├── theme.css                stylesheet of the active theme
 *     ├── fortress-cms-x.y.z.zip   the archive the download CTAs point at
 *     ├── 404.html
 *     ├── .htaccess
 *     └── README-DEPLOIEMENT.md
 *
 * The CMS itself is never modified: the script only reads it. Because the page
 * is static, the CMS-only chrome is adapted on the way out — theme demos,
 * consent banner, admin links and blog/search links are removed, and the
 * header/footer links point at in-page anchors instead.
 *
 * Usage, from the Fortress/ folder:
 *
 *     php tools/export-landing.php
 *     php tools/export-landing.php --domain=https://app.zigmoon.com --base=/Fortress
 *     php tools/export-landing.php --out=dist/autre-dossier
 */

const EXPORT_LOCALES = [
    'fr' => '',      // deployed at the site root
    'en' => 'en',
    'es' => 'es',
    'de' => 'de',
];

/** Path each locale answers on in the running CMS. */
const EXPORT_CMS_PATHS = [
    'fr' => '/fr',
    'en' => '/',
    'es' => '/es',
    'de' => '/de',
];

const EXPORT_DEFAULTS = [
    'base' => '/Fortress',
    'domain' => 'https://app.zigmoon.com',
    'out' => 'dist/landing-web',
    'demo' => '',
];

const EXPORT_ASSETS = [
    'landing.css',
    'site.css',
    'demo.css',
    'admin.css',
    'fonts.css',
    'app.js',
    'cube.js',
    'showcase.js',
    'admin.js',
    'ai.js',
    'editor.js',
    'studio.js',
    'favicon.svg',
    'favicon.ico',
    'favicon-32.png',
    'apple-touch-icon.png',
    'icon-192.png',
    'icon-512.png',
    'site.webmanifest',
    'logo-3d.svg',
];

const EXPORT_FONTS = [
    'spacegrotesk-500.woff2',
    'spacegrotesk-700.woff2',
    'inter-400.woff2',
    'inter-600.woff2',
    'jetbrainsmono-400.woff2',
    'jetbrainsmono-600.woff2',
];

/**
 * Screens of the read-only panel demo, pre-rendered into demo-admin/.
 *
 * The real tour lives at /demo-admin and needs PHP. Rendering the same
 * templates once gives the landing page a button that opens something even
 * on a plain static host — the panel, with fictional data, actions inert.
 */
const EXPORT_ADMIN_PAGES = [
    'index' => '',
    'content' => '/content',
    'media' => '/media',
    'themes' => '/themes',
    'plugins' => '/plugins',
    'api-keys' => '/api-keys',
    'audit' => '/audit',
    'settings' => '/settings',
    'docs' => '/docs',
    'account' => '/account',
    'ai' => '/ai',
    'live' => '/live',
];

/* -------------------------------------------------------------------------
 * Entry point
 * ---------------------------------------------------------------------- */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$exportArgs = array_slice($argv, 1);

if (($exportArgs[0] ?? '') === '--render') {
    exit(export_render($exportArgs));
}

if (($exportArgs[0] ?? '') === '--demos') {
    exit(export_demo_pages($exportArgs));
}

if (($exportArgs[0] ?? '') === '--admin-demo') {
    exit(export_admin_demo($exportArgs));
}

if (($exportArgs[0] ?? '') === '--admin-page') {
    exit(export_admin_page($exportArgs));
}

if (($exportArgs[0] ?? '') === '--release') {
    exit(export_release());
}

exit(export_all(export_options($exportArgs)));

/* -------------------------------------------------------------------------
 * Parent process: orchestration
 * ---------------------------------------------------------------------- */

/** @param list<string> $args @return array{base: string, domain: string, out: string, demo: string} */
function export_options(array $args): array
{
    $options = EXPORT_DEFAULTS;

    foreach ($args as $arg) {
        if (!preg_match('/^--(base|domain|out|demo)=(.*)$/', $arg, $match)) {
            continue;
        }
        $options[$match[1]] = trim($match[2]);
    }

    $options['base'] = '/' . trim($options['base'], '/');
    if ($options['base'] === '/') {
        $options['base'] = '';
    }
    $options['domain'] = rtrim($options['domain'], '/');
    $options['out'] = trim($options['out'], '/\\');
    $options['demo'] = rtrim(trim($options['demo']), '/');

    return $options;
}

/** @param array{base: string, domain: string, out: string, demo: string} $options */
function export_all(array $options): int
{
    $root = dirname(__DIR__);
    $out = $root . '/' . $options['out'];
    $base = $options['base'];
    $domain = $options['domain'];
    $demo = $options['demo'];

    if ($domain === '' || !preg_match('#^https?://#i', $domain)) {
        return export_fail('--domain must be an absolute URL, e.g. --domain=https://app.zigmoon.com');
    }
    if ($demo !== '' && !preg_match('#^https?://#i', $demo)) {
        return export_fail('--demo must be an absolute URL, e.g. --demo=https://example.com/demo-admin');
    }

    if (!is_dir($out) && !mkdir($out, 0755, true) && !is_dir($out)) {
        return export_fail('Unable to create ' . $out);
    }

    export_line('Fortress CMS — static landing export');
    export_line('  target : ' . $out);
    export_line('  public : ' . $domain . $base . '/');

    try {
        $release = json_decode(export_child($root, ['--release', $base]), true);
    } catch (RuntimeException $e) {
        return export_fail($e->getMessage());
    }

    if (!is_array($release) || !isset($release['path']) || !is_file((string) $release['path'])) {
        return export_fail('The release archive could not be built.');
    }

    $zipName = (string) $release['name'];
    if (!copy((string) $release['path'], $out . '/' . $zipName)) {
        return export_fail('Unable to copy the release archive.');
    }
    /* An archive from a previous version left in the folder would still be
       reachable by its own URL, so it goes once the new one is in place. */
    foreach (glob($out . '/fortress-cms-*.zip') ?: [] as $stale) {
        if (basename($stale) !== $zipName) {
            @unlink($stale);
        }
    }
    export_line('  archive: ' . $zipName . ' (' . export_size((int) $release['size']) . ')');

    foreach (EXPORT_LOCALES as $locale => $folder) {
        $target = $folder === '' ? $out . '/index.html' : $out . '/' . $folder . '/index.html';
        $directory = dirname($target);
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            return export_fail('Unable to create ' . $directory);
        }

        try {
            export_child($root, ['--render', $locale, $target, $zipName, $base, $domain, $demo]);
        } catch (RuntimeException $e) {
            return export_fail($e->getMessage());
        }
        export_line('  page   : ' . substr($target, strlen($out) + 1) . ' (' . $locale . ')');
    }

    $assets = $out . '/assets';
    if (!is_dir($assets . '/fonts') && !mkdir($assets . '/fonts', 0755, true) && !is_dir($assets . '/fonts')) {
        return export_fail('Unable to create ' . $assets);
    }

    foreach (EXPORT_ASSETS as $file) {
        if (!copy($root . '/assets/' . $file, $assets . '/' . $file)) {
            return export_fail('Unable to copy assets/' . $file);
        }
    }

    foreach (EXPORT_FONTS as $font) {
        if (!copy($root . '/assets/fonts/' . $font, $assets . '/fonts/' . $font)) {
            return export_fail('Unable to copy assets/fonts/' . $font);
        }
    }

    $theme = (string) ($release['theme'] ?? 'studio');
    if (preg_match('/^[a-z0-9-]+$/', $theme) !== 1 || !is_file($root . '/app/themes/' . $theme . '/theme.css')) {
        return export_fail('Unknown theme: ' . $theme);
    }
    if (!copy($root . '/app/themes/' . $theme . '/theme.css', $out . '/theme.css')) {
        return export_fail('Unable to copy the theme stylesheet.');
    }
    export_line('  theme  : ' . $theme . '.css');

    /* Theme demos: the landing page frames real theme renders. Without a router
       they have to be pre-built, one file per theme, locale and scheme. */
    $demoDir = $out . '/demo';
    if (!is_dir($demoDir) && !mkdir($demoDir, 0755, true) && !is_dir($demoDir)) {
        return export_fail('Unable to create ' . $demoDir);
    }

    /* The folder is generated: remove what a previous run left behind, so a
       theme that was renamed or deleted does not keep serving demo pages. */
    foreach (array_merge(glob($demoDir . '/*.html') ?: [], glob($demoDir . '/*.css') ?: []) as $stale) {
        @unlink($stale);
    }

    foreach ((\is_array($release['themes'] ?? null) ? $release['themes'] : []) as $candidate) {
        $name = (string) ($candidate['name'] ?? '');
        if (preg_match('/^[a-z0-9-]+$/', $name) !== 1) {
            continue;
        }
        if (!copy($root . '/app/themes/' . $name . '/theme.css', $demoDir . '/' . $name . '.css')) {
            return export_fail('Unable to copy the stylesheet of theme ' . $name);
        }
    }

    try {
        $rendered = export_child($root, ['--demos', $demoDir, $base]);
    } catch (RuntimeException $e) {
        return export_fail($e->getMessage());
    }
    $demoCount = (int) trim($rendered);
    export_line('  demos  : ' . $demoCount . ' theme pages in demo/');

    /* Panel demo: the landing page promises a look at the admin, and on a
       static host /demo-admin does not exist. The same templates are rendered
       once, actions disabled, so the button opens a real panel. */
    $adminDir = $out . '/demo-admin';
    if (!is_dir($adminDir) && !mkdir($adminDir, 0755, true) && !is_dir($adminDir)) {
        return export_fail('Unable to create ' . $adminDir);
    }
    foreach (glob($adminDir . '/*.html') ?: [] as $stale) {
        @unlink($stale);
    }

    try {
        export_child($root, ['--admin-demo', $adminDir, $base]);
    } catch (RuntimeException $e) {
        return export_fail($e->getMessage());
    }
    $adminCount = count(glob($adminDir . '/*.html') ?: []);
    export_line('  panel  : ' . $adminCount . ' screens in demo-admin/');

    file_put_contents($out . '/404.html', export_404());
    file_put_contents($out . '/.htaccess', export_htaccess($base));
    file_put_contents($out . '/README-DEPLOIEMENT.md', export_readme($options, $zipName, (string) ($release['version'] ?? '')));

    export_line('');
    export_line('Done. Upload the contents of ' . $options['out'] . '/ to the folder that');
    export_line('answers on ' . $domain . $base . '/ — see README-DEPLOIEMENT.md.');

    return 0;
}

/**
 * Run one child PHP process and return its standard output.
 *
 * @param list<string> $args
 */
function export_child(string $root, array $args): string
{
    $command = array_merge([PHP_BINARY, __FILE__], $args);
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $process = proc_open($command, $descriptors, $pipes, $root);
    if (!is_resource($process)) {
        throw new RuntimeException('Unable to start a child PHP process.');
    }

    fclose($pipes[0]);
    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $status = proc_close($process);

    if ($status !== 0) {
        throw new RuntimeException('Child process failed (' . implode(' ', $args) . '): ' . trim($stderr));
    }

    $stderr = trim($stderr);
    if ($stderr !== '') {
        export_line('  note   : ' . str_replace(PHP_EOL, ' ', $stderr));
    }

    return $stdout;
}

/* -------------------------------------------------------------------------
 * Child process: one rendered page, or the release metadata
 * ---------------------------------------------------------------------- */

function export_release(): int
{
    $root = dirname(__DIR__);
    require $root . '/app/bootstrap.php';

    ob_start();
    \Fortress\Core\App::run();
    ob_end_clean();

    $release = \Fortress\Core\Release::ensure();

    $themes = [];
    foreach (\Fortress\Core\Theme::all() as $theme) {
        $themes[] = ['name' => (string) $theme['name'], 'scheme' => (string) $theme['scheme']];
    }

    echo json_encode([
        'name' => (string) $release['name'],
        'path' => (string) $release['path'],
        'size' => (int) $release['size'],
        'version' => FORTRESS_VERSION,
        'theme' => \Fortress\Core\Theme::current(),
        'themes' => $themes,
    ], JSON_UNESCAPED_SLASHES);

    return 0;
}

/**
 * Pre-render every theme demo: one file per theme, locale and scheme.
 *
 * The landing page frames these files from demo/{shape}.html, so the visitor
 * still scrolls a real render of the theme — not a screenshot — with no PHP.
 *
 * @param list<string> $args
 */
function export_demo_pages(array $args): int
{
    $directory = (string) ($args[1] ?? '');
    $base = (string) ($args[2] ?? '');

    if ($directory === '' || !is_dir($directory)) {
        fwrite(STDERR, 'export-demos: bad target' . PHP_EOL);
        return 2;
    }

    $root = dirname(__DIR__);

    putenv('FORTRESS_BASE_PATH=' . $base);
    $_SERVER = array_merge($_SERVER, [
        'REQUEST_METHOD' => 'GET',
        'REQUEST_URI' => $base . '/',
        'SCRIPT_NAME' => $base . '/index.php',
        'PHP_SELF' => $base . '/index.php',
        'DOCUMENT_ROOT' => dirname($root),
        'HTTP_HOST' => 'localhost',
        'SERVER_NAME' => 'localhost',
        'SERVER_PORT' => '443',
        'HTTPS' => 'on',
        'REMOTE_ADDR' => '127.0.0.1',
        'HTTP_USER_AGENT' => 'Fortress CMS static export',
        'HTTP_ACCEPT' => 'text/html',
    ]);

    require $root . '/app/bootstrap.php';

    // One bootstrap for every page: boot the CMS, then render each demo.
    ob_start();
    \Fortress\Core\App::run();
    ob_end_clean();

    $count = 0;
    foreach (\Fortress\Core\Theme::all() as $theme) {
        $name = (string) $theme['name'];
        if (preg_match('/^[a-z0-9-]+$/', $name) !== 1) {
            continue;
        }

        foreach (array_keys(EXPORT_LOCALES) as $locale) {
            foreach (['light', 'dark'] as $scheme) {
                $query = 'lang=' . $locale . '&scheme=' . $scheme;
                $_GET = ['lang' => $locale, 'scheme' => $scheme];
                $_SERVER['QUERY_STRING'] = $query;
                $_SERVER['REQUEST_URI'] = $base . '/demo/' . $name . '?' . $query;

                \Fortress\Core\Request::capture();
                \Fortress\Core\I18n::setLocale($locale);

                $controller = new \Fortress\Controllers\SiteController(\Fortress\Core\Request::current());
                $html = $controller->demo(['theme' => $name])->body();

                if ($html === '') {
                    fwrite(STDERR, 'export-demos: empty render ' . $name . '/' . $locale . '/' . $scheme . PHP_EOL);
                    return 3;
                }

                $target = $directory . '/' . $name . '-' . $locale . '-' . $scheme . '.html';
                if (file_put_contents($target, export_demo_transform($html, $name, $base)) === false) {
                    fwrite(STDERR, 'export-demos: cannot write ' . $target . PHP_EOL);
                    return 4;
                }
                $count++;
            }
        }
    }

    echo (string) $count;

    return 0;
}

/**
 * Rewrite the absolute asset URLs of a demo page for its new home in demo/.
 */
function export_demo_transform(string $html, string $theme, string $base): string
{
    $root = rtrim($base, '/');

    $html = preg_replace(
        '#(href|src)="' . preg_quote($root, '#') . '/assets/#',
        '$1="../assets/',
        $html
    ) ?? $html;

    return preg_replace(
        '#href="' . preg_quote($root, '#') . '/demo/' . preg_quote($theme, '#') . '/theme\.css([^"]*)"#',
        'href="' . $theme . '.css$1"',
        $html
    ) ?? $html;
}

/**
 * Pre-render the panel demo, one child process per screen.
 *
 * Every screen gets a fresh process: the panel keeps request state (session,
 * CSRF token, demo user) and reusing one process would leak it between pages.
 *
 * @param list<string> $args
 */
function export_admin_demo(array $args): int
{
    $directory = (string) ($args[1] ?? '');
    $base = (string) ($args[2] ?? '');

    if ($directory === '' || !is_dir($directory)) {
        fwrite(STDERR, 'export-admin: bad target' . PHP_EOL);
        return 2;
    }

    $root = dirname(__DIR__);

    foreach (array_keys(EXPORT_ADMIN_PAGES) as $slug) {
        try {
            export_child($root, ['--admin-page', $slug, $directory . '/' . $slug . '.html', $base]);
        } catch (RuntimeException $e) {
            /* One screen that refuses to render must not sink the export: the
               rest of the panel is still worth shipping. */
            fwrite(STDERR, 'export-admin: ' . $slug . ': ' . $e->getMessage() . PHP_EOL);
        }
    }

    /* The panel shows sample media; without PHP, /demo-media/{id}/{name} is a
       dead route, so the shipped files are copied next to the preview. */
    $mediaDir = dirname($directory) . '/demo-media';
    if (!is_dir($mediaDir) && !mkdir($mediaDir, 0755, true) && !is_dir($mediaDir)) {
        fwrite(STDERR, 'export-admin: cannot create ' . $mediaDir . PHP_EOL);
        return 3;
    }

    foreach (glob($root . '/assets/demo/*') ?: [] as $file) {
        if (is_file($file) && !copy($file, $mediaDir . '/' . basename($file))) {
            fwrite(STDERR, 'export-admin: cannot copy assets/demo/' . basename($file) . PHP_EOL);
        }
    }

    return 0;
}

/** @param list<string> $args */
function export_admin_page(array $args): int
{
    $slug = (string) ($args[1] ?? '');
    $target = (string) ($args[2] ?? '');
    $base = (string) ($args[3] ?? '');

    if (!isset(EXPORT_ADMIN_PAGES[$slug]) || $target === '') {
        fwrite(STDERR, 'export-admin-page: bad arguments' . PHP_EOL);
        return 2;
    }

    $root = dirname(__DIR__);

    putenv('FORTRESS_BASE_PATH=' . $base);
    $_SERVER = array_merge($_SERVER, [
        'REQUEST_METHOD' => 'GET',
        'REQUEST_URI' => $base . '/demo-admin' . EXPORT_ADMIN_PAGES[$slug],
        'SCRIPT_NAME' => $base . '/index.php',
        'PHP_SELF' => $base . '/index.php',
        'DOCUMENT_ROOT' => dirname($root),
        'HTTP_HOST' => 'localhost',
        'SERVER_NAME' => 'localhost',
        'SERVER_PORT' => '443',
        'HTTPS' => 'on',
        'REMOTE_ADDR' => '127.0.0.1',
        'HTTP_USER_AGENT' => 'Fortress CMS static export',
        'HTTP_ACCEPT' => 'text/html',
    ]);

    require $root . '/app/bootstrap.php';

    ob_start();
    \Fortress\Core\App::run();
    $html = (string) ob_get_clean();

    if ($html === '' || !str_contains($html, '<!doctype html>')) {
        fwrite(STDERR, 'export-admin-page: empty render ' . $slug . PHP_EOL);
        return 3;
    }

    $html = export_admin_transform($html, $base);

    if (file_put_contents($target, $html) === false) {
        fwrite(STDERR, 'export-admin-page: cannot write ' . $target . PHP_EOL);
        return 4;
    }

    return 0;
}

/**
 * Rewrite a panel page for its new home in demo-admin/.
 *
 * Assets move to ../assets/, sample media to ../demo-media/, and every panel
 * route becomes the file that holds it. Forms keep their markup but a small
 * script refuses every submit: a static page cannot save anything.
 */
function export_admin_transform(string $html, string $base): string
{
    $root = rtrim($base, '/');
    $quoted = preg_quote($root === '' ? '/' : $root, '#');

    $html = preg_replace('#(href|src|poster)="' . $quoted . '/assets/#', '$1="../assets/', $html) ?? $html;

    $html = preg_replace(
        '~(href|src|poster)="' . preg_quote($root === '' ? '/' : $root, '~') . '/demo-media/\d+/([^"?#]+)(?:[?#][^"]*)?"~',
        '$1="../demo-media/$2"',
        $html
    ) ?? $html;

    /* Panel routes: /demo-admin/content/6/edit has no editor here, so it lands
       on the screen that lists it, fragment preserved. */
    $html = preg_replace_callback(
        '#(href|action)="' . $quoted . '/demo-admin(?:/([a-z0-9-]+))?([^"]*)"#',
        static function (array $match): string {
            $slug = (string) ($match[2] ?? '');
            $rest = (string) ($match[3] ?? '');
            $file = $slug !== '' && isset(EXPORT_ADMIN_PAGES[$slug]) ? $slug : 'index';
            $hash = strpos($rest, '#');
            $fragment = $hash === false ? '' : substr($rest, $hash);

            return $match[1] . '="' . $file . '.html' . $fragment . '"';
        },
        $html
    ) ?? $html;

    /* What is left absolute belongs to the CMS (site root, llms.txt, blog). */
    $html = preg_replace(
        '#href="' . $quoted . '(?:/[^"]*)?"#',
        'href="../index.html"',
        $html
    ) ?? $html;

    /* Any other form target would post to a PHP route that does not exist. */
    $html = preg_replace('#action="[^"]*"#', 'action="#"', $html) ?? $html;

    return str_replace('</body>', export_admin_overlay() . PHP_EOL . '</body>', $html);
}

/**
 * The badge injected into every panel screen.
 *
 * No script: the panel already runs in demo mode and tells the visitor that
 * nothing can be saved, so the badge only has to say the page is static and
 * offer a way back to the site.
 */
function export_admin_overlay(): string
{
    return <<<'HTML'
<style>
    #static-demo-bar {
        position: fixed; left: 50%; bottom: 18px; transform: translateX(-50%);
        z-index: 9000; display: flex; align-items: center; gap: .85rem;
        max-width: calc(100vw - 24px); padding: .6rem 1rem; border-radius: 999px;
        background: #0b0d10; color: #fff;
        font: 500 12.5px/1.4 system-ui, -apple-system, "Segoe UI", sans-serif;
        box-shadow: 0 10px 30px rgba(0, 0, 0, .28);
    }
    #static-demo-bar a { color: #fff; text-decoration: underline; text-underline-offset: 2px; }
    @media (max-width: 560px) {
        #static-demo-bar { flex-direction: column; gap: .35rem; text-align: center; border-radius: 14px; }
    }
</style>
<div id="static-demo-bar" role="status">
    <span>Aperçu statique du panneau — données fictives, les actions sont désactivées.</span>
    <a href="../index.html">Retour au site</a>
</div>
<script>
    (function () {
        /* A static page cannot save anything: refuse before the browser sends
           the form somewhere that does not exist. The panel's own demo notice
           explains the rest. */
        document.addEventListener('submit', function (event) {
            event.preventDefault();
        }, true);
    })();
</script>
HTML;
}

/** @param list<string> $args */
function export_render(array $args): int
{
    $locale = (string) ($args[1] ?? '');
    $target = (string) ($args[2] ?? '');
    $zipName = (string) ($args[3] ?? 'fortress-cms.zip');
    $base = (string) ($args[4] ?? '');
    $domain = (string) ($args[5] ?? '');
    $demo = (string) ($args[6] ?? '');

    if (!array_key_exists($locale, EXPORT_LOCALES) || $target === '') {
        fwrite(STDERR, 'export-render: bad arguments' . PHP_EOL);
        return 2;
    }

    $root = dirname(__DIR__);
    $host = (string) (parse_url($domain, PHP_URL_HOST) ?: 'localhost');

    putenv('FORTRESS_BASE_PATH=' . $base);
    /* The export must not inherit the site's default locale: "/" answers in
       whatever the installed site defaults to, so each page asks for its own
       language explicitly. */
    $_GET = ['lang' => $locale];
    $_SERVER = array_merge($_SERVER, [
        'REQUEST_METHOD' => 'GET',
        'REQUEST_URI' => $base . EXPORT_CMS_PATHS[$locale] . '?lang=' . $locale,
        'QUERY_STRING' => 'lang=' . $locale,
        'SCRIPT_NAME' => $base . '/index.php',
        'PHP_SELF' => $base . '/index.php',
        'DOCUMENT_ROOT' => dirname($root),
        'HTTP_HOST' => $host,
        'SERVER_NAME' => $host,
        'SERVER_PORT' => '443',
        'HTTPS' => 'on',
        'REMOTE_ADDR' => '127.0.0.1',
        'HTTP_USER_AGENT' => 'Fortress CMS static export',
        'HTTP_ACCEPT' => 'text/html',
    ]);

    require $root . '/app/bootstrap.php';

    ob_start();
    \Fortress\Core\App::run();
    $html = (string) ob_get_clean();

    if ($html === '' || !str_contains($html, '<!doctype html>')) {
        fwrite(STDERR, 'export-render: empty render for ' . $locale . PHP_EOL);
        return 3;
    }

    $html = export_transform($html, $locale, $zipName, $base, $domain, $demo);

    if (file_put_contents($target, $html) === false) {
        fwrite(STDERR, 'export-render: cannot write ' . $target . PHP_EOL);
        return 4;
    }

    return 0;
}

/* -------------------------------------------------------------------------
 * Child process: HTML transformation
 * ---------------------------------------------------------------------- */

/**
 * Turn a CMS-rendered landing page into a page that works with no PHP at all.
 */
function export_transform(string $html, string $locale, string $zipName, string $base, string $domain, string $demo = ''): string
{
    $publicBase = rtrim($domain, '/') . $base;
    $prefix = EXPORT_LOCALES[$locale] === '' ? '' : '../';

    $localeUrl = static function (string $code) use ($publicBase): string {
        $folder = EXPORT_LOCALES[$code] ?? '';

        return $publicBase . '/' . ($folder === '' ? '' : $folder . '/');
    };
    $canonical = $localeUrl($locale);

    /* 1. Drop what only exists on a PHP server. -------------------------- */

    // Consent banner: a static page sets no cookie, so it needs no banner.
    $html = preg_replace('#<div class="consent"[^>]*>.*?(?=</body>)#s', '', $html) ?? $html;
    // consent.js posts to /consent, which has no equivalent here.
    $html = preg_replace('#\s*<script src="[^"]*consent\.js[^"]*" defer></script>#', '', $html) ?? $html;
    // llms.txt is generated by the CMS; do not advertise a missing file.
    $html = preg_replace('#\s*<link rel="alternate" type="text/markdown"[^>]*>#', '', $html) ?? $html;
    $html = str_replace(' consent-pending', '', $html);

    /* 2. Theme demos: the frames point at the pre-rendered files instead of
          the /demo/{theme} route — same frames, same showcase.js. ---------- */

    $html = str_replace('data-demo-shell', 'data-demo-shell data-demo-static="1"', $html);
    $html = preg_replace(
        '#data-demo-base="[^"]*"#',
        'data-demo-base="' . ($prefix === '' ? '.' : '..') . '"',
        $html
    ) ?? $html;
    $html = preg_replace('#data-demo-lang="[^"]*"#', 'data-demo-lang="' . $locale . '"', $html) ?? $html;

    /* 3. Links to screens the export does not contain. -------------------- */

    /* The panel demo lives at /demo-admin and needs PHP. Without --demo= the
       button points at the pre-rendered screens in demo-admin/, so the promise
       on the page still holds; with --demo= it points at a live instance. */
    $html = preg_replace_callback(
        '#([ \t]*)<a class="btn btn-secondary btn-lg" href="[^"]*/demo-admin[^"]*">.*?</a>[ \t]*\R?#s',
        static function (array $match) use ($demo, $prefix): string {
            $href = $demo !== '' ? $demo : $prefix . 'demo-admin/index.html';

            return $match[1] . '<a class="btn btn-secondary btn-lg" href="' . e($href) . '">'
                . e(t('land.cta_admin')) . '</a>' . PHP_EOL;
        },
        $html
    ) ?? $html;

    $html = preg_replace('#<a class="btn btn-secondary btn-lg" href="[^"]*/admin/login">.*?</a>\s*#s', '', $html) ?? $html;
    $html = preg_replace('#\s*<a href="[^"]*/admin/themes">.*?</a>#s', '', $html) ?? $html;
    $html = preg_replace('#\s*<a class="btn btn-sm" href="[^"]*/admin(?:/login)?">.*?</a>#s', '', $html) ?? $html;
    /* Search is a PHP endpoint: on a static host the magnifier would 404. */
    $html = preg_replace('#\s*<a class="nav-search"[^>]*>.*?</a>#s', '', $html) ?? $html;

    /* 4. Navigation and footer point at the page's own sections. ---------- */

    $html = preg_replace(
        '#<nav class="site-nav" id="site-nav"[^>]*>.*?</nav>#s',
        export_nav($prefix),
        $html
    ) ?? $html;

    $html = preg_replace(
        '#<div>\s*<h2 class="footer-title">' . preg_quote(e(t('footer.explore')), '#') . '</h2>.*?</div>\s*#s',
        export_footer_column(t('footer.explore'), [
            ['#compare', t('land.cmp_eyebrow')],
            ['#themes', t('land.th_eyebrow')],
            ['#install', t('land.inst_eyebrow')],
            ['#modules', t('land.mod_eyebrow')],
        ]),
        $html
    ) ?? $html;

    $html = preg_replace(
        '#<div>\s*<h2 class="footer-title">' . preg_quote(e(t('footer.trust')), '#') . '</h2>.*?</div>\s*#s',
        export_footer_column(t('footer.trust'), [
            ['#security', t('land.sec_eyebrow')],
            ['#souverainete', t('land.eu_eyebrow')],
            ['#generation', t('land.gen_eyebrow')],
        ]),
        $html
    ) ?? $html;

    // AI disclosure line, consent reopen button, server-side PHP version.
    $html = preg_replace('#<div class="container footer-disclosure">.*?</div>\s*#s', '', $html) ?? $html;
    $html = preg_replace('#\s*·\s*<button class="linklike"[^>]*>.*?</button>#s', '', $html) ?? $html;
    /* Only in the footer: the hero card also names a PHP version ("PHP 8.2+"),
       and that one describes the download, so it must survive the export. */
    $html = preg_replace_callback(
        '#(<footer\b.*?</footer>)#s',
        static fn (array $match): string => preg_replace('#\s*·\s*PHP\s+[\d.]+#', '', $match[1]) ?? $match[1],
        $html
    ) ?? $html;

    /* 5. Canonical, hreflang and Open Graph now describe the static tree. - */

    $alternates = '';
    foreach (array_keys(EXPORT_LOCALES) as $code) {
        $alternates .= PHP_EOL . '    <link rel="alternate" hreflang="' . $code . '" href="' . e($localeUrl($code)) . '">';
    }
    $alternates .= PHP_EOL . '    <link rel="alternate" hreflang="x-default" href="' . e($localeUrl('fr')) . '">';

    $html = preg_replace('#\s*<link rel="alternate" hreflang="[^"]*" href="[^"]*">#', '', $html) ?? $html;
    $html = preg_replace(
        '#<link rel="canonical" href="[^"]*">#',
        '<link rel="canonical" href="' . e($canonical) . '">' . $alternates,
        $html,
        1
    ) ?? $html;
    $html = preg_replace(
        '#<meta property="og:url" content="[^"]*">#',
        '<meta property="og:url" content="' . e($canonical) . '">',
        $html
    ) ?? $html;

    $html = preg_replace_callback(
        '#(<script type="application/ld\+json"[^>]*>)(.*?)(</script>)#s',
        static function (array $match) use ($publicBase, $canonical): string {
            $data = json_decode($match[2], true);
            if (!is_array($data)) {
                return $match[0];
            }
            // The search endpoint does not exist on a static host.
            unset($data['potentialAction']);
            if (isset($data['url'])) {
                $data['url'] = ($data['@type'] ?? '') === 'WebSite' ? $canonical : $publicBase . '/';
            }

            return $match[1] . json_encode(
                $data,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
            ) . $match[3];
        },
        $html
    ) ?? $html;

    /* 6. Every remaining link becomes relative to the current page. ------- */

    $unresolved = [];
    $html = preg_replace_callback(
        '#(href|src)="([^"]*)"#i',
        static function (array $match) use ($base, $zipName, $prefix, $locale, &$unresolved): string {
            $value = html_entity_decode($match[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $rewritten = export_url($value, $base, $zipName, $prefix, $locale, $unresolved);

            return $match[1] . '="' . htmlspecialchars($rewritten, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
        },
        $html
    ) ?? $html;

    if ($unresolved !== []) {
        fwrite(STDERR, 'unresolved CMS links: ' . implode(', ', array_unique($unresolved)) . PHP_EOL);
    }

    return $html;
}

/** @param list<string> $unresolved */
function export_url(string $value, string $base, string $zipName, string $prefix, string $locale, array &$unresolved): string
{
    if ($value === '' || $value[0] === '#') {
        return $value;
    }
    if (preg_match('#^(?:https?:)?//#i', $value) === 1 || preg_match('#^(?:mailto|tel|data):#i', $value) === 1) {
        return $value;
    }
    if ($value[0] !== '/') {
        return $value;
    }

    $path = $base !== '' && str_starts_with($value, $base) ? substr($value, strlen($base)) : $value;
    if ($path === '') {
        $path = '/';
    }

    $query = '';
    $mark = strpos($path, '?');
    if ($mark !== false) {
        $query = substr($path, $mark);
        $path = substr($path, 0, $mark);
    }

    if ($path === '/' && preg_match('/^\?lang=([a-z]{2})$/', $query, $match)) {
        $folder = EXPORT_LOCALES[$match[1]] ?? null;
        if ($folder !== null) {
            return $prefix . ($folder === '' ? '' : $folder . '/');
        }
    }

    /* Theme demos: /demo/{theme}?lang=fr&scheme=light became a file. */
    if (preg_match('#^/demo/([a-z0-9-]+)$#', $path, $match) === 1) {
        $params = [];
        parse_str(ltrim($query, '?'), $params);
        $scheme = in_array($params['scheme'] ?? '', ['light', 'dark'], true) ? $params['scheme'] : 'light';
        $lang = in_array($params['lang'] ?? '', array_keys(EXPORT_LOCALES), true) ? $params['lang'] : $locale;

        return $prefix . 'demo/' . $match[1] . '-' . $lang . '-' . $scheme . '.html';
    }

    /* Panel demo: /demo-admin and its screens were rendered into demo-admin/. */
    if (preg_match('#^/demo-admin(?:/([a-z0-9-]+))?(?:/.*)?$#', $path, $match) === 1) {
        $slug = (string) ($match[1] ?? '');
        $file = $slug !== '' && isset(EXPORT_ADMIN_PAGES[$slug]) ? $slug : 'index';

        return $prefix . 'demo-admin/' . $file . '.html';
    }

    $target = match ($path) {
        '/', '/fr' => './',
        '/en' => 'en/',
        '/es' => 'es/',
        '/de' => 'de/',
        '/download' => $zipName,
        '/theme.css' => 'theme.css' . $query,
        default => null,
    };

    /* The archive is copied next to the page: a CTA that pointed at
       /download/<file> must download it there, not 404. */
    if ($target === null && preg_match('#^/download/[A-Za-z0-9._-]+\.zip$#', $path) === 1) {
        $target = basename($path);
    }

    /* No PHP, so the catalogue and the documentation cannot be served from
       here: point at the landing sections that present them. */
    if ($target === null) {
        $target = match (true) {
            $path === '/themes' => '#themes',
            $path === '/extensions' => '#modules',
            str_starts_with($path, '/documentation') => '#install',
            default => null,
        };
        if ($target !== null) {
            return $target;
        }
    }

    if ($target === null && str_starts_with($path, '/assets/')) {
        $target = substr($path, 1) . $query;
    }

    if ($target === null) {
        // Nothing else should survive; /about, /blog, /search, /admin/… are gone.
        $unresolved[] = $path;
        $target = './';
    }

    return $target === './' ? ($prefix === '' ? './' : '../') : $prefix . $target;
}

function export_nav(string $prefix): string
{
    $home = $prefix === '' ? './' : '../';
    $items = [
        ['#themes', t('land.th_eyebrow')],
        ['#security', t('land.sec_eyebrow')],
        ['#install', t('land.inst_eyebrow')],
    ];

    $html = '<nav class="site-nav" id="site-nav" aria-label="' . e(t('nav.primary')) . '">';
    $html .= '<a href="' . e($home) . '" class="is-active">' . e(t('nav.home')) . '</a>';
    foreach ($items as [$anchor, $label]) {
        $html .= '<a href="' . e($anchor) . '">' . e($label) . '</a>';
    }

    return $html . '</nav>';
}

/** @param list<array{0: string, 1: string}> $links */
function export_footer_column(string $title, array $links): string
{
    $html = '<div>' . PHP_EOL . '            <h2 class="footer-title">' . e($title) . '</h2>' . PHP_EOL;
    $html .= '            <ul class="footer-links">' . PHP_EOL;
    foreach ($links as [$href, $label]) {
        $html .= '                <li><a href="' . e($href) . '">' . e($label) . '</a></li>' . PHP_EOL;
    }

    return $html . '            </ul>' . PHP_EOL . '        </div>' . PHP_EOL . '        ';
}

/* -------------------------------------------------------------------------
 * Static files written next to the pages
 * ---------------------------------------------------------------------- */

function export_404(): string
{
    return <<<'HTML'
<!doctype html>
<html lang="fr" data-scheme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Page introuvable — Fortress CMS</title>
<link rel="icon" href="assets/favicon.ico" sizes="16x16 32x32 48x48">
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="assets/apple-touch-icon.png" sizes="180x180">
<link rel="manifest" href="assets/site.webmanifest">
<link rel="stylesheet" href="assets/fonts.css">
<link rel="stylesheet" href="assets/site.css">
<link rel="stylesheet" href="theme.css">
</head>
<body class="landing-page tint-azure">
<main id="main" class="section">
    <div class="container">
        <p class="eyebrow">Erreur 404</p>
        <h1>Cette page n’existe pas.</h1>
        <p class="section-lead">Le lien est peut-être ancien, ou la page a été déplacée.</p>
        <p><a class="btn btn-accent btn-lg" href="./">Retour à l’accueil</a></p>
    </div>
</main>
</body>
</html>
HTML;
}

function export_htaccess(string $base): string
{
    $prefix = $base === '' ? '' : $base;

    return <<<HTACCESS
# Fortress CMS — landing page statique (aucun PHP requis).
DirectoryIndex index.html

<IfModule mod_autoindex.c>
    Options -Indexes
</IfModule>

AddDefaultCharset UTF-8
AddType image/svg+xml .svg
AddType image/x-icon .ico
AddType image/png .png
AddType application/manifest+json .webmanifest
AddType font/woff2 .woff2
AddType application/zip .zip

<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/css application/javascript image/svg+xml application/manifest+json
</IfModule>

<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType text/html "access plus 0 seconds"
    ExpiresByType text/css "access plus 7 days"
    ExpiresByType application/javascript "access plus 7 days"
    ExpiresByType font/woff2 "access plus 30 days"
    ExpiresByType image/svg+xml "access plus 30 days"
    ExpiresByType image/x-icon "access plus 30 days"
    ExpiresByType image/png "access plus 30 days"
    ExpiresByType application/manifest+json "access plus 0 seconds"
    ExpiresByType application/zip "access plus 1 day"
</IfModule>

<IfModule mod_headers.c>
    Header always set X-Content-Type-Options "nosniff"
    Header always set Referrer-Policy "strict-origin-when-cross-origin"
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set Permissions-Policy "geolocation=(), microphone=(), camera=()"
</IfModule>

# Le 404 reste dans le dossier publié : ajustez si vous déployez à la racine.
ErrorDocument 404 {$prefix}/404.html
HTACCESS;
}

/** @param array{base: string, domain: string, out: string, demo: string} $options */
function export_readme(array $options, string $zipName, string $version): string
{
    $public = $options['domain'] . $options['base'] . '/';
    $out = $options['out'];

    return <<<README
# Landing page Fortress CMS — dossier prêt à publier

Page d’accueil publique de Fortress CMS exportée en **HTML/CSS/JS pur** : aucun
PHP, aucune base de données, aucune dépendance externe. Le dossier s’ouvre
directement en double-clic et se dépose tel quel sur un hébergement classique.

- Version : {$version}
- URL publique prévue : {$public}
- Archive téléchargeable : {$zipName}

## Contenu

```
{$out}/
├── index.html                 page d’accueil en français
├── en/ es/ de/index.html      les trois autres langues
├── demo/                      démos de thèmes pré-rendues
│                              (6 thèmes × 4 langues × 2 schémas = 48 fichiers)
├── demo-admin/                démo du panneau (12 écrans, actions désactivées)
├── demo-media/                images et vidéos fictives montrées par le panneau
├── assets/                    CSS, JS, polices auto-hébergées, SVG
├── theme.css                  feuille de style du thème actif
├── {$zipName}     archive du CMS distribuée par les boutons « Télécharger »
├── 404.html                   page d’erreur
├── .htaccess                  cache, compression, en-têtes de sécurité (Apache)
└── README-DEPLOIEMENT.md      ce fichier
```

## Mise en ligne

1. Se connecter en FTP/SFTP à l’hébergement.
2. Créer le dossier `{$options['base']}` à la racine du site
   (pour obtenir `{$public}`).
3. Y déposer **le contenu** du dossier `{$out}` (pas le dossier lui-même) :
   `index.html`, `en/`, `es/`, `de/`, `demo/`, `demo-admin/`, `demo-media/`,
   `assets/`, `theme.css`, l’archive `.zip`, `404.html` et `.htaccess`.
4. Vérifier `{$public}` : la page doit s’afficher avec sa police, le cube 3D
   dans le hero et les vignettes de thèmes.
5. Tester le bouton « Télécharger » : il doit servir `{$zipName}`.
6. Tester le bouton « Ouvrir la démo de l’admin » : il ouvre `demo-admin/index.html`.

Aucun réglage PHP n’est nécessaire. Sur Nginx, transposer les quelques règles
du `.htaccess` (types MIME `woff2`/`svg`/`zip`, `expires`, `nosniff`) ; le
fichier `404.html` peut être déclaré dans `error_page 404`.

## Ce qui a été adapté pour le statique

Le CMS n’est pas modifié : l’export transforme le rendu au passage.

- **Navigation et pied de page** : les liens du CMS (Accueil, Blog, Rechercher,
  plan du site, `security.txt`, administration) sont remplacés par des ancres
  vers les sections de la page (Comparatif, Thèmes, Sécurité, Langues…).
- **Démos de thèmes en direct** : conservées. La route `/demo/{theme}` du CMS
  est pré-rendue en 48 fichiers (`demo/{thème}-{langue}-{schéma}.html`) — mêmes
  cadres, même `showcase.js`, mêmes bascules clair/sombre, aucun PHP.
- **Bannière de consentement** : supprimée. Une page statique ne pose aucun
  cookie, donc aucune bannière n’est requise.
- **Boutons « Administration » / « Connexion »** : retirés de l’en-tête et du
  pied de page, mais le bouton « Ouvrir la démo de l’admin » du hero est
  conservé. Il ouvre `demo-admin/index.html`, un rendu pré-généré des écrans
  du panneau (mêmes gabarits que `/demo-admin`) : données fictives, formulaires
  bloqués, bandeau « aperçu statique ». Avec l’option
  `--demo=https://exemple.com/demo-admin`, le bouton pointe plutôt vers une
  vraie instance PHP, où la démo est interactive.
- **`/download`** : remplacé par le fichier `{$zipName}` présent à côté de la page.
- **URLs** : tous les liens sont relatifs, ce qui permet de déployer le dossier
  à la racine comme dans un sous-dossier.
- **SEO** : `canonical`, `hreflang` et Open Graph pointent vers `{$public}`.

## À personnaliser avant la mise en ligne

1. **E-mail de contact** : `hello@fortress.example` est un domaine de
   démonstration réservé. Remplacer dans les quatre `index.html` (chercher
   `hello@fortress.example`) ou changer `contact_email` dans l’administration du
   CMS puis réexporter.
2. **Domaine** : si l’URL change, relancer l’export avec le bon domaine (voir
   ci-dessous) plutôt que d’éditer les fichiers à la main.
3. **`ErrorDocument 404`** du `.htaccess` : ajuster si le dossier n’est pas
   publié sous `{$options['base']}`.

## Régénérer l’export

Depuis le dossier `Fortress/` (PHP 8.2+ en ligne de commande suffit) :

```bash
php tools/export-landing.php --domain={$options['domain']} --base={$options['base']}
```

Options disponibles : `--domain=`, `--base=`, `--out=`, `--demo=`. Le script
réexporte les quatre langues, recopie les assets, régénère l’archive et réécrit
ce fichier.

## Et si je veux le site complet ?

Cette page est une vitrine. Pour l’administration, le blog, la recherche, les
démos de thèmes et `llms.txt`, il faut PHP 8.2+ et une base SQLite, MySQL ou
PostgreSQL :
déposez le contenu de `{$zipName}` sur l’hébergement, rendez `storage/`
accessible en écriture, puis ouvrez le site — l’installeur se lance seul.
README;
}

/* -------------------------------------------------------------------------
 * Small console helpers
 * ---------------------------------------------------------------------- */

function export_line(string $line): void
{
    fwrite(STDOUT, $line . PHP_EOL);
}

function export_size(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }

    return number_format($bytes / 1024, 0) . ' KB';
}

function export_fail(string $message): int
{
    fwrite(STDERR, 'Export failed: ' . $message . PHP_EOL);

    return 1;
}
