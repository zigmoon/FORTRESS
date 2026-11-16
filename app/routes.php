<?php

declare(strict_types=1);

use Fortress\Controllers\AdminAuthController;
use Fortress\Controllers\AdminContentController;
use Fortress\Controllers\AdminController;
use Fortress\Controllers\AiController;
use Fortress\Controllers\ApiController;
use Fortress\Controllers\LiveController;
use Fortress\Controllers\SiteController;
use Fortress\Core\Router;

/**
 * Core routes. The public catch-all (/{slug}) is added by App after plugin
 * routes so plugins can claim their own top-level paths.
 */
return static function (Router $router): void {
    /* ------------------------------------------------------------------ */
    /* Public site                                                         */
    /* ------------------------------------------------------------------ */
    $router->add('GET', '/', [SiteController::class, 'home']);
    $router->add('GET', '/blog', [SiteController::class, 'blog']);
    $router->add('GET', '/blog/{slug}', [SiteController::class, 'post']);
    $router->add('GET', '/search', [SiteController::class, 'search']);
    $router->add('GET', '/sitemap.xml', [SiteController::class, 'sitemap']);
    $router->add('GET', '/robots.txt', [SiteController::class, 'robots']);
    $router->add('GET', '/security.txt', [SiteController::class, 'securityTxt']);
    $router->add('GET', '/.well-known/security.txt', [SiteController::class, 'securityTxt']);
    $router->add('GET', '/theme.css', [SiteController::class, 'themeCss']);
    $router->add('GET', '/theme.js', [SiteController::class, 'themeJs']);

    /* Theme showcase: a live demo of any installed theme, with fake content, and
       its stylesheet. Both are reachable without touching the active theme. */
    $router->add('GET', '/demo/{theme}', [SiteController::class, 'demo']);
    $router->add('GET', '/demo/{theme}/theme.css', [SiteController::class, 'demoThemeCss']);

    $router->add('GET', '/health', [SiteController::class, 'health']);
    $router->add('GET', '/favicon.ico', [SiteController::class, 'favicon']);
    /* /download is the page; /download/{file} is the archive. */
    $router->add('GET', '/download', [SiteController::class, 'downloadPage']);
    $router->add('GET', '/download/{file}', [SiteController::class, 'download']);

    /* Public catalogue and documentation: what you get, and how to run it.
       The paths deliberately avoid the private directories (plugins/, docs/),
       which the web server denies wholesale. */
    $router->add('GET', '/themes', [SiteController::class, 'themesPage']);
    $router->add('GET', '/extensions', [SiteController::class, 'pluginsPage']);
    $router->add('GET', '/documentation', [SiteController::class, 'docsPage']);
    $router->add('GET', '/documentation/{slug}', [SiteController::class, 'docsChapter']);

    /* GDPR consent endpoint and the generated AI transparency page. */
    $router->add('POST', '/consent', [SiteController::class, 'consent']);
    $router->add('GET', '/ai', [SiteController::class, 'aiTransparency']);
    $router->add('GET', '/media/{id}', [SiteController::class, 'media']);
    $router->add('GET', '/media/{id}/{name}', [SiteController::class, 'media']);

    /* Files shown inside the panel demo: the shipped sample set only. */
    $router->add('GET', '/demo-media/{id}', [SiteController::class, 'demoMedia']);
    $router->add('GET', '/demo-media/{id}/{name}', [SiteController::class, 'demoMedia']);

    /* Machine-readable content for LLMs (generated, never hand-maintained). */
    $router->add('GET', '/llms.txt', [SiteController::class, 'llmsIndex']);
    $router->add('GET', '/llms-full.txt', [SiteController::class, 'llmsFull']);
    $router->add('GET', '/llms/{file}', [SiteController::class, 'llmsFile']);

    /* Public live studio pages. */
    $router->add('GET', '/live', [SiteController::class, 'liveIndex']);
    $router->add('GET', '/live/media/{id}', [LiveController::class, 'media']);
    $router->add('GET', '/live/media/{id}/{name}', [LiveController::class, 'media']);
    $router->add('GET', '/live/{id}', [LiveController::class, 'show']);

    foreach (['en', 'fr', 'es', 'de'] as $locale) {
        $router->add('GET', '/' . $locale, [SiteController::class, 'landingLocale']);
    }

    /* ------------------------------------------------------------------ */
    /* Admin authentication                                                */
    /* ------------------------------------------------------------------ */
    $router->add('GET', '/admin/login', [AdminAuthController::class, 'showLogin'], ['guest']);
    $router->add('POST', '/admin/login', [AdminAuthController::class, 'login'], ['guest', 'csrf']);
    $router->add('GET', '/admin/2fa', [AdminAuthController::class, 'showTwoFactor']);
    $router->add('POST', '/admin/2fa', [AdminAuthController::class, 'verifyTwoFactor'], ['csrf']);
    $router->add('POST', '/admin/logout', [AdminAuthController::class, 'logout'], ['csrf']);

    /* ------------------------------------------------------------------ */
    /* Admin panel                                                         */
    /* ------------------------------------------------------------------ */
    $router->add('GET', '/admin', [AdminController::class, 'dashboard'], ['auth']);
    $router->add('GET', '/admin/account', [AdminController::class, 'account'], ['auth']);
    $router->add('POST', '/admin/account', [AdminController::class, 'updateAccount'], ['auth', 'csrf']);

    $router->add('GET', '/admin/content', [AdminContentController::class, 'index'], ['auth']);
    $router->add('GET', '/admin/content/new', [AdminContentController::class, 'create'], ['auth']);
    $router->add('GET', '/admin/content/{id}/edit', [AdminContentController::class, 'edit'], ['auth']);
    $router->add('POST', '/admin/content/save', [AdminContentController::class, 'save'], ['auth', 'csrf']);
    /* Renders a draft body through the same Markdown engine the site uses, so
       the editor preview cannot drift from the published page. Read-only. */
    $router->add('POST', '/admin/content/preview', [AdminContentController::class, 'preview'], ['auth', 'csrf']);
    $router->add('POST', '/admin/content/{id}/status', [AdminContentController::class, 'status'], ['auth', 'csrf']);
    $router->add('POST', '/admin/content/{id}/delete', [AdminContentController::class, 'delete'], ['auth', 'csrf']);

    $router->add('GET', '/admin/media', [AdminContentController::class, 'media'], ['auth']);
    $router->add('POST', '/admin/media/upload', [AdminContentController::class, 'upload'], ['auth', 'csrf']);
    $router->add('POST', '/admin/media/{id}/alt', [AdminContentController::class, 'updateAlt'], ['auth', 'csrf']);
    $router->add('POST', '/admin/media/{id}/delete', [AdminContentController::class, 'deleteMedia'], ['auth', 'csrf']);

    $router->add('GET', '/admin/plugins', [AdminController::class, 'plugins'], ['admin']);
    /* The install route comes before the {name} patterns: "install" must not be
       read as a plugin name. */
    $router->add('POST', '/admin/plugins/install', [AdminController::class, 'installPlugin'], ['admin', 'csrf']);
    $router->add('POST', '/admin/plugins/{name}/toggle', [AdminController::class, 'togglePlugin'], ['admin', 'csrf']);
    $router->add('GET', '/admin/plugins/{name}/{page}', [AdminController::class, 'pluginPage'], ['admin']);
    $router->add('POST', '/admin/plugins/{name}/{page}', [AdminController::class, 'pluginPage'], ['admin', 'csrf']);

    $router->add('GET', '/admin/api-keys', [AdminController::class, 'apiKeys'], ['admin']);
    $router->add('POST', '/admin/api-keys', [AdminController::class, 'createApiKey'], ['admin', 'csrf']);
    $router->add('POST', '/admin/api-keys/{id}/revoke', [AdminController::class, 'revokeApiKey'], ['admin', 'csrf']);

    $router->add('GET', '/admin/settings', [AdminController::class, 'settings'], ['admin']);
    $router->add('POST', '/admin/settings', [AdminController::class, 'updateSettings'], ['admin', 'csrf']);
    $router->add('GET', '/admin/themes', [AdminController::class, 'themes'], ['admin']);
    $router->add('POST', '/admin/themes', [AdminController::class, 'updateThemes'], ['admin', 'csrf']);
    $router->add('GET', '/admin/audit', [AdminController::class, 'audit'], ['admin']);
    $router->add('GET', '/admin/docs', [AdminController::class, 'docs'], ['auth']);

    /* ------------------------------------------------------------------ */
    /* AI studio, autopilot and machine-readable exports                   */
    /* ------------------------------------------------------------------ */
    $router->add('GET', '/admin/ai', [AiController::class, 'studio'], ['auth']);
    $router->add('POST', '/admin/ai/generate', [AiController::class, 'generate'], ['auth', 'csrf']);
    $router->add('POST', '/admin/ai/assist', [AiController::class, 'assist'], ['auth', 'csrf']);
    $router->add('POST', '/admin/ai/save', [AiController::class, 'saveDraft'], ['auth', 'csrf']);
    $router->add('POST', '/admin/ai/test', [AiController::class, 'test'], ['auth', 'csrf']);
    $router->add('POST', '/admin/ai/autopilot', [AiController::class, 'autopilot'], ['admin', 'csrf']);
    $router->add('GET', '/cron/ai', [AiController::class, 'cron']);
    $router->add('POST', '/cron/ai', [AiController::class, 'cron']);

    /* ------------------------------------------------------------------ */
    /* Live studio (browser recording, chunked upload)                     */
    /* ------------------------------------------------------------------ */
    $router->add('GET', '/admin/live', [LiveController::class, 'studio'], ['auth']);
    $router->add('POST', '/admin/live/start', [LiveController::class, 'start'], ['auth', 'csrf']);
    $router->add('POST', '/admin/live/{id}/chunk', [LiveController::class, 'chunk']);
    $router->add('POST', '/admin/live/{id}/finish', [LiveController::class, 'finish'], ['auth', 'csrf']);
    $router->add('POST', '/admin/live/{id}/status', [LiveController::class, 'status'], ['auth', 'csrf']);
    $router->add('POST', '/admin/live/{id}/delete', [LiveController::class, 'delete'], ['auth', 'csrf']);

    /* ------------------------------------------------------------------ */
    /* REST API v1                                                         */
    /* ------------------------------------------------------------------ */
    $router->add('GET', '/api/v1/health', [ApiController::class, 'health']);
    $router->add('GET', '/api/v1/locales', [ApiController::class, 'locales']);
    $router->add('GET', '/api/v1/content', [ApiController::class, 'listContent']);
    $router->add('GET', '/api/v1/content/{id}', [ApiController::class, 'getContent']);
    $router->add('POST', '/api/v1/content', [ApiController::class, 'createContent']);
    $router->add('PATCH', '/api/v1/content/{id}', [ApiController::class, 'updateContent']);
    $router->add('DELETE', '/api/v1/content/{id}', [ApiController::class, 'deleteContent']);
    $router->add('GET', '/api/v1/media', [ApiController::class, 'listMedia']);
    $router->add('POST', '/api/v1/media', [ApiController::class, 'uploadMedia']);
    $router->add('DELETE', '/api/v1/media/{id}', [ApiController::class, 'deleteMedia']);
    $router->add('GET', '/api/v1/plugins', [ApiController::class, 'plugins']);
};
