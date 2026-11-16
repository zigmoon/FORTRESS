# AI engine

Fortress CMS ships an optional AI layer that is **manual by default**. Nothing is
generated, scheduled or published unless an administrator enables the engine,
adds a provider key and chooses an automation mode.

## Providers

| Provider | Endpoint | Default model | Key page |
| --- | --- | --- | --- |
| OpenAI | `https://api.openai.com/v1` | `gpt-4o-mini` | platform.openai.com |
| Anthropic (Claude) | `https://api.anthropic.com/v1` | `claude-sonnet-4-5` | console.anthropic.com |
| DeepSeek | `https://api.deepseek.com/v1` | `deepseek-chat` | platform.deepseek.com |
| OpenRouter | `https://openrouter.ai/api/v1` | `openrouter/auto` | openrouter.ai |
| Mistral | `https://api.mistral.ai/v1` | `mistral-large-latest` | console.mistral.ai |

Any OpenAI-compatible gateway can be reached through OpenRouter, or by pointing
a custom base URL at the provider in `app/Core/Ai.php`. Mistral is listed
separately for one reason that matters under the GDPR: it keeps processing
inside the EU. Same transport, same code path.

### Keys are encrypted at rest

- Keys are stored per provider in the `settings` table as `ai_key_{provider}`.
- Values are encrypted with AES-256-GCM (`Crypto::encrypt()`, key derived from
  `app_key` in `storage/config.php` with HKDF-SHA256).
- `Ai::apiKey()` only returns values carrying the `enc.v1.` prefix, so a
  plaintext key pasted into the database is ignored instead of leaking.
- The admin settings form never echoes a stored key back; it only shows a
  "Connected" badge and a "remove" checkbox.
- Rotating `app_key` invalidates every stored key: re-enter them afterwards.

### Transport

cURL is used when available. Without cURL the engine falls back to PHP streams,
which requires `allow_url_fopen = On`. `.user.ini` sets it to `Off`, so install
`php-curl` for production. **Settings → AI** reports the detected transport.

## Modes

| Mode | Behaviour |
| --- | --- |
| `manual` (default) | WordPress/Drupal-like. The AI only answers explicit clicks. |
| `assist` | Same as manual, plus inline editor helpers and title suggestions. |
| `auto` | The autopilot cron may create and optionally publish drafts. |

The mode is stored in `ai_automation` and shown on the dashboard, in the editor
sidebar and in the AI studio.

## AI studio (`/admin/ai`)

- **Brief to draft** — topic, locale, target length, audience, tone, keywords.
  The model must answer with strict JSON (title, slug, excerpt, Markdown body,
  SEO title and description); the JSON is parsed and normalised server side, and
  an invalid answer is reported as an error instead of being saved.
- **Inline editor assistant** — from the AI tab of the content editor: improve,
  continue, outline, excerpt, SEO, five headline options, and translation into
  any other enabled locale. Results land in the editor fields and are never
  saved without a click.
- **Provider test** — one-token health check per provider.
- **Autopilot** — consumes one topic from the queue per run, then records the
  consumed topic in `ai_jobs.meta` so it is never reused.
- **Job log** — last runs with provider, model, latency, token usage and error.

Rate limits (per administrator, per hour) protect the endpoints:

| Endpoint | Limit |
| --- | --- |
| `/admin/ai/generate` | 20 / hour |
| `/admin/ai/assist` | 60 / hour |
| `/admin/ai/autopilot` | 6 / hour |

## Scheduling and publishing ahead of time

Two independent mechanisms:

1. **Editorial scheduling** — set a future `published_at` on a draft and tick
   *Publish automatically at that time*. The content stays invisible until the
   date passes; `Ai::publishScheduled()` flips `draft → published` when the cron
   runs. Public queries already filter on `published_at <= now`, so nothing
   leaks in the meantime.
2. **Autopilot** — `ai_automation = auto` plus a cron call creates drafts ahead
   of time (`ai_autopilot_lead_days`) and publishes them only when
   `ai_autopilot_publish` is enabled.

Caps: `ai_max_per_day` (default 5) and `ai_autopilot_per_run` (default 1).

## Cron

A token is generated during installation (`ai_cron_token`). The endpoint is
unauthenticated but token-gated and rate limited:

```bash
curl -fsS "https://example.com/cron/ai?token=YOUR_TOKEN"
```

```cron
0 * * * * curl -fsS "https://example.com/cron/ai?token=YOUR_TOKEN" >/dev/null 2>&1
```

`POST` is accepted too, so a scheduler that cannot put the token in the URL can
send it as `X-AI-Token`. Rotate the token from **Settings → AI** (or by editing
`ai_cron_token`) if it leaks; the endpoint refuses to run with an empty token.

`/cron/ai` also performs housekeeping: scheduled publishing and the purge of
expired live recordings.

## Hooks

| Hook | Type | Arguments |
| --- | --- | --- |
| `ai.brief` | filter | `array $brief` |
| `ai.article` | filter | `array $article`, `array $brief` |
| `ai.generated` | action | `array $article`, `array $meta` |
| `ai.assist` | filter | `string $text`, `string $action`, `array $payload` |

Example — force a house style on every generated article:

```php
$api->addFilter('ai.article', static function (array $article): array {
    $article['body_md'] .= "\n\n> Reviewed by the editorial team.";
    return $article;
});
```

## Operational notes

- **Budgets** — token usage is logged per job; prompts containing unpublished
  drafts are not stored in plain text, only the topic and metadata.
- **Privacy** — enabling a provider sends your brief (and, for translations,
  your Markdown) to that provider. Review their data policy before enabling
  `auto`.
- **Failures never break the CMS** — a provider error is returned as `502` with a
  readable message, logged in `ai_jobs`, and the draft you were editing is left
  untouched.
- Generated content is marked with `ai_generated = 1` so it can be audited or
  filtered in the front-end.
