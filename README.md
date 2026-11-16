# Fortress CMS

**The French CMS that takes security seriously.**

A dependency-free, security-first PHP content management system with native
English, French, Spanish and German content, a first-class plugin API and a
landing page you can ship as-is.

Since **1.1** it is also AI-native: bring your own key (OpenAI, Anthropic,
DeepSeek, OpenRouter), keep the CMS in manual mode by default, and publish
`llms.txt` for every article — automatically.

**1.3** rebuilds the interface end to end: a white Swiss-style design with
hairline rules, a 3D isometric mark, a downloadable release archive in the hero
and a landing page that compares Fortress with WordPress point by point.

**1.4** adds the two features publishers actually get audited on: a first-party,
signed **GDPR consent** banner with archived proof of every decision, and a
**native AI transparency** layer — a per-article ✦ mark, a generated `/ai`
disclosure page, and the same flag published in `llms.txt`, per-article
Markdown, JSON-LD and the footer.

**1.5** opens the design: a dedicated **Themes** screen with six front-office
themes (Aurora, Editorial, Studio, Fortress, Photo, Slate) — two of them
dark-first — four accent tints, a real **3D hero cube** rendered on canvas,
a headline rotator, a WordPress/Joomla/Drupal comparison, designed scrollbars
everywhere and a **Mistral** provider for the AI engine.

**1.5.1** finishes the writing experience: the article body is now a **visual
editor** — you type formatted text, bold and headings included, and the Markdown
source is one tab away. Plugins can be **installed from the panel** (ZIP,
installed disabled), the **live studio** advertises caps that match its real
bitrate (30 min / 320 MB), and the panel's checkboxes, plugin states and mobile
layouts were reworked. The CMS is published by **2.13 · zigmoon**.

This folder is a **standalone PHP application**. Nothing here requires Composer,
Node.js, a build step or a third-party CDN — and no request leaves your server
unless you configure an AI provider.

## Highlights

- **Runs on ordinary PHP hosting** — PHP 8.2 to 8.4, PDO, SQLite or MySQL.
- **One-click download** — the landing page serves a ready-to-upload ZIP built
  from the running installation, without runtime state (`/download`).
- **Installer launches itself** at first deployment, is CSRF-protected, rate
  limited and locks permanently after success. Each database option shows its
  security rating before you choose.
- **Hardened defaults** — Argon2id, optional TOTP 2FA, strict CSP with nonces,
  CSRF tokens, session hardening, prepared statements, secure uploads, audit
  trail and rate limiting.
- **AI engine, manual by default** — WordPress/Drupal-style: nothing runs unless
  you click. Studio briefs-to-draft, inline editorial assistant, headline and SEO
  helpers, translation, provider health check, job log with token usage.
- **Autopilot with hard caps** — a cron token drives scheduled drafts and
  optional auto-publishing, with daily limits, per-run limits and a topic queue
  that never repeats itself.
- **First-class `llms.txt`** — `/llms.txt`, `/llms-full.txt`, per-language
  indexes and one Markdown file per article, generated from published content
  and advertised with `<link rel="alternate" type="text/markdown">`.
- **Live studio** — record a video or a podcast straight from the article
  editor, streamed to the server in 4-second chunks and played back with HTTP
  range support.
- **GDPR consent, done properly** — accept all / essential only / per-category,
  works without JavaScript, signed cookie, decisions archived with pseudonymised
  IP for proof, and a `data-consent` gate for third-party scripts.
- **AI transparency** — mark any article as AI-assisted, choose whether the
  public ✦ badge shows, and let Fortress generate the disclosure page, the
  `llms.txt` flag and the page metadata from real data.
- **Four languages** — full interface and demo content in EN, FR, ES and DE;
  each page or post can have its own translated title, slug, excerpt and body.
- **Real plugin API** — manifest validation, hooks/filters, public routes,
  admin pages, scoped settings, storage, i18n and rate limiting. Hooks for AI,
  LLMs and live capture are included.
- **Versioned REST API** — Bearer keys, per-key scopes, rate limits, content and
  media endpoints.
- **Media library with real limits** — JPEG, PNG, WebP, GIF, PDF, MP4 and WebM
  in one library: 10 MB for images and documents, 50 MB for video, inline
  editing of alt text, HTTP Range for video. No thumbnails to regenerate, no
  external service. See [docs/MEDIA.md](docs/MEDIA.md).
- **Six themes** — Aurora, Editorial, Studio, Fortress, Photo and Slate,
  switchable from Design → Themes. Two of them ship dark. Self-hosted fonts,
  no CDN. Public catalogue at `/themes`.
- **No runtime dependencies** — no `vendor/`, no `node_modules/`, no external
  script.

## Requirements

- PHP 8.2+ (`openssl` and `fileinfo` required; `mbstring` recommended).
- `pdo_sqlite` (recommended) or `pdo_mysql`.
- Apache with `mod_rewrite`/`mod_headers`, or Nginx + PHP-FPM.
- A writable `storage/` directory.

## Install, step by step

Six steps, in the order you perform them. Nothing to compile, no `composer
install`, no `npm build`: the archive you download *is* the application.

1. **Unpack the archive.** Upload the contents of `fortress-cms-x.y.z.zip` to
   your web root (`public_html/`, `www/`, `htdocs/`) — or to a subfolder such as
   `public_html/cms/`. Keep `index.php`, `install.php` and `storage/` at the
   same level; the subfolder needs no extra configuration.
2. **Make `storage/` writable.** This is the only permission you have to set:

   ```bash
   chown -R www-data:www-data storage
   chmod 750 storage storage/*/
   ```

   On shared hosting, set `storage/` to `755` in the file manager (or `775` when
   the PHP user is not the owner). Nothing else needs write access.
3. **Open the site in a browser.** `index.php` redirects itself to
   `/install.php`. There is no config file to create by hand.
4. **Answer the four screens.** Requirements (checked automatically), database
   (SQLite by default — no credentials to invent; MySQL if you prefer), site
   name and languages, administrator account. The installer writes
   `storage/config.php` and locks itself with `storage/install.lock`.
5. **Sign in and lock it down.** `/admin/login` with the account you just
   created, then **Account → Two-factor** and **Settings → Security → Force
   HTTPS**. The lock file makes `/install.php` refuse to run again.
6. **Write, then back up.** Replace the demo pages, publish. Then copy
   `storage/app.db`, `storage/config.php` and `storage/uploads/` — that is the
   whole state of the site.

```text
https://example.com/          public site + landing page
https://example.com/admin     administration
https://example.com/admin/ai  AI studio
https://example.com/admin/live   live studio
https://example.com/llms.txt  machine-readable index
https://example.com/live      published videos and podcasts
https://example.com/install.php   first-run installer (locks itself)
https://example.com/demo-admin    read-only tour of the panel (fictional data)
https://example.com/health    JSON health check
```

For a local check without Apache:

```bash
php -S 127.0.0.1:8099 -t . tests/router.php
```

Full deployment notes (Apache, Nginx, TLS, cron, backups) are in
[`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md).

## Directory structure

```text
Fortress/
├── index.php               front controller
├── install.php             auto-launched installer
├── .htaccess               Apache security + rewrite rules
├── .user.ini               PHP hardening (FPM/CGI)
├── app/
│   ├── bootstrap.php       autoloader, helpers, error handling
│   ├── Core/               router, database, auth, security, content, plugins...
│   ├── Controllers/        public, admin, REST API
│   ├── views/              templates (site, admin, installer, errors)
│   ├── lang/               en.php, fr.php, es.php, de.php
│   └── themes/             aurora/, editorial/, studio/, fortress/, photo/, slate/
├── assets/                 CSS/JS/SVG (no CDN) + demo/ sample media
├── plugins/                example plugins: seo-pro, contact-form
├── docs/                   deployment, themes, media, security, plugins, REST, AI, live
├── storage/                config, SQLite DB, uploads, sessions, logs (private)
├── tools/                  export-landing.php, build-demo-media.php
├── dist/                   generated output — never committed
└── tests/router.php        router for the PHP built-in server
```

## Security defaults

- Passwords: Argon2id (bcrypt 12 fallback), minimum 12 characters, common
  password checks, dummy verification for unknown accounts.
- Sessions: `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS, strict mode, idle
  timeout, user-agent binding, regeneration on privilege changes.
- CSRF: per-session token on every state-changing admin form, same-origin
  checks, API keys for stateless access.
- Headers: nonce-based CSP without `unsafe-inline`, frame denial, `nosniff`,
  restrictive Referrer-Policy, Permissions-Policy, COOP/CORP, HSTS on HTTPS.
- Uploads: MIME + image validation, random names, storage outside the web root,
  PHP delivery with `nosniff`; SVG and executable types are rejected.
- Installer: CSRF-protected, rate limited, optional `FORTRESS_SETUP_TOKEN`, lock file
  including the config hash.
- Audit: sign-ins, content, media, plugins, settings and API keys are recorded.
- AI keys: AES-256-GCM encrypted at rest, never echoed back, never sent to the
  browser; the engine is disabled until an administrator enables it.
- Live uploads: outside the web root, random names, per-chunk and per-session
  caps, CSRF-token header on every chunk, MIME allow-list, 416/206 range
  streaming.
- Machine-readable exports: published content only, served as plain text with
  `nosniff`, toggleable from the settings.

See [docs/SECURITY.md](docs/SECURITY.md) for the threat model and limitations.

## Languages

English is the default. The interface and the bundled demo content are fully
translated into French, Spanish and German. Language can be switched from the
header and is stored per session/cookie. Each content item stores one
translation per locale, with its own slug, SEO fields and Markdown body.

The localized landing pages are available at `/fr`, `/es` and `/de`; `/` uses
the default language (or the visitor's selected language).

## Writing

The content screen is a document editor, not a form: the title is the largest
element on the page, the permalink sits under it and follows the content type
(`/blog/…` for an article, `/…` for a page), and the body is **editable in its
published form**. You arrive on a page and type formatted text — no preview to
toggle first, no syntax to learn.

The body is still stored as **Markdown**: the editor renders it server-side (the
same `Markdown::render()` the public page uses), you edit that rendering, and the
formatted block is converted back to Markdown on submit — and 400 ms after you
stop typing, so closing the tab never loses the last paragraph. Nothing else in
the CMS changes: `llms.txt`, the exports, the REST API and the public renderer
keep reading Markdown.

- Toolbar: **bold**, *italic*, H2, H3, bullet list, numbered list, quote, code,
  link — with Ctrl/⌘ + B, I, K.
- The **Markdown** segment is a second view of the same field, for the cases
  where the source matters (a table to adjust by hand). Switching back re-renders
  through the server, so the block always matches what will be published.
- Paste is inserted as plain text: the editor's vocabulary is small, and unknown
  markup would be flattened on save anyway.
- A character and word count sits in the toolbar; each language tab shows whether
  its translation is `Traduit`, `Incomplet` or `Vide`.

Above the editor, each language is a tab with its **state**: `Traduit` (solid
dot), `Incomplet` (half dot) or `Vide` (hollow dot). A translation row can exist
and say nothing, so the state is computed from the title and the body, and the
same marker is used in the content list.

## Themes and tints

Six front-office themes ship by default, selectable from **Design → Themes**
(`/admin/themes`) or **Settings → Appearance**:

| Theme | Default scheme | Structure |
| --- | --- | --- |
| Aurora | Light | The default: white ground, hairline grid, even rhythm. |
| Editorial | Light | Long-form: narrow measure, heavier rules, drop cap. |
| Studio | Light | SuperPrint-inspired: large display type, bento grids, tinted meta band, sticky chrome. |
| Fortress | Light | The house look: centred hero, numbered hairline table, inverted footer band. |
| Photo | **Dark** | Gallery-first: full-frame photographs, mono captions, almost no chrome. |
| Slate | **Dark** | Monochrome and quiet: flat rows, thin rules, no covers. |

Every theme is drawn from tokens, so it renders correctly in **both** schemes. A
theme declares the scheme it ships in its `theme.json` (`"scheme": "dark"`); that
scheme is what the public site uses, and the demo frames add a light/dark toggle
(`/demo/{theme}?scheme=light|dark`) so the other side can be checked without
changing the site. The landing page always stays on the light scheme.

The **tint** is the only colour on the site: `azure` (`#0a66ff`), `ink`
(monochrome), `emerald` or `violet`. It is applied as a class on `<body>`
(`tint-azure` …), so nothing is inlined and the strict CSP still holds; the same
class colours the back office. Themes stay black and white — they only own
layout and rhythm.

Themes live in `app/themes/{name}` with a `theme.json` and a `theme.css`.
`theme.json` may declare `"scheme": "dark"` so the theme ships dark; omit it for
light. `theme.css` may define tokens and override any selector; templates can be
overridden by adding `views/{template}.php` in the theme directory. The full
authoring guide is [docs/THEMES.md](docs/THEMES.md), and the public catalogue is
served at `/themes`.

### Icons

The mark is black and white only — the accent belongs to the page, not to the
tab. `assets/` carries every format a browser or an operating system asks for:
`favicon.svg`, `favicon.ico` (16/32/48), `favicon-32.png`,
`apple-touch-icon.png` (180×180), `icon-192.png`, `icon-512.png` and
`site.webmanifest`. Every layout includes `app/views/_icons.php`; `/favicon.ico`
redirects to `assets/favicon.ico` for clients that ask the root.

## Panel demo

`/demo-admin` is the real administration panel, served against a throwaway
SQLite database filled with fictional content. It exists so the landing page can
say "look at the panel" instead of showing a screenshot.

- Same routes, controllers and templates as `/admin` — only the path prefix and
  the database differ.
- `GET`/`HEAD` only: every other method answers `405` before routing.
- The connection is opened with `PRAGMA query_only = ON`, so even a bug in a
  display path cannot write.
- The database lives in `storage/cache/demo/`, is rebuilt when the CMS version
  changes, and is never read by any other route.
- Rate limited per IP, indexed under `noindex`, and always shows a banner saying
  the data is fictional.
- The sample files the demo library shows are served from `/demo-media/{id}/{name}`
  (the seven files in `assets/demo/`), never from the site's own uploads.
- The editor preview is the single POST accepted in the demo: it renders Markdown
  to HTML and touches nothing. Every other write answers `405`, and the panel
  says so when you press a button.
- Turn it off with `'admin_demo' => false` in the `security` block of
  `storage/config.php`; the landing page then loses its "Ouvrir la démo" button
  and `/demo-admin` answers `404`.

## Public site pages

The landing site is part of the CMS, not a separate build:

| Route | What it is |
| --- | --- |
| `/` `/fr` `/en` `/es` `/de` | Landing page, one per locale |
| `/download` | Download page: current version, requirements, checksum, version history |
| `/download/{file}` | The archive itself, built from the running installation |
| `/themes` | Catalogue of the six shipped themes |
| `/extensions` | Catalogue of the shipped plugins and the hook list |
| `/documentation` | The docs/ Markdown, rendered; one page per chapter at `/documentation/{slug}` |
| `/demo-admin` | Read-only panel demo |
| `/demo/{theme}` | Live theme preview, framed by the landing page |

`/extensions` and `/documentation` are named that way on purpose: the web server
denies `/plugins/` and `/docs/` wholesale (they are private directories), so a
public page can never live there.

**Fortress is download-only.** Nothing in the public site offers to publish
content, sign up or connect an account: you download the archive, install it on
your own server, and that installation is yours. Themes and plugins are the
commercial surface — designed and sold by 213, then installed by you.

## Plugins

Two examples are included and disabled by default:

- `seo-pro` — social metadata, default share image, optional organization
  JSON-LD, and an admin settings page.
- `contact-form` — CSRF-protected, rate-limited contact form with a database
  inbox in the admin panel.

Enable them in **Admin → Plugins**, where a card shows at a glance whether a
plugin is **Actif** (accent badge and rule) or **Inactif**.

### Installing a plugin

Same screen, top card: drop a ZIP and press **Installer**. The archive contains
one folder with `plugin.json` and its entry file — the layout of the folder it
becomes. The installer:

- accepts `.zip` only, 10 MB maximum, and reads it with the bundled reader (no
  `ext-zip` needed);
- refuses absolute paths, `..`, backslashes, refused extensions (`.phtml`,
  `.phar`, `.htaccess`…) and archives with too many entries or an absurd
  uncompressed size;
- requires a valid manifest — `name`, `version`, `entry`, `class`, `title`, the
  entry file present in the archive, PHP and CMS constraints satisfied;
- **never overwrites** an existing plugin, and installs the new one **disabled**:
  the code is on disk, nothing is loaded until you click Activer;
- writes an `plugin.installed` audit entry with the version and file count.

A plugin is PHP code running with every privilege of the CMS. The installer is a
gate, not a sandbox: only install archives you wrote or have read. Turn the
feature off with `'plugin_upload' => false` in the `security` block of
`storage/config.php`; the panel then explains how to install from disk instead.

Read the full contract in [docs/PLUGIN-API.md](docs/PLUGIN-API.md).

```php
public function register(PluginApi $api): void
{
    $api->addFilter('content.render', fn (string $html) => $html . '<footer>…</footer>');
    $api->adminMenu('Settings', 'settings', fn (Request $r) => Response::html('…'));
}
```

Plugins are trusted PHP code, not sandboxed. Review source before enabling.

## REST API

Create a scoped key in **Admin → API keys**, then:

```bash
curl -H "Authorization: Bearer fortress_..." \
  https://example.com/api/v1/content?status=published
```

Endpoints: content (list/read/create/update/delete), media (list/upload/delete),
plugins and locales, plus a public health check. See
[docs/REST-API.md](docs/REST-API.md).

## AI engine

The engine is **off after installation**. Turn it on in **Settings → AI**:

1. Paste a key for OpenAI, Anthropic (Claude), DeepSeek or OpenRouter.
2. Pick a model (a sane default is pre-filled) and run **Test provider**.
3. Choose the automation mode — `manual` (default), `assist` or `auto`.

Then use **AI studio** to turn a brief into a draft, or the **AI** tab of the
content editor to improve, extend, outline, excerpt, optimise or translate the
article you are writing. Every generated draft is marked `ai_generated` and
stays a draft until you publish it.

Autopilot is capped by `ai_max_per_day` and `ai_autopilot_per_run`, consumes each
queued topic once, and is triggered by the token-gated `/cron/ai` endpoint.

Full reference: [docs/AI.md](docs/AI.md).

## AI transparency

Fortress is the first CMS that treats "was this written by a machine?" as
structured data instead of a footnote:

| Where | What is published |
| --- | --- |
| Article page | `✦ AI-assisted` badge in the metadata, plus a disclosure note in `full` mode |
| Footer | *"AI-assisted content on this site: 1 of 6 published items"* — or a plain "no AI content" statement |
| `/ai` | Generated disclosure page: counts, share, engine state, and an item-by-item register |
| JSON-LD | `additionalProperty: ai-assisted` + `usageInfo` pointing at `/ai` |
| `llms.txt` | `(AI-assisted)` next to the link, and an explicit disclosure line |
| `/llms/{slug}.md` | `- Origin: AI-assisted draft…` and `- AI disclosure:` |

Two settings control it: **AI disclosure** (`off` / `badge` / `full`, site-wide)
and, per item, two switches in the editor's **AI** tab — *AI draft* and *Show the
✦ AI mark on the article*. Any AI action in the editor turns both on
automatically. The second switch is a presentation choice: hiding the badge on a
single article never removes it from the `/ai` register, so disclosure cannot be
switched off by layout.

## GDPR consent

Consent is first-party and self-contained:

- **Banner** with *Accept all*, *Essential only* and *Customise* (per-category
  switches). The two main buttons are real form posts, so consent works with
  JavaScript disabled; `assets/consent.js` upgrades it to a `fetch` call and a
  native `<dialog>`.
- **Signed cookie** (`fortress_consent`, HttpOnly, SameSite=Lax, 180 days) —
  HMAC-signed with the application key, unreadable and unforgeable from the
  browser, and invalidated automatically when you bump the policy version.
- **Proof of consent** in `consent_log`: timestamp, policy version, categories,
  action, pseudonymised IP (HMAC) and user agent. The admin card shows recorded
  decisions, accept-all vs essential-only, and the last decision.
- **Script gating for plugins** — emit
  `<script type="text/plain" data-consent="analytics">…</script>` and the script
  only executes once that category is granted. In PHP:
  `window.FortressConsent.allows('analytics')` for runtime checks.

Configure it in **Settings → Privacy & consent**: enable/disable, policy version,
privacy page slug, and which categories are offered.

## Download endpoint

The install you are running can package itself:

```text
/download                        → the download page (version, requirements, history)
/download/fortress-cms-1.5.1.zip → the archive itself (attachment); other names 404
```

The archive is built on demand by `Core\Release` (a hand-written ZIP writer, no
`ext-zip` required), cached in `storage/cache/release/`, rebuilt whenever a source
file changes, and **never contains runtime state**: `storage/` contributes its
`.htaccess` and the empty working directories only. Download is rate limited to
20 requests per hour per IP. `GET /download` never serves the file: it is a page,
so a crawler indexing it does not download 1.2 MB.

## Static landing export

The landing page can also ship without PHP at all — useful when the CMS lives
on one host and the marketing page on another, or when a shared host has no PHP
runtime. One command renders every locale and writes an upload-ready folder:

```bash
php tools/export-landing.php --domain=https://app.zigmoon.com --base=/Fortress
```

It produces `dist/landing-web/`: `index.html` in French at the root, `en/`,
`es/` and `de/`, the assets (CSS, JS, self-hosted fonts), the active
`theme.css`, the release archive the download buttons point at, a `404.html`,
an Apache `.htaccess` and a French `README-DEPLOIEMENT.md` with the upload
steps. All links are relative, so the folder works at the root of a domain or
in a sub-directory, and it opens straight from disk.

The live theme demos survive the trip: `/demo/{theme}` is pre-rendered into
`demo/{theme}-{locale}-{scheme}.html` (6 themes × 4 locales × light/dark), and
`showcase.js` frames those files when the shell carries `data-demo-static`.
Everything else is adapted on the way out: the navigation and footer link to
in-page sections instead of CMS routes, the consent banner and the admin links
are removed, and `/download` becomes the archive file next to the page. The CMS
itself is untouched — `dist/` is a build output and is git-ignored.

## LLMs.txt

Fortress CMS publishes a machine-readable view of the site, regenerated on every
request from published content only:

```text
/llms.txt                     index of pages and articles (default locale)
/llms-full.txt                full Markdown corpus
/llms/{en|fr|es|de}.txt       index per language
/llms/{slug}.md               one article as Markdown, in its own language
```

Article pages advertise their Markdown twin with
`<link rel="alternate" type="text/markdown">`, and `robots.txt` points crawlers
at the index. Disable the whole surface in **Settings → LLMs.txt** if you would
rather not publish it.

## Live studio

Enable **Settings → Live**, then open the **Live** tab of any article (or
`/admin/live`). The recorder captures video or audio in the browser, uploads it
in 4-second chunks to `storage/live/` (outside the web root) and streams it back
through PHP with `Range` support.

- Works over HTTPS or `localhost` — MediaRecorder requires a secure context.
- Caps: `live_max_minutes` (30) and `live_max_mb` (320), enforced server side.
  At the encoder's 1.2 Mbit/s + 128 kbit/s, a minute of video weighs ~10 MB, so
  the two defaults match (~300 MB for 30 min); the panel warns when they don't.
- Draft takes are private; published takes appear at `/live` and inside the
  linked article.

Full reference: [docs/LIVE.md](docs/LIVE.md).

## Local demo

```bash
php -S 127.0.0.1:8099 -t . tests/router.php
```

Open <http://127.0.0.1:8099>. The installer runs on the first request; keep
`127.0.0.1` (not a LAN IP) so the Live studio can access the camera.

### Resetting to a fresh install

Delete the runtime state and reload the site — the installer starts again:

```bash
rm -f storage/config.php storage/install.lock storage/app.db
rm -rf storage/uploads/* storage/live/* storage/sessions/* storage/logs/*
```

`storage/` is the only directory that holds state; everything else can be
replaced by uploading the release again.

## Development checks

```bash
# Syntax check every PHP file
find . -name '*.php' -print0 | xargs -0 -n1 php -l

# Serve locally with the bundled router
php -S 127.0.0.1:8099 -t . tests/router.php
```

The bundled router blocks `app/`, `storage/`, `plugins/`, `docs/`, `tests/` and
sensitive extensions, and sends unknown paths to `index.php`—the same behaviour
as the Apache rules.

## Design language

The interface is a Swiss-style system, not a theme on top of a framework:

- **Ground** — white `#fff` and soft grey `#f6f7f9` (administration), ink
  `#0b0d10` for text, one accent: LinkedIn-style tech blue `#0a66c2` for links,
  active state and the download action.
- **Grid** — square modules (`border-radius: 2px`) separated by 1px hairlines;
  page headers use a 2px ink rule. No gradients on content, no glass, no glow.
- **Type** — Space Grotesk for display, Inter for text, JetBrains Mono for
  labels, numbers and identifiers. Labels are uppercase mono with wide tracking;
  body copy stays short.
- **Visuals over text** — the landing page carries a 3D isometric mark, a live
  download card and three CSS mockups instead of paragraphs.
- **Motion** — 150 ms colour transitions, a headline rotator in the hero, and a
  real **3D cube** (canvas, perspective projection, per-face lighting, pointer
  rotation and drag) that replaces the flat mark as soon as it can render.
  `prefers-reduced-motion` freezes all of it.
- **Scrollbars** — slim, rounded and tinted on hover, on the public site, in the
  installer and in every back-office panel, table and dialog.
- **Fonts** — self-hosted in `assets/fonts/` (Space Grotesk, Inter, JetBrains
  Mono, 199 KB total), declared in `assets/fonts.css`. No Google Fonts, no CDN.

Design tokens live at the top of `assets/site.css` (public), `assets/admin.css`
(administration), `assets/landing.css` (landing) and `assets/setup.css`
(installer). Change `--accent` in the four files to rebrand.

## Documentation

The same files as the archive; the public reader is `/documentation` (one page
per chapter at `/documentation/{slug}`).

- [Deployment](docs/DEPLOYMENT.md) — install step by step, Apache, Nginx
- [Themes](docs/THEMES.md) — theme structure, tokens, tints, overrides
- [Media library](docs/MEDIA.md) — accepted types, 10 MB / 50 MB, serving
- [Security model](docs/SECURITY.md)
- [Plugin API](docs/PLUGIN-API.md)
- [REST API](docs/REST-API.md)
- [AI engine](docs/AI.md)
- [Live studio](docs/LIVE.md)

## Compliance surfaces

| Route | Purpose |
| --- | --- |
| `POST /consent` | Consent endpoint (form post or JSON), returns the granted categories |
| `GET /ai` | Generated AI transparency page (404 when disclosure is off) |
| `GET /security.txt` | Security contact + disclosure policy |
| `GET /llms.txt` | Machine-readable content index |

## Notes

- The site name, tagline, languages, theme, home page mode, upload limit, API
  rate limit and security toggles are managed from the admin settings.
- Advanced options (trusted proxies, session cookie name, HTTPS enforcement at
  the config level) live in `storage/config.php`.
- There is no email-based password reset by design. Keep a backup of
  `storage/config.php` and the database; the admin password can be updated with
  a CLI script if necessary.
- Licensing: refer to the `LICENSE` file at the repository root.
- Vendor: **Fortress CMS is published by 2.13 · zigmoon.** The credit appears in
  the public footer (`footer.publisher` in `app/lang/*.php`) and in every theme
  and plugin manifest; the reference deployment is
  `https://app.zigmoon.com/Fortress`.
