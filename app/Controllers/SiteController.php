<?php

declare(strict_types=1);

namespace Fortress\Controllers;

use Fortress\Core\App;
use Fortress\Core\Consent;
use Fortress\Core\Content;
use Fortress\Core\Csrf;
use Fortress\Core\Database;
use Fortress\Core\Demo;
use Fortress\Core\Hooks;
use Fortress\Core\HttpException;
use Fortress\Core\I18n;
use Fortress\Core\Markdown;
use Fortress\Core\Media;
use Fortress\Core\RateLimiter;
use Fortress\Core\Release;
use Fortress\Core\Request;
use Fortress\Core\Response;
use Fortress\Core\Settings;
use Fortress\Core\Str;
use Fortress\Core\Theme;
use Fortress\Core\View;

final class SiteController
{
    public function __construct(private Request $request)
    {
    }

    public function home(array $params = []): Response
    {
        if (Settings::get('home_mode') === 'page') {
            $home = Content::homePage(I18n::locale());
            if ($home !== null) {
                return $this->renderContent($home, true);
            }
            if (!Settings::bool('landing_enabled', true)) {
                throw new HttpException(404);
            }
        }
        if (!Settings::bool('landing_enabled', true)) {
            $home = Content::homePage(I18n::locale());
            if ($home !== null) {
                return $this->renderContent($home, true);
            }
            throw new HttpException(404);
        }
        return $this->landing(I18n::locale());
    }

    public function landingLocale(array $params): Response
    {
        $locale = (string) ($params['locale'] ?? '');
        if ($locale === '') {
            $locale = basename($this->request->path);
        }
        if (!I18n::valid($locale) || !in_array($locale, Settings::enabledLocales(), true) || !Settings::bool('landing_enabled', true)) {
            throw new HttpException(404);
        }
        I18n::init($locale, Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE));
        return $this->landing($locale);
    }

    private function landing(string $locale): Response
    {
        $default = Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        $enabled = Settings::enabledLocales();

        $switcher = [];
        $alternates = [];
        foreach ($enabled as $candidate) {
            $switcher[$candidate] = $candidate === $default
                ? url('/') . '?lang=' . $candidate
                : url('/' . $candidate);
            $alternates[$candidate] = $candidate === $default
                ? absolute_url('/')
                : absolute_url('/' . $candidate);
        }

        $seo = [
            'title' => t('land.title'),
            'description' => t('land.meta'),
            'canonical' => $locale === $default ? absolute_url('/') : absolute_url('/' . $locale),
            'type' => 'website',
            'alternates' => $alternates,
            'x_default' => absolute_url('/'),
            'robots' => Settings::bool('seo_index', true) ? 'index,follow' : 'noindex,nofollow',
        ];

        $jsonLd = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => Settings::get('site_name'),
                'url' => absolute_url('/'),
                'description' => t('land.meta'),
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'SoftwareApplication',
                'name' => Settings::get('site_name'),
                'applicationCategory' => 'WebApplication',
                'operatingSystem' => 'PHP 8.2+',
                'description' => t('land.meta'),
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => Settings::get('site_name'),
                'url' => absolute_url('/'),
                'inLanguage' => $locale,
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => absolute_url('/search?q={search_term_string}'),
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ];

        return Response::html(View::site('site/landing', [
            'locale' => $locale,
            'languageLinks' => $switcher,
            'seo' => $seo,
            'jsonLd' => $jsonLd,
            'bodyClass' => 'landing-page',
        ]));
    }

    public function page(array $params): Response
    {
        $slug = (string) ($params['slug'] ?? '');
        $content = Content::findBySlug($slug, I18n::locale());
        if ($content === null || $content['type'] !== 'page') {
            throw new HttpException(404);
        }
        return $this->renderContent($content);
    }

    public function blog(array $params = []): Response
    {
        $page = max(1, $this->request->integer('page', 1));
        $perPage = max(1, min(50, Settings::int('posts_per_page', 9)));
        $result = Content::paginate([
            'type' => 'post',
            'status' => 'published',
            'locale' => I18n::locale(),
            'page' => $page,
            'per_page' => $perPage,
        ]);

        $default = Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        $alternates = [];
        foreach (Settings::enabledLocales() as $candidate) {
            $alternates[$candidate] = $candidate === $default ? absolute_url('/blog') : absolute_url('/blog') . '?lang=' . $candidate;
        }

        return Response::html(View::site('site/blog', [
            'title' => t('blog.title'),
            'result' => $result,
            'languageLinks' => array_map(
                static fn (string $candidate): string => url('/blog') . '?lang=' . $candidate,
                array_combine(Settings::enabledLocales(), Settings::enabledLocales())
            ),
            'seo' => [
                'title' => t('blog.title'),
                'description' => t('blog.meta_description'),
                'canonical' => absolute_url('/blog'),
                'alternates' => $alternates,
                'x_default' => absolute_url('/blog'),
            ],
            'bodyClass' => 'blog-page',
        ]));
    }

    public function post(array $params): Response
    {
        $slug = (string) ($params['slug'] ?? '');
        $content = Content::findBySlug($slug, I18n::locale());
        if ($content === null || $content['type'] !== 'post') {
            throw new HttpException(404);
        }
        return $this->renderContent($content);
    }

    public function search(array $params = []): Response
    {
        $q = trim((string) $this->request->query('q', ''));
        $q = mb_substr($q, 0, 100);
        $page = max(1, $this->request->integer('page', 1));
        $result = ['items' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'per_page' => 10];

        if (mb_strlen($q) >= 2) {
            $result = Content::paginate([
                'status' => 'published',
                'locale' => I18n::locale(),
                'q' => $q,
                'page' => $page,
                'per_page' => 10,
            ]);
        }

        return Response::html(View::site('site/search', [
            'title' => t('search.title'),
            'query' => $q,
            'result' => $result,
            'languageLinks' => array_map(
                static fn (string $candidate): string => url('/search') . '?lang=' . $candidate,
                array_combine(Settings::enabledLocales(), Settings::enabledLocales())
            ),
            'seo' => [
                'title' => t('search.title'),
                'description' => t('search.meta_description'),
                'robots' => 'noindex,follow',
                'canonical' => absolute_url('/search'),
            ],
            'bodyClass' => 'search-page',
        ]));
    }

    public function sitemap(array $params = []): Response
    {
        $default = Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        $urls = [];

        foreach (Settings::enabledLocales() as $locale) {
            $urls[] = [
                'loc' => $locale === $default ? absolute_url('/') : absolute_url('/' . $locale),
                'lastmod' => now_iso(),
                'alternates' => array_map(
                    static fn (string $l): string => $l === $default ? absolute_url('/') : absolute_url('/' . $l),
                    array_combine(Settings::enabledLocales(), Settings::enabledLocales())
                ),
            ];
        }

        $grouped = [];
        foreach (Content::sitemapEntries() as $entry) {
            $grouped[(int) $entry['id']][] = $entry;
        }
        foreach ($grouped as $entries) {
            $translations = [];
            foreach ($entries as $entry) {
                $path = $entry['type'] === 'post' ? '/blog/' . $entry['slug'] : '/' . $entry['slug'];
                $translations[(string) $entry['locale']] = absolute_url($path) . ((string) $entry['locale'] === $default ? '' : '?lang=' . $entry['locale']);
            }
            foreach ($entries as $entry) {
                $path = $entry['type'] === 'post' ? '/blog/' . $entry['slug'] : '/' . $entry['slug'];
                $urls[] = [
                    'loc' => absolute_url($path) . ((string) $entry['locale'] === $default ? '' : '?lang=' . $entry['locale']),
                    'lastmod' => (string) ($entry['updated_at'] ?? $entry['published_at'] ?? now_iso()),
                    'alternates' => $translations,
                ];
            }
        }

        $urls = Hooks::applyFilters('sitemap.urls', $urls);
        if (!is_array($urls)) {
            $urls = [];
        }

        /* The public catalogue and documentation are pages of the site, not
           admin screens: they belong in the sitemap like any other page. */
        foreach (['/download', '/themes', '/extensions', '/documentation'] as $path) {
            $urls[] = ['loc' => absolute_url($path), 'lastmod' => now_iso()];
        }
        foreach (self::DOCUMENTS as $file => $labelKey) {
            if (!is_file(FORTRESS_ROOT . '/docs/' . $file)) {
                continue;
            }
            $slug = strtolower((string) preg_replace('/\.md$/', '', $file));
            $urls[] = ['loc' => absolute_url('/documentation/' . $slug), 'lastmod' => now_iso()];
        }

        if (Settings::get('ai_disclosure', 'badge') !== 'off') {
            $urls[] = ['loc' => absolute_url('/ai'), 'lastmod' => now_iso()];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach ($urls as $url) {
            if (!is_array($url) || !isset($url['loc'])) {
                continue;
            }
            $xml .= "  <url>\n    <loc>" . self::xml((string) $url['loc']) . "</loc>\n";
            if (!empty($url['lastmod'])) {
                $xml .= '    <lastmod>' . self::xml((string) $url['lastmod']) . "</lastmod>\n";
            }
            foreach (($url['alternates'] ?? []) as $locale => $href) {
                $xml .= '    <xhtml:link rel="alternate" hreflang="' . self::xml((string) $locale) . '" href="' . self::xml((string) $href) . "\"/>\n";
            }
            if (!empty($url['alternates'])) {
                $first = reset($url['alternates']);
                $xml .= '    <xhtml:link rel="alternate" hreflang="x-default" href="' . self::xml((string) $first) . "\"/>\n";
            }
            $xml .= "  </url>\n";
        }
        $xml .= '</urlset>';

        return Response::xml($xml)->withHeader('Cache-Control', 'public, max-age=3600');
    }

    public function robots(array $params = []): Response
    {
        $rules = [];
        if (!Settings::bool('seo_index', true)) {
            $rules[] = 'User-agent: *';
            $rules[] = 'Disallow: /';
        } else {
            $rules[] = 'User-agent: *';
            $rules[] = 'Allow: /';
            $rules[] = 'Disallow: /admin/';
            $rules[] = 'Disallow: /api/';
            $rules[] = 'Disallow: /install.php';
            $rules[] = 'Disallow: /search';
            $rules[] = '';
            $rules[] = 'Sitemap: ' . absolute_url('/sitemap.xml');
            if (\Fortress\Core\Llms::enabled()) {
                $rules[] = 'LLMs-Txt: ' . absolute_url('/llms.txt');
                $rules[] = '';
                $rules[] = '# Machine-readable content for language models';
                $rules[] = '# ' . absolute_url('/llms-full.txt');
            }
        }
        $rules = Hooks::applyFilters('robots.rules', $rules);
        return Response::text(implode("\n", $rules) . "\n")->withHeader('Cache-Control', 'public, max-age=3600');
    }

    public function securityTxt(array $params = []): Response
    {
        $contact = Settings::get('security_contact');
        if ($contact === '') {
            $contact = Settings::get('contact_email');
        }
        if ($contact === '') {
            $contact = absolute_url('/') . '#contact';
        }
        $lines = [
            'Contact: ' . $contact,
            'Expires: ' . gmdate('Y-m-d\TH:i:s\Z', time() + 31536000),
            'Preferred-Languages: ' . implode(', ', Settings::enabledLocales()),
            'Canonical: ' . absolute_url('/.well-known/security.txt'),
        ];
        return Response::text(implode("\n", $lines) . "\n")
            ->withHeader('Cache-Control', 'public, max-age=86400');
    }

    public function health(array $params = []): Response
    {
        $healthy = true;
        try {
            App::$db?->value('SELECT 1');
        } catch (\Throwable) {
            $healthy = false;
        }
        $payload = [
            'ok' => $healthy,
            'installed' => fortress_is_installed(),
            'version' => FORTRESS_VERSION,
            'php' => PHP_VERSION,
            'database' => $healthy ? 'up' : 'down',
            'locale' => I18n::locale(),
        ];
        return Response::json($payload, $healthy ? 200 : 503);
    }

    public function themeCss(array $params = []): Response
    {
        return Theme::serve('theme.css');
    }

    /**
     * A live demo of one theme, with fake content and the real stylesheet.
     *
     * The point is honesty: nothing here is a mockup of the theme, it is the
     * theme. What the visitor scrolls is what a site on that theme looks like,
     * at whatever width the frame gives it.
     */
    public function demo(array $params): Response
    {
        $theme = (string) ($params['theme'] ?? '');
        if (!Theme::exists($theme)) {
            throw new HttpException(404);
        }

        $meta = [];
        foreach (Theme::all() as $candidate) {
            if ($candidate['name'] === $theme) {
                $meta = $candidate;
                break;
            }
        }

        $posts = [];
        foreach ([1, 2, 3, 4] as $index) {
            $posts[] = [
                'title' => t('demo.post' . $index . '_t'),
                'lead' => t('demo.post' . $index . '_b'),
                'meta' => t('demo.post_meta'),
            ];
        }

        /* The theme ships one scheme; the visitor can ask for the other one from
           the demo chrome. Anything else falls back to the theme default. */
        $requested = strtolower((string) (Request::current()->query('scheme') ?? ''));
        $default = Theme::scheme($theme);
        $scheme = in_array($requested, ['light', 'dark'], true) ? $requested : $default;

        $html = View::render('site/demo', [
            'theme' => $theme,
            'themeTitle' => (string) ($meta['title'] ?? $theme),
            'themeTagline' => (string) ($meta['description'] ?? ''),
            'scheme' => $scheme,
            'schemeDefault' => $default,
            'tint' => Theme::tint(),
            'locale' => I18n::locale(),
            'posts' => $posts,
            'articleTitle' => t('demo.article_h'),
            'articleLead' => t('demo.article_lead'),
            'articleBody' => [t('demo.article_p1')],
        ]);

        return Response::html($html)->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function demoThemeCss(array $params): Response
    {
        return Theme::serveFor((string) ($params['theme'] ?? ''), 'theme.css');
    }

    public function llmsIndex(array $params = []): Response
    {
        if (!\Fortress\Core\Llms::enabled()) {
            throw new HttpException(404);
        }
        return Response::text(\Fortress\Core\Llms::index(I18n::locale()))
            ->withHeader('Cache-Control', 'public, max-age=600')
            ->withHeader('Link', '<' . absolute_url('/llms.txt') . '>; rel="llms"');
    }

    public function llmsFull(array $params = []): Response
    {
        if (!\Fortress\Core\Llms::enabled() || !Settings::bool('llms_full', true)) {
            throw new HttpException(404);
        }
        return Response::text(\Fortress\Core\Llms::full(I18n::locale()))
            ->withHeader('Cache-Control', 'public, max-age=600');
    }

    public function llmsFile(array $params): Response
    {
        if (!\Fortress\Core\Llms::enabled()) {
            throw new HttpException(404);
        }

        $file = (string) ($params['file'] ?? '');
        if (preg_match('/^([a-z]{2})\.txt$/', $file, $m) === 1) {
            if (!I18n::valid($m[1]) || !in_array($m[1], Settings::enabledLocales(), true)) {
                throw new HttpException(404);
            }
            return Response::text(\Fortress\Core\Llms::index($m[1]))
                ->withHeader('Cache-Control', 'public, max-age=600');
        }

        if (preg_match('/^([a-z0-9-]{1,120})\.(?:md|txt)$/', $file, $m) !== 1) {
            throw new HttpException(404);
        }

        $content = Content::findByLocalizedSlug($m[1]);
        if ($content === null) {
            throw new HttpException(404);
        }

        $locale = I18n::locale();
        foreach (($content['translations'] ?? []) as $candidate => $translation) {
            if (is_array($translation) && (string) ($translation['slug'] ?? '') === $m[1]) {
                $locale = (string) $candidate;
                $content['translation'] = $translation;
                break;
            }
        }

        return Response::text(\Fortress\Core\Llms::forContent($content, $locale))
            ->withHeader('Cache-Control', 'public, max-age=600');
    }

    public function liveIndex(array $params = []): Response
    {
        if (!\Fortress\Core\Live::enabled()) {
            throw new HttpException(404);
        }
        $result = \Fortress\Core\Live::published(1, 12);
        return Response::html(View::site('site/live-index', [
            'result' => $result,
            'seo' => [
                'title' => t('live.public_title'),
                'description' => t('live.public_lead'),
                'canonical' => absolute_url('/live'),
            ],
            'bodyClass' => 'live-page',
        ]));
    }

    public function themeJs(array $params = []): Response
    {
        return Theme::serve('theme.js');
    }

    public function media(array $params): Response
    {
        return Media::serve((int) ($params['id'] ?? 0), (string) ($params['name'] ?? ''));
    }

    /**
     * Files of the panel demo. The demo library describes its own sample set,
     * which is shipped with the CMS, so the response never comes from the
     * visitor's real uploads — and the demo can be turned off in one setting.
     */
    public function demoMedia(array $params): Response
    {
        if (!Demo::publiclyEnabled()) {
            throw new HttpException(404);
        }

        return Demo::serveSample((string) ($params['name'] ?? ''));
    }

    public function favicon(array $params = []): Response
    {
        /* Browsers and OS shells ask for /favicon.ico by default. The real file
           lives in assets/ with the rest of the icon set. */
        return Response::redirect(url('/assets/favicon.ico'), 302);
    }

    /**
     * The download page. `/download` shows what is available and how to install
     * it; `/download/{file}` serves the archive itself. Splitting the two is what
     * lets the page carry version history, requirements and checksums without
     * turning every download into a page view.
     */
    public function downloadPage(array $params = []): Response
    {
        $meta = Release::info();
        try {
            $meta = Release::ensure();
        } catch (\Throwable) {
            // Keep the metadata-only version: the page still renders.
        }

        $fileUrl = url('/download/' . rawurlencode((string) $meta['name']));
        $locale = I18n::locale();
        $default = Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);

        $switcher = [];
        foreach (Settings::enabledLocales() as $candidate) {
            $switcher[$candidate] = url('/download') . '?lang=' . $candidate;
        }

        return Response::html(View::site('site/download', [
            'archive' => $meta,
            'fileUrl' => $fileUrl,
            'versions' => Release::versions(),
            'requirements' => [
                t('download.req_php'),
                t('download.req_db'),
                t('download.req_server'),
                t('download.req_https'),
            ],
            'languageLinks' => $switcher,
            'bodyClass' => 'download-page',
            'seo' => [
                'title' => t('download.title'),
                'description' => t('download.meta'),
                'canonical' => absolute_url('/download') . ($locale === $default ? '' : '?lang=' . $locale),
                'alternates' => $switcher,
                'x_default' => absolute_url('/download'),
                'robots' => Settings::bool('seo_index', true) ? 'index,follow' : 'noindex,nofollow',
            ],
        ]));
    }

    /** The theme catalogue: what ships, what it looks like, how to try it. */
    public function themesPage(array $params = []): Response
    {
        $themes = [];
        foreach (Theme::all() as $theme) {
            $themes[] = $theme + [
                'demo' => url('/demo/' . $theme['name']),
                'demoLight' => url('/demo/' . $theme['name']) . '?scheme=light',
                'demoDark' => url('/demo/' . $theme['name']) . '?scheme=dark',
            ];
        }

        return Response::html(View::site('site/themes', [
            'themes' => $themes,
            'current' => Theme::current(),
            'tints' => Theme::tints(),
            'bodyClass' => 'themes-page',
            'seo' => [
                'title' => t('themes.title'),
                'description' => t('themes.meta'),
                'canonical' => absolute_url('/themes'),
            ],
        ]));
    }

    /** The plugin catalogue: the two examples shipped, plus how plugins work. */
    public function pluginsPage(array $params = []): Response
    {
        $plugins = [];
        $manager = App::$plugins;
        foreach ($manager?->all() ?? [] as $plugin) {
            $plugins[] = [
                'name' => (string) $plugin['name'],
                'title' => (string) $plugin['title'],
                'description' => (string) $plugin['description'],
                'version' => (string) $plugin['version'],
                'author' => (string) $plugin['author'],
                'enabled' => (bool) $plugin['enabled'],
                'capabilities' => is_array($plugin['capabilities']) ? $plugin['capabilities'] : [],
            ];
        }

        return Response::html(View::site('site/plugins', [
            'plugins' => $plugins,
            'hooks' => \Fortress\Core\Hooks::registered(),
            'bodyClass' => 'plugins-page',
            'seo' => [
                'title' => t('plugins.title'),
                'description' => t('plugins.meta'),
                'canonical' => absolute_url('/extensions'),
            ],
        ]));
    }

    /** The documentation index, rendered from the Markdown shipped in docs/. */
    public function docsPage(array $params = []): Response
    {
        $documents = [];
        foreach (self::DOCUMENTS as $file => $labelKey) {
            $path = FORTRESS_ROOT . '/docs/' . $file;
            if (!is_file($path)) {
                continue;
            }
            $markdown = (string) file_get_contents($path);
            $documents[] = [
                'file' => $file,
                'slug' => strtolower(preg_replace('/\.md$/', '', $file) ?? $file),
                'title' => t($labelKey),
                'summary' => t($labelKey . '_lead'),
                'html' => Markdown::render($markdown),
                'words' => Str::words($markdown),
            ];
        }

        return Response::html(View::site('site/docs', [
            'documents' => $documents,
            'bodyClass' => 'docs-page',
            'seo' => [
                'title' => t('docs.title'),
                'description' => t('docs.meta'),
                'canonical' => absolute_url('/documentation'),
            ],
        ]));
    }

    /** One documentation chapter, addressed as /documentation/{slug}. */
    public function docsChapter(array $params): Response
    {
        $slug = strtolower((string) ($params['slug'] ?? ''));
        foreach (self::DOCUMENTS as $file => $labelKey) {
            if (strtolower((string) preg_replace('/\.md$/', '', $file)) !== $slug) {
                continue;
            }
            $path = FORTRESS_ROOT . '/docs/' . $file;
            if (!is_file($path)) {
                throw new HttpException(404);
            }
            $markdown = (string) file_get_contents($path);

            return Response::html(View::site('site/doc', [
                'title' => t($labelKey),
                'lead' => t($labelKey . '_lead'),
                'html' => Markdown::render($markdown),
                'words' => Str::words($markdown),
                'slug' => $slug,
                'bodyClass' => 'docs-page',
                'seo' => [
                    'title' => t($labelKey),
                    'description' => t($labelKey . '_lead'),
                    'canonical' => absolute_url('/documentation/' . $slug),
                ],
            ]));
        }

        throw new HttpException(404);
    }

    /** Documentation chapters, in reading order. */
    private const DOCUMENTS = [
        'DEPLOYMENT.md' => 'docs.deployment',
        'THEMES.md' => 'docs.themes',
        'MEDIA.md' => 'docs.media',
        'SECURITY.md' => 'docs.security',
        'PLUGIN-API.md' => 'docs.plugin_api',
        'REST-API.md' => 'docs.rest_api',
        'AI.md' => 'docs.ai',
        'LIVE.md' => 'docs.live',
    ];

    /**
     * Serve the release archive. Built on demand and cached on disk; the archive
     * never contains runtime state (database, uploads, sessions, logs).
     */
    public function download(array $params = []): Response
    {
        $requested = (string) ($params['file'] ?? '');
        if ($requested !== '' && $requested !== Release::fileName()) {
            throw new HttpException(404);
        }

        $limit = RateLimiter::hitFile('download:' . $this->request->ip, 20, 3600);
        if (!$limit['allowed']) {
            throw new HttpException(429, 'Too many downloads. Try again later.');
        }

        $meta = Release::ensure();
        $path = (string) $meta['path'];
        if (!is_file($path)) {
            throw new HttpException(500, 'The archive could not be built.');
        }

        return Response::file($path, 'application/zip', true, (string) $meta['name'], 600)
            ->withHeader('X-Archive-Size', (string) $meta['size']);
    }

    /**
     * GDPR consent endpoint. Accepts a plain form post (works without JS) or a
     * fetch from consent.js; answers JSON in that case.
     */
    public function consent(array $params = []): Response
    {
        if (!Consent::enabled()) {
            throw new HttpException(404);
        }

        $limit = RateLimiter::hitFile('consent:' . $this->request->ip, 40, 600);
        if (!$limit['allowed']) {
            throw new HttpException(429, 'Too many consent requests. Try again later.');
        }

        $origin = (string) ($this->request->header('origin') ?? '');
        if ($origin !== '') {
            $originHost = parse_url($origin, PHP_URL_HOST);
            $selfHost = (string) parse_url('//' . $this->request->host(), PHP_URL_HOST);
            if (!is_string($originHost) || strcasecmp($originHost, $selfHost) !== 0) {
                throw new HttpException(403);
            }
        }
        /* A consent decision is a data-protection record: it must come from this
           site's own form, not from a cross-site POST that grants categories on
           the visitor's behalf. */
        Csrf::verify($this->request);

        $decision = (string) $this->request->input('decision', '');
        if (!in_array($decision, Consent::ACTIONS, true)) {
            throw new HttpException(422, 'Unknown consent decision.');
        }

        $offered = Consent::offered();
        $categories = ['necessary'];
        if ($decision === 'all') {
            $categories = $offered;
        } elseif ($decision === 'custom') {
            $posted = $this->request->input('categories', []);
            $posted = is_array($posted) ? array_map('strval', $posted) : [];
            $categories = array_values(array_intersect($offered, $posted));
            $categories[] = 'necessary';
        }
        $categories = array_values(array_unique($categories));

        Consent::remember($categories);
        Consent::record($categories, $decision);
        Consent::prune();

        if (strtolower((string) ($this->request->header('x-requested-with') ?? '')) === 'fetch') {
            return Response::json([
                'ok' => true,
                'version' => Consent::version(),
                'categories' => $categories,
            ]);
        }

        return Response::redirect($this->consentReturn());
    }

    /**
     * Machine-generated disclosure page: who writes what, and which articles
     * carry the AI mark. Part of the EU AI Act transparency approach.
     */
    public function aiTransparency(array $params = []): Response
    {
        if (Settings::get('ai_disclosure', 'badge') === 'off') {
            throw new HttpException(404);
        }
        $summary = Content::aiSummary();
        $ledger = Content::aiLedger();
        $locale = I18n::locale();
        $default = Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        $canonical = absolute_url('/ai') . ($locale === $default ? '' : '?lang=' . $locale);

        $switcher = [];
        foreach (Settings::enabledLocales() as $candidate) {
            $switcher[$candidate] = url('/ai') . '?lang=' . $candidate;
        }

        return Response::html(View::site('site/ai', [
            'title' => t('ai.page_title'),
            'summary' => $summary,
            'ledger' => $ledger,
            'languageLinks' => $switcher,
            'bodyClass' => 'ai-page',
            'seo' => [
                'title' => t('ai.page_title'),
                'description' => t('ai.page_lead'),
                'canonical' => $canonical,
                'alternates' => $switcher,
                'x_default' => absolute_url('/ai'),
            ],
        ]));
    }

    /** Only ever redirect inside this site. */
    private function consentReturn(): string
    {
        $target = (string) $this->request->input('return', '/');
        if ($target === '' || !str_starts_with($target, '/') || str_starts_with($target, '//') || str_contains($target, '\\')) {
            $target = '/';
        }
        $target = '/' . ltrim(preg_replace('/[\r\n]+/', '', $target) ?? '/', '/');

        return url($target);
    }

    private function renderContent(array $content, bool $isHome = false): Response
    {
        $translation = $content['translation'] ?? [];
        $locale = I18n::locale();
        $default = Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        $enabled = Settings::enabledLocales();

        $switcher = [];
        $alternates = [];
        foreach ($enabled as $candidate) {
            if (isset($content['translations'][$candidate])) {
                $slug = (string) $content['translations'][$candidate]['slug'];
                $path = $content['type'] === 'post' ? '/blog/' . $slug : '/' . $slug;
                $switcher[$candidate] = url($path) . '?lang=' . $candidate;
                $alternates[$candidate] = absolute_url($path) . '?lang=' . $candidate;
            } else {
                $switcher[$candidate] = $candidate === $default ? url('/') . '?lang=' . $candidate : url('/' . $candidate);
                $alternates[$candidate] = $candidate === $default ? absolute_url('/') : absolute_url('/' . $candidate);
            }
        }

        $path = $content['type'] === 'post'
            ? '/blog/' . (string) ($translation['slug'] ?? '')
            : '/' . (string) ($translation['slug'] ?? '');
        $canonical = $isHome
            ? absolute_url('/')
            : absolute_url($path) . ($locale === $default ? '' : '?lang=' . $locale);

        $featured = null;
        if (!empty($content['featured_image'])) {
            $featured = Media::find((int) $content['featured_image']);
        }

        $authorName = '';
        if (!empty($content['author_id'])) {
            $authorName = (string) (App::$db?->value('SELECT name FROM users WHERE id = ?', [(int) $content['author_id']]) ?? '');
        }

        $title = (string) ($translation['title'] ?? '');
        $seoTitle = (string) ($translation['seo_title'] ?? '');
        $seoDescription = (string) ($translation['seo_description'] ?? ($translation['excerpt'] ?? ''));

        $jsonLd = [[
            '@context' => 'https://schema.org',
            '@type' => $content['type'] === 'post' ? 'BlogPosting' : 'WebPage',
            'headline' => $title,
            'description' => Str::plain((string) $seoDescription, 300),
            'inLanguage' => $locale,
            'url' => $canonical,
            'datePublished' => $content['published_at'] ?? $content['created_at'] ?? null,
            'dateModified' => $content['updated_at'] ?? null,
            'author' => ['@type' => 'Person', 'name' => $authorName !== '' ? $authorName : Settings::get('site_name')],
            'publisher' => ['@type' => 'Organization', 'name' => Settings::get('site_name')],
        ]];
        if ($featured !== null) {
            $jsonLd[0]['image'] = Media::url($featured, true);
        }
        if (Content::aiDisclosed($content)) {
            $jsonLd[0]['additionalProperty'] = [[
                '@type' => 'PropertyValue',
                'name' => 'ai-assisted',
                'value' => 'true',
            ]];
            $jsonLd[0]['usageInfo'] = absolute_url('/ai');
        }

        $view = $content['type'] === 'post' ? 'site/post' : 'site/page';

        $liveSessions = \Fortress\Core\Live::enabled()
            ? \Fortress\Core\Live::forContent((int) $content['id'], true)
            : [];

        return Response::html(View::site($view, [
            'title' => $title,
            'contentItem' => $content,
            'translation' => $translation,
            'featured' => $featured,
            'authorName' => $authorName,
            'readingTime' => Str::readingTime((string) ($translation['body_md'] ?? '')),
            'languageLinks' => $switcher,
            'jsonLd' => $jsonLd,
            'liveSessions' => $liveSessions,
            'llmsPath' => \Fortress\Core\Llms::enabled() ? '/llms/' . (string) ($translation['slug'] ?? '') . '.md' : '',
            'bodyClass' => $content['type'] === 'post' ? 'post-page' : 'content-page',
            'seo' => [
                'title' => $seoTitle !== '' ? $seoTitle : $title,
                'description' => Str::plain((string) $seoDescription, 300),
                'canonical' => $canonical,
                'type' => $content['type'] === 'post' ? 'article' : 'website',
                'image' => $featured !== null ? Media::url($featured, true) : '',
                'published_at' => $content['published_at'] ?? null,
                'modified_at' => $content['updated_at'] ?? null,
                'alternates' => $alternates,
                'x_default' => $alternates[$default] ?? absolute_url('/'),
            ],
        ]));
    }

    private static function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
