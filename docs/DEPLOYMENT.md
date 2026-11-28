# Deployment

Fortress CMS targets ordinary shared hosting and small VPS instances: PHP 8.2+
(8.2 to 8.4 tested), PDO and a writable `storage/` directory. No Composer,
Node.js or build step is required.

## Requirements

- PHP 8.2 to 8.4 (8.3 recommended), 64-bit.
- One PDO driver: `pdo_sqlite` (recommended), `pdo_mysql` or `pdo_pgsql`.
- `openssl` and `fileinfo` (required), `mbstring` (recommended).
- Apache with `mod_rewrite` and `mod_headers`, or Nginx with PHP-FPM.
- HTTPS certificate (Let's Encrypt is fine).

### Choosing a database

| Engine | Driver | Prepare beforehand |
| --- | --- | --- |
| SQLite | `pdo_sqlite` | Nothing: `storage/app.db` is created by the installer |
| MySQL / MariaDB | `pdo_mysql` | A database and a user limited to it; port 3306 (or your own) |
| PostgreSQL | `pdo_pgsql` | A database and a role limited to it, on port 5432 by default |

```sql
-- PostgreSQL, before running the installer
CREATE DATABASE fortress_prod;
CREATE ROLE fortress LOGIN PASSWORD 'a long unique password';
GRANT ALL PRIVILEGES ON DATABASE fortress_prod TO fortress;
\c fortress_prod
GRANT ALL ON SCHEMA public TO fortress;
```

The installer tests the connection before writing `storage/config.php`, so a
wrong port or password fails on that screen with nothing to clean up. The
schema is generated natively for the engine you pick (`SERIAL`, `RETURNING id`
and `ILIKE` on PostgreSQL); there is no automatic data migration from one engine
to another — pick once, on a fresh install.

## Installation, step by step

The same shape as a WordPress install: upload, open, answer four screens, sign
in. Nothing is compiled and no dependency is fetched at install time — the
archive you downloaded is the application.

### 1. Unpack

Upload the contents of `fortress-cms-x.y.z.zip` to the web root
(`public_html/`, `www/`, `htdocs/`), or to a subfolder such as
`public_html/cms/`.

```text
public_html/
├── index.php          ← front controller
├── install.php        ← first-run installer
├── .htaccess
├── app/  assets/  plugins/  docs/  storage/
```

Do not upload the folder that contains those files (`public_html/fortress-cms/`
is wrong if you want the site at the domain root). No `RewriteBase` is needed
in a subfolder: the rules are relative and the base path is detected.

### 2. Set the one permission that matters

`storage/` is the only directory PHP writes to (config, database, sessions,
uploads, logs, cache):

```bash
chown -R www-data:www-data storage
chmod 750 storage storage/*/
```

On shared hosting use the file manager: `storage/` and its subfolders at `755`
(or `775` when the PHP user is not the owner). Never `777`, and never make it
reachable over HTTP — the bundled `.htaccess`, the built-in router and the Nginx
block below all deny it.

### 3. Open the site

Browse to `https://example.com/`. `index.php` redirects to `/install.php`
automatically. If you see a directory listing or a 403 instead, `mod_rewrite`
(or `AllowOverride`) is not enabled — see the Apache and Nginx sections below.

### 4. Answer the four screens

| Screen | What you do | Default |
| --- | --- | --- |
| Requirements | Nothing; PHP, PDO and `storage/` are checked for you | PHP 8.2+, `pdo_sqlite` |
| Database | Pick SQLite (no credentials) or fill in MySQL/PostgreSQL | SQLite in `storage/app.db` |
| Site | Name, tagline, languages, contact email | English, all four locales enabled |
| Administrator | Name, email, password (12 characters minimum) | Argon2id hash |

On success the installer writes and locks:

```text
storage/config.php      application key, database credentials, security options
storage/install.lock    installer lock with the config hash
storage/app.db          SQLite database (when SQLite is selected)
storage/uploads/        validated media
storage/sessions/       PHP sessions
storage/logs/           PHP error log
```

`install.php` then refuses to run again. To start over on a development copy,
delete `storage/config.php`, `storage/install.lock` and the database file.

### 5. Sign in and close the door

1. `/admin/login` with the account from step 4.
2. **Account → Two-factor**: enable TOTP, store the recovery codes.
3. **Settings → Security**: enable **Force HTTPS** once a certificate is in
   place, then confirm `http://` answers a `308` to `https://`.
4. Remove the `FORTRESS_SETUP_TOKEN` environment variable if you used one.

### 6. Replace the demo content and back up

The installer seeds three pages (About, Privacy, Welcome) and seven sample files
in the media library — four images, one PDF and two short videos, all generated
locally, so nothing is fetched from a third party. Edit or delete them, then set
your home page in **Content → Pages**.

Back up at least:

- `storage/app.db` (or a `mysqldump` / `pg_dump` of the database),
- `storage/config.php`,
- `storage/uploads/`,
- your theme and plugin customisations.

## Common install problems

**Directory listing or 403 instead of the installer** — `mod_rewrite` is off, or
`AllowOverride` does not include `FileInfo Options`. Enable both (see Apache).

**"storage is not writable"** — the PHP user is not the owner. On shared hosting
set `storage/` to `775`; on a VPS run the `chown`/`chmod` pair in step 2.

**500 after the database screen** — the SQLite file could not be created:
`storage/` must be writable *and* not on a read-only mount. For MySQL or
PostgreSQL, check that the database exists, that the server accepts TCP
connections on the chosen port and that the user may create tables.

**Login succeeds, then you are logged out immediately** — cookies are blocked,
or the site is reached through both `http://` and `https://`. Pick one host name
and scheme, then enable Force HTTPS.

**You want to start over** — on a copy only: delete `storage/config.php`,
`storage/install.lock` and `storage/app.db`, then reload the site.

## Permissions

```bash
chown -R www-data:www-data storage
chmod 750 storage storage/*/
chmod 640 storage/config.php storage/install.lock storage/app.db
chmod 640 storage/uploads/*
```

On shared hosting, use the hosting file manager to apply equivalent permissions.
`storage/` must never be reachable over HTTP; `.htaccess` files deny it on
Apache, and the Nginx block below does the same.

## Environment

- `FORTRESS_SETUP_TOKEN`: optional one-time token required by `install.php`
  (`https://example.com/install.php?token=...`). Remove it after installation.
- `FORTRESS_BASE_PATH`: optional subdirectory prefix when auto-detection is not
  suitable (for example `/cms`).

`security.admin_demo` in `storage/config.php` controls the public read-only tour
of the panel at `/demo-admin`. It is on by default and safe to leave on: it runs
on its own database with fictional content, refuses every non-GET request and
opens the SQLite connection read-only. To remove the route entirely:

```php
'security' => [
    'force_https' => true,
    'admin_demo' => false,
],
```

The database password and application key live in `storage/config.php`. Keep
that file out of version control and backups that are not encrypted.

## Apache

The bundled `.htaccess` handles rewrites, denies `app/`, `storage/`, `plugins/`,
`docs/` and `tests/`, blocks dotfiles and sensitive extensions, and adds baseline
headers. `AllowOverride All` (or at least `FileInfo Options`) must be enabled.

If you use a subdirectory, no `RewriteBase` is required; rules are relative.

## Nginx + PHP-FPM

```nginx
server {
    listen 443 ssl http2;
    server_name example.com;
    root /var/www/micro-cms;
    index index.php;

    client_max_body_size 104m;
    fastcgi_hide_header X-Powered-By;

    location ~ ^/(app|storage|plugins|docs|tests)/ {
        deny all;
        return 404;
    }

    location ~ /\.(?!well-known) {
        deny all;
        return 404;
    }

    location ~* \.(?:md|json|lock|log|sql|db|sqlite|ini|dist|bak|sh|yml|yaml|neon)$ {
        deny all;
        return 404;
    }

    location ^~ /.well-known/ {
        try_files $uri /index.php?$query_string;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        try_files $uri =404;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param HTTPS on;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
}
```

The `xml` extension is intentionally not denied by Nginx: `sitemap.xml` is
generated by PHP, not a physical file. The `/.well-known/` exception must appear
before the dotfile deny rule or `security.txt` will be inaccessible.

`client_max_body_size` must stay above the media limits (50 MB for video) or an
upload is cut off by Nginx before PHP sees it — the panel would report a generic
failure instead of "maximum size: 50 MB". Public pages live at `/extensions` and
`/documentation`, never under `plugins/` or `docs/`, precisely because those two
directories are denied above.

`allow_url_fopen` is disabled in the bundled `.user.ini` as a hardening measure.
Re-enable it only if a trusted plugin needs to fetch remote resources over HTTP.

## HTTPS

1. Install a certificate.
2. Visit **Settings → Security** and enable **Force HTTPS**.
3. Confirm that the site redirects `http://` to `https://` with a `308`.
4. Check that HSTS is present on HTTPS responses.

Do not enable force HTTPS until TLS actually works, or you will lock yourself
out of the panel.

## Backups

Back up at least:

- `storage/app.db` (or a `mysqldump` / `pg_dump` of the database),
- `storage/config.php`,
- `storage/uploads/` (if you store media),
- your theme and plugin customisations.

SQLite supports hot backups with the `.backup` command or by copying the
database together with its `-wal` and `-shm` files while the site is idle.

## Updates

1. Back up the database and config.
2. Replace `app/`, `assets/`, `docs/`, `index.php`, `install.php`, `.htaccess`
   and `.user.ini`.
3. Never overwrite `storage/`, `plugins/` or custom themes.
4. Reload PHP-FPM / opcache.
5. Check `/health`, the audit log and the admin dashboard.

A new release may add migrations; run the installer only on a copy, or apply the
documented migrations. Do not delete `storage/install.lock` on a production site.

## Operations

- Session garbage collection uses PHP defaults; ensure the `storage/sessions`
  directory is writable.
- The rate-limit table is pruned automatically at random.
- Audit rows can be archived with SQL:
  `DELETE FROM audit_log WHERE at < '2025-01-01T00:00:00Z';`
- Monitor `storage/logs/php-error.log` and the web server error log.
- Keep `storage/config.php` readable only by the PHP user.

### Scheduled tasks (AI autopilot, scheduled publishing, live purge)

`/cron/ai` is the single maintenance endpoint. It is token-gated; the token is
created during installation and visible in **Settings → AI**.

```cron
# hourly
0 * * * * curl -fsS "https://example.com/cron/ai?token=YOUR_TOKEN" >/dev/null 2>&1
```

- Also accepts `POST` with an `X-AI-Token` header.
- Returns JSON: created drafts, published items, purged recordings, errors.
- Does nothing when `ai_automation` is `manual` (the default), except scheduled
  publishing and retention cleanup.
- If you cannot schedule jobs, run it manually whenever you need scheduled
  content to go live.

### AI engine prerequisites

- `php-curl` is strongly recommended; the stream fallback needs
  `allow_url_fopen = On`, which `.user.ini` disables on purpose.
- Outbound HTTPS (443) to `api.openai.com`, `api.anthropic.com`,
  `api.deepseek.com` or `openrouter.ai` must be allowed by the host firewall.
- Nothing else in the CMS makes outbound requests.

### Live studio and upload limits

`.user.ini` raises the PHP limits needed by the chunked recorder and by the media
library:

```ini
upload_max_filesize = 100M
post_max_size = 104M
max_execution_time = 120
```

Those are the *transport* limits. The application enforces its own, smaller ones
in **Settings → Media**: 10 MB for images and PDFs, 50 MB for MP4/WebM, with
hard ceilings in `Media::LIMITS` so a tampered setting cannot exceed them. If PHP
is configured below these values, an oversized file is rejected by PHP with a
generic error instead of the application's message — keep PHP above 50 MB.
Details: [MEDIA.md](MEDIA.md).

- On Apache with `mod_php`, `.user.ini` is ignored: replicate the values in
  `php.ini` or a `<IfModule mod_php>` block.
- On Nginx + PHP-FPM, set `client_max_body_size 104m;` and disable buffering for
  recordings if seeking stutters:

```nginx
location ~ ^/live/media/ {
    proxy_pass http://php-fpm;
    proxy_buffering off;
}
```

- `storage/live/` must be writable by the PHP user and must never be exposed by
  the web server. The bundled `.htaccess` and router both block `storage/`.

## Troubleshooting

**Redirect loop after enabling Force HTTPS** — your proxy terminates TLS and the
application does not know it. Add the proxy IP to `trusted_proxies` in
`storage/config.php` and ensure it sends `X-Forwarded-Proto: https`.

**Installer says storage is not writable** — fix ownership/permissions on
`storage/` and its subdirectories.

**Blank page** — check `storage/logs/php-error.log`; enable `debug` only
temporarily and never on a public site.

**Login works but the dashboard logs out immediately** — cookies must be
enabled; check the session path and that the site is served from the same host
and scheme.
