# Plugin API

Fortress CMS plugins are small PHP packages that extend the CMS through a documented,
stable API. Plugins are trusted code: only install plugins whose source you have
reviewed. The manifest and capability list are there to make that review easier,
not to sandbox the code.

## Directory layout

```text
plugins/
└── my-plugin/
    ├── plugin.json          # required manifest
    ├── Plugin.php           # required entry point
    ├── lang/
    │   ├── en.php
    │   └── fr.php
    └── views/
        └── settings.php
```

A plugin must live in `plugins/{name}` where `{name}` matches the manifest
`name` and uses lowercase letters, digits and dashes.

## Installing

Two ways, same result:

1. **From the panel** — **Plugins → Déposer un plugin**: upload a ZIP whose
   content is the folder above. The archive may be flat (`plugin.json` at the
   root) or wrap the folder once; the manifest decides the name. Limits: `.zip`
   only, 10 MB, allow-listed file extensions, valid manifest. The plugin is
   installed **disabled** — enable it in the list to load it.
2. **From disk** — copy the folder into `plugins/` over FTP/SSH and reload
   **Plugins**. Useful in CI, or when the upload is disabled with
   `'plugin_upload' => false`.

Neither path overwrites an existing plugin: delete it first if you are replacing
it. Installing from the panel writes a `plugin.installed` audit entry.

## Manifest

```json
{
  "name": "reading-time",
  "title": {
    "en": "Reading time",
    "fr": "Temps de lecture",
    "es": "Tiempo de lectura",
    "de": "Lesezeit"
  },
  "version": "1.0.0",
  "author": "Your name",
  "description": {
    "en": "Appends an estimated reading time below each article.",
    "fr": "Ajoute un temps de lecture estimé sous chaque article."
  },
  "entry": "Plugin.php",
  "class": "Fortress\\Plugins\\ReadingTime\\Plugin",
  "requires": {
    "php": ">=8.2",
    "cms": ">=1.0"
  },
  "capabilities": ["hooks", "admin.pages", "settings", "storage"]
}
```

Required fields: `name`, `title`, `version`, `entry`, `class`.

Optional fields:

- `requires.php` and `requires.cms`: simple constraints (`>=8.2`, `^1.0`,
  `~1.2`, `>1.0 <2.0`). The plugin is listed with a load error when the
  constraint is not satisfied.
- `capabilities`: free-form strings shown in the admin panel. Suggested values:
  `hooks`, `routes`, `admin.pages`, `settings`, `database`, `storage`, `i18n`,
  `mail`, `media`.
- `author`, `description`: strings or `{locale: string}` maps.

The manifest is validated on every request. New plugins are stored as
**disabled**; an administrator must enable them explicitly.

## Entry point

```php
<?php

declare(strict_types=1);

namespace Fortress\Plugins\ReadingTime;

use Fortress\Core\Response;
use Fortress\Plugin\PluginApi;
use Fortress\Plugin\PluginInterface;

final class Plugin implements PluginInterface
{
    public function register(PluginApi $api): void
    {
        $api->addFilter('content.render', static function (string $html, array $content): string {
            $words = str_word_count(strip_tags($html));
            $minutes = max(1, (int) ceil($words / 200));

            return $html . '<p class="reading-time">'
                . $minutes . ' min read</p>';
        }, 20);
    }
}
```

`register()` runs once per request for each enabled plugin, after the database,
settings, session, locale and authentication services are ready.

## API reference

### Hooks and filters

```php
$api->addAction(string $hook, callable $callback, int $priority = 10): void;
$api->addFilter(string $hook, callable $callback, int $priority = 10): void;
$api->doAction(string $hook, mixed ...$args): void;
$api->applyFilters(string $hook, mixed $value, mixed ...$args): mixed;
```

Lower priority numbers run first. Exceptions thrown by callbacks are logged and
do not break the request.

### Routes

```php
$api->route('GET', '/contact', function (Request $request) use ($api): Response {
    return $api->renderSite('Contact', $api->view('form', []));
});
```

- Methods: `GET`, `POST`, `PUT`, `PATCH`, `DELETE`.
- Paths must start with `/` and cannot use reserved prefixes: `admin`, `api`,
  `assets`, `media`, `install`, `blog`, `search`, `theme.css`, `theme.js`, locale
  codes, sitemap/robots/security files.
- Plugin routes are registered before the public content catch-all.
- Always verify CSRF on state-changing requests: `$api->verifyCsrf();`.

### Admin pages

```php
$api->adminMenu('Reading time', 'settings', function (Request $request) use ($api): Response {
    return Response::html($api->view('settings'));
});
```

The page is available at `/admin/plugins/{plugin}/{slug}`. It is protected by
the normal admin session and rendered inside the admin layout. Handler return
values can be a `Response` or an HTML string.

### Settings

```php
$settings = $api->settings(['enabled' => '1']);
$api->saveSettings(['enabled' => $request->boolean('enabled') ? '1' : '0']);
```

Settings are stored as JSON in the `plugins` table and are namespaced per
plugin. They are not exposed by the REST API.

### Database

```php
$db = $api->db();
$rows = $db->fetchAll('SELECT * FROM contact_messages ORDER BY id DESC LIMIT 50');
```

`Database` exposes `run`, `fetch`, `fetchAll`, `value`, `insert`, `update`,
`delete`, `transaction`, `driver` and `pdo` (escape hatch for DDL).

Use the driver name to write portable `CREATE TABLE` statements (SQLite uses
`INTEGER PRIMARY KEY AUTOINCREMENT`, MySQL uses `INT UNSIGNED AUTO_INCREMENT`,
PostgreSQL uses `SERIAL PRIMARY KEY`). `Database::insert()` returns the generated
key on every driver, including PostgreSQL where it relies on `RETURNING id`, so
never call `lastInsertId()` directly.

### View and response helpers

```php
$api->view('form', ['data' => $value]);          // plugins/{name}/views/form.php
$api->renderSite($title, $html, $seo = []);      // full public page with layout
$api->json(['ok' => true], 200);
$api->html('<p>Hello</p>');
$api->redirect('/contact?sent=1');
```

Templates are plain PHP. Escape every value with `e()` or the global `t()` /
`csrf_field()` helpers. `PluginApi::view()` injects `$api` into the template.

### Request, user and URLs

```php
$request = $api->request();
$name = (string) $request->input('name', '');
$user = $api->user();                 // null when anonymous
$url = $api->url('/contact');
$absolute = $api->absoluteUrl('/');
```

### Internationalisation

```php
$api->locale();                       // en, fr, es or de
$api->t('title');                     // plugins/{name}/lang/{locale}.php
$api->t('greeting', [':name' => 'Ada']);
```

The `lang/en.php` file is the fallback. Translation values are plain strings;
placeholders use `:name` syntax.

### Rate limiting

```php
$limit = $api->rateLimit('contact:' . $request->ip, 5, 600);
if (!$limit['allowed']) {
    // 429 with retry_after seconds
}
```

The limiter is database-backed and shared across PHP workers.

### Storage and media

```php
$path = $api->storagePath();          // storage/plugin-data/{plugin}
$url  = $api->mediaUrl(12);           // /media/12/...
```

Use `storagePath()` for private exports, caches or uploads that must not be
served directly. Use the media library for public images and PDFs.

### Logging

```php
$api->log('Webhook failed', ['status' => 500]);
```

Messages go to the PHP error log, prefixed with `[plugin:{name}]`.

## Hook reference

| Hook | Type | Arguments |
| --- | --- | --- |
| `site.head` | filter | `string $head`, `array $seo`, `string $pageHtml` |
| `site.footer` | filter | `string $html`, `array $seo`, `string $pageHtml` |
| `admin.head` | filter | `string $html` |
| `admin.footer` | filter | `string $html` |
| `content.render` | filter | `string $html`, `array $context` |
| `content.saved` | action | `array $content`, `array $actor` |
| `content.deleted` | action | `array $content`, `array $actor` |
| `content.status` | action | `array $content`, `string $status` |
| `media.uploaded` | action | `array $media` |
| `auth.login` | action | `array $user` |
| `sitemap.urls` | filter | `array $urls` |
| `robots.rules` | filter | `array $lines` |
| `install.completed` | action | `Database $db`, `int $adminId` |
| `ai.brief` | filter | `array $brief` (topic, locale, tone, audience, keywords, length, type) |
| `ai.article` | filter | `array $article`, `array $brief` |
| `ai.generated` | action | `array $article`, `array $meta` |
| `ai.assist` | filter | `string $text`, `string $action`, `array $payload` |
| `llms.index` | filter | `string $document`, `string $locale` |
| `llms.full` | filter | `string $document`, `string $locale` |
| `llms.article` | filter | `string $document`, `array $content`, `string $locale` |
| `live.saved` | action | `array $session` |
| `live.published` | action | `array $session` |

`ai.brief` runs before the prompt is built, so a plugin can enrich or rewrite
the brief. `ai.article` runs on the parsed article before it is returned to the
studio, and `llms.*` lets a plugin add sections to the machine-readable exports.

`site.head` output is inserted verbatim inside `<head>`; the plugin is
responsible for escaping values. CSP nonces are available through
`csp_nonce()` for inline scripts.

## Consent-aware scripts

Fortress ships a GDPR banner. A plugin that injects a third-party script must
never load it before the visitor agrees. Emit a dormant script instead — it is
stored as text and only executed once the matching category is granted:

```php
Hooks::addFilter('site.footer', static function (string $html): string {
    return $html . '<script type="text/plain" data-consent="analytics"
        src="https://plausible.example/js/script.js" defer></script>';
});
```

- `data-consent` accepts one or more categories, separated by spaces or commas
  (`analytics`, `marketing`, `preferences`). `necessary` is always allowed.
- The category must be offered in **Settings → Privacy & consent**, otherwise it
  can never be granted.
- For runtime checks use `window.FortressConsent.allows('analytics')`; the
  `fortress:consent` DOM event fires with the granted list after each decision.
- Server side, `\Fortress\Core\Consent::allows('analytics')` reads the signed
  cookie (never trust a client-sent category list).

Categories are also archived in `consent_log`; never store the raw IP yourself,
use `Consent::record()` semantics (HMAC pseudonymisation) if you need to log.

## AI disclosure for plugin content

If a plugin creates content programmatically, tell the truth about its origin:

```php
Content::save([
    'type' => 'post',
    'status' => 'draft',
    'ai_generated' => true,   // machine-drafted
    'ai_watermark' => true,   // show the public ✦ badge
    // …
], $actorId, $actorEmail);
```

`\Fortress\Core\Content::aiDisclosed($content)` returns the effective public
state once the site-wide setting and the per-item switch are applied.

## Security guidelines

1. Escape all output (`e()`, `htmlspecialchars`) and never trust request data.
2. Verify CSRF on every POST/PUT/PATCH/DELETE handled by your plugin.
3. Use prepared statements through `Database`; never concatenate input into SQL.
4. Do not read `$_GET`, `$_POST` or `$_SERVER` directly; use `Request`.
5. Keep secrets in plugin settings or environment variables, never in views.
6. Do not expose raw stack traces or database errors to visitors.
7. Treat capabilities as documentation for administrators, not as a sandbox.
8. Do not call `eval`, `exec`, `shell_exec` or include user-controlled files.

## Versioning

The CMS version is `FORTRESS_VERSION` (`1.6.0`). Declare a compatible range in
`requires.cms`. Breaking API changes will increment the CMS major version.

Reserved route prefixes (plugins cannot claim them): `admin`, `api`, `assets`,
`media`, `install`, `install.php`, `blog`, `search`, `sitemap.xml`,
`robots.txt`, `security.txt`, `health`, `llms`, `llms.txt`, `llms-full.txt`,
`live`, `cron`, and the locale codes.

## Testing a plugin

1. Copy the plugin to `plugins/{name}`.
2. Reload `/admin/plugins`; the plugin appears as disabled.
3. Enable it and check the "Load error" badge if it does not appear.
4. Exercise its public routes and admin pages.
5. Check `storage/logs/php-error.log` for runtime errors.
