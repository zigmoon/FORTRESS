# Live studio (video & podcasts)

The Live studio records video or audio **inside the browser** and attaches the
take to an article. It is disabled by default and enabled from
**Settings → Live**.

## Requirements

- A secure context: `https://` or `http://localhost` (`127.0.0.1` is accepted by
  Chrome and Edge). MediaRecorder is blocked on plain HTTP origins.
- A browser with `MediaRecorder` support (Chrome, Edge, Firefox, Safari 14.1+).
- Browser permission for the camera and/or microphone. Fortress CMS sends
  `Permissions-Policy: camera=(self), microphone=(self)` on admin pages only;
  public pages keep `camera=(), microphone=()`.
- Writable `storage/live/` directory (created automatically, mode `0750`).

## Enabling

**Settings → Live** exposes:

| Setting | Default | Meaning |
| --- | --- | --- |
| `live_enabled` | off | Master switch; hides `/live`, the studio and the editor tab |
| `live_video` | on | Allow camera takes |
| `live_audio` | on | Allow podcast takes |
| `live_max_minutes` | 30 | Client-side auto-stop (1–120) |
| `live_max_mb` | 320 | Hard server-side size cap (8–512) |
| `live_retention_days` | 0 | Purge drafts older than N days (0 = never) |

### Sizing the two caps

The encoder writes **1.2 Mbit/s video + 128 kbit/s audio**, i.e. ≈ 10 MB per
minute of video (≈ 1 MB/min for a podcast). The two defaults are therefore
coherent: 30 min × 10 MB ≈ 300 MB, just under the 320 MB cap.

If the size cap is lower than what the duration needs, the server aborts the
take when `live_max_mb` is reached — well before the clock. The studio page
prints the limit that will actually apply, and **Settings → Live** shows an
error on the two fields when they disagree. Rule of thumb:
`live_max_mb ≥ live_max_minutes × 10`.

## Capture pipeline

1. `POST /admin/live/start` (JSON) creates a `live_sessions` row and an empty
   file with a random name in `storage/live/`.
2. The browser records with `MediaRecorder` and a 4-second timeslice. Every blob
   is uploaded immediately to `POST /admin/live/{id}/chunk` as
   `application/octet-stream`, with `X-CSRF-Token` and `X-Media-Type` headers.
   Chunks are appended atomically (`FILE_APPEND | LOCK_EX`) and the size counter
   is updated in SQL.
3. A single upload queue keeps the requests serialised, so a slow connection
   never reorders the media.
4. `POST /admin/live/{id}/finish` stores the duration and moves the session to
   `draft` or `published`.

Because the body is raw binary, the chunk endpoint validates the CSRF token from
the `X-CSRF-Token` header rather than from a form field.

## Playback

Recordings live **outside the web root** and are streamed by PHP:

- `/live/media/{id}` and `/live/media/{id}/{filename}`.
- `Accept-Ranges: bytes`, `206 Partial Content` and `416 Range Not Satisfiable`
  are implemented, which is what `<video>`/`<audio>` need to seek.
- Drafts are only visible to signed-in administrators; published takes are
  public and listed at `/live`.
- Served with `X-Content-Type-Options: nosniff`, `Content-Disposition: inline`
  and the validated MIME type (`video/webm`, `audio/webm`, `audio/mp4`...).

Public pages: `/live` (index) and `/live/{id}` (player, plus the linked article
and its Live sessions). Article pages embed any published session attached to
them.

## In the editor

The article editor has three side tabs — **Publishing**, **AI**, **Live**. The
Live tab contains the recorder itself, so a podcast or a video take can be
captured while writing, with no separate upload step. The tab also lists the
captures already attached to that article.

## Limits and abuse control

- Per-chunk limit: 8 MB; per-session limit: `live_max_mb`.
- Only `authenticated` users with the `author` role or above can start a take.
- Duration and size caps are enforced even if the client lies.
- Every action (`live.started`, `live.saved`, `live.published`, `live.deleted`,
  `live.status`) is written to the audit log.
- Empty takes (< 512 bytes) are deleted automatically.
- A tab closed mid-take leaves a session in `recording`; `/cron/ai` deletes
  those after 24 hours, whatever the retention setting.
- `live_retention_days` purges drafts during `/cron/ai`.

## Hooks

| Hook | Type | Arguments |
| --- | --- | --- |
| `live.saved` | action | `array $session` |
| `live.published` | action | `array $session` |

Example — notify a podcast feed plugin:

```php
$api->addAction('live.published', static function (array $session): void {
    if ($session['kind'] === 'audio') {
        // regenerate feed.xml
    }
});
```

## Troubleshooting

| Symptom | Cause |
| --- | --- |
| "Recording requires HTTPS or localhost" | Opened over plain HTTP on a LAN IP |
| Nothing happens after *Start recording* | Camera/microphone permission denied or an embedded iframe without `allow="camera; microphone"` |
| `413` on a chunk | Chunk or session limit reached (`live_max_mb`) |
| `419` on a chunk | Expired session token: reload the page |
| Playback stalls on seek | Reverse proxy buffering the response; disable `proxy_buffering` for `/live/media/` |
