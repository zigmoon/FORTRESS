# REST API v1

The API is versioned under `/api/v1`. It returns JSON, uses Bearer API keys and
never exposes admin operations. Rate limits apply per key.

## Authentication

Create a key in **Admin → API keys**. The plain key is shown once; only its
SHA-256 hash is stored.

```bash
curl -H "Authorization: Bearer fortress_..." \
  https://example.com/api/v1/content
```

### Scopes

| Scope | Grants |
| --- | --- |
| `content:read` | Read content. Without `content:write`, only published content is visible. |
| `content:write` | Create, update and delete content, and read drafts. |
| `media:read` | List media. |
| `media:write` | Upload and delete media. |
| `plugins:read` | List enabled plugins and registered hooks. |

Keys can expire (30, 90 or 365 days) and can be revoked immediately. Revoked or
expired keys receive `401`.

## Rate limiting

Default: 120 requests per minute per key. Change it in **Settings → API**.
Exceeding the limit returns `429` with `Retry-After` and this body:

```json
{"error":{"code":"too_many_requests","message":"API rate limit exceeded."}}
```

## Errors

```json
{
  "error": {
    "code": "validation_failed",
    "message": "Human readable detail"
  }
}
```

| Status | Meaning |
| --- | --- |
| 400 | Malformed JSON or missing body |
| 401 | Missing, invalid, expired or revoked key |
| 403 | Missing scope |
| 404 | Resource not found (or draft without `content:write`) |
| 415 | Unsupported upload type |
| 422 | Validation failure |
| 429 | Rate limit exceeded |
| 500 | Unexpected server error |

## Endpoints

### Public

`GET /api/v1/health`

```json
{"ok":true,"name":"Fortress CMS API","version":"1.0.0","php":"8.3.12",
 "database":"up","locales":["en","fr","es","de"],"time":"2026-01-01T10:00:00Z"}
```

`GET /api/v1/locales`

```json
{"data":[{"code":"en","name":"English","native":"English","default":true}]}
```

### Machine-readable content (LLMs.txt)

Not part of the JSON API, but a documented public surface for AI crawlers:

| Route | Content |
| --- | --- |
| `GET /llms.txt` | Index of published pages and articles, default locale |
| `GET /llms-full.txt` | Full Markdown corpus of the default locale |
| `GET /llms/{locale}.txt` | Index for `en`, `fr`, `es` or `de` |
| `GET /llms/{slug}.md` | One article as Markdown, in the language of that slug |

Served as `text/plain` (or `text/markdown`), `Cache-Control: public, max-age=600`,
and advertised in the HTML with
`<link rel="alternate" type="text/markdown" href="/llms/{slug}.md">`.
Only published content is exposed. Toggle the whole surface in
**Settings → LLMs.txt**.

### Live media

Published recordings are public without a key:

- `GET /live` — index of published takes
- `GET /live/{id}` — player page
- `GET /live/media/{id}` — the stream itself, with HTTP range support

Draft takes require an authenticated administrator session, not an API key.

### Content

`GET /api/v1/content`

Query parameters:

- `page` (default 1)
- `per_page` (default 10, maximum 50)
- `type`: `page` or `post`
- `status`: `draft` or `published` (requires `content:write` to read drafts)
- `locale`: `en`, `fr`, `es`, `de`
- `q`: search in title, excerpt and body

```json
{
  "data": [
    {
      "id": 12,
      "type": "post",
      "status": "published",
      "published_at": "2026-01-01T09:00:00Z",
      "translations": {
        "en": {"title": "Hello", "slug": "hello", "excerpt": "…"},
        "fr": {"title": "Bonjour", "slug": "bonjour", "excerpt": "…"}
      }
    }
  ],
  "meta": {"page": 1, "per_page": 10, "total": 1, "pages": 1}
}
```

`GET /api/v1/content/{id}`

Returns the full content object, including `body_md` and rendered `body_html`
for every translation.

`POST /api/v1/content`

```json
{
  "type": "post",
  "status": "published",
  "published_at": "2026-02-01T08:00:00Z",
  "in_menu": false,
  "menu_order": 0,
  "is_home": false,
  "featured_image": null,
  "translations": {
    "en": {
      "title": "Release notes",
      "slug": "release-notes",
      "excerpt": "What changed.",
      "body_md": "# Release notes\n\n- Faster install\n- New hooks",
      "seo_title": "Release notes",
      "seo_description": "What changed in this release."
    },
    "fr": {
      "title": "Notes de version",
      "slug": "notes-de-version",
      "body_md": "# Notes de version\n\n- Installation plus rapide"
    }
  }
}
```

- `translations` may also be an array of objects containing a `locale` field.
- The default language translation is mandatory.
- `slug` is generated from the title when omitted.
- Slugs must be unique per locale and cannot use reserved paths.
- `body` is accepted as an alias for `body_md`.
- Raw HTML is escaped; Markdown is rendered by the CMS.

`PATCH /api/v1/content/{id}`

Send a complete replacement of the fields you want to change. Translations are
replaced as a set: include every locale that must remain.

`DELETE /api/v1/content/{id}`

Returns `204` on success.

### Media

`GET /api/v1/media?page=1`

```json
{
  "data": [{"id":4,"filename":"20260101-ab12.png","mime":"image/png",
            "size":2048,"width":640,"height":480,"alt":"Diagram",
            "url":"https://example.com/media/4/20260101-ab12.png"}],
  "meta": {"page":1,"total":1,"pages":1}
}
```

`POST /api/v1/media` — `multipart/form-data` with a `file` field.

Allowed: JPEG, PNG, WebP, GIF, PDF. Maximum size is configured in settings
(5 MB by default, 20 MB hard cap). Files are validated by MIME type and stored
outside the web root.

`DELETE /api/v1/media/{id}`

Returns `204`. Content that referenced the file loses its featured image.

### Plugins

`GET /api/v1/plugins` (scope `plugins:read`)

Returns enabled plugins with their version, capabilities and requirements, plus
the registered hooks and CMS/PHP versions. Plugin settings are **not** exposed.

## CORS

Cross-origin access is disabled by default. Add exact origins in
**Settings → API → Allowed CORS origins**. No wildcard and no credentials are
used; send the key in the `Authorization` header.

## Best practices

- Use one key per integration and the smallest scope set.
- Rotate keys periodically and revoke them immediately after a leak.
- Always use HTTPS; keys are bearer credentials.
- Treat `422` details as user-facing validation messages.
- Paginate list endpoints; `per_page` is capped at 50.
