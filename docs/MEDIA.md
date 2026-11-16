# Media library

Everything visual on a Fortress CMS site goes through one library: images,
documents and video, stored in `storage/uploads/`, served by PHP, described by
a row in the `media` table. No CDN, no external image service, no third-party
transformation URL.

## Accepted types

| Kind | MIME types | Extensions | Limit |
| --- | --- | --- | --- |
| Image | `image/jpeg`, `image/png`, `image/webp`, `image/gif` | `.jpg` `.png` `.webp` `.gif` | **10 MB** |
| Document | `application/pdf` | `.pdf` | **10 MB** |
| Video | `video/mp4`, `video/webm` | `.mp4` `.webm` | **50 MB** |

The type is decided by sniffing the file (`finfo`), never by the extension or by
the `Content-Type` the browser sent. A renamed executable is rejected with
`415 Unsupported Media Type`.

SVG is deliberately **not** accepted: an SVG is a document that can carry
scripts and remote references, and serving one from the same origin as the panel
is an XSS vector. Use PNG or WebP for logos.

## Limits

| Setting | Range | Default | Applies to |
| --- | --- | --- | --- |
| `upload_max_mb` | 1 – 10 | 10 | Images and documents |
| `video_max_mb` | 8 – 50 | 50 | Video |

Both are set in **Settings → Media**. The ceilings (10 and 50 MB) are hard-coded
in `Media::LIMITS`: raising the setting above the ceiling has no effect, so a
tampered setting cannot fill the disk. The PHP layer is configured above these
values in `.user.ini` (`upload_max_filesize = 100M`, `post_max_size = 104M`), so
the application, not PHP, is what rejects an oversized file — and the message is
the application's own.

The panel also checks the size in the browser, before the upload starts, and
names the limit that applies to the selected file.

## Why the limits are small

The library is not a DAM. 10 MB is roughly a 6000 px JPEG, which is far more
than any page needs; 50 MB covers a one-minute 1080p video at a reasonable
bitrate. The panel says so, in one line, next to the picker:

> **Compress before uploading:** a 4000 px photo does not need more than
> 1600 px, and an MP4 should stay H.264 at a moderate bitrate.

Small files mean fast pages, cheap backups, and an upload that still works on a
shared host with a 128 MB memory limit.

## Upload pipeline

1. `POST /admin/media/upload` with `multipart/form-data` and a CSRF token.
2. `Media::upload()` checks the PHP error code, the temporary file
   (`is_uploaded_file`), the sniffed MIME type, the size against the limit of
   the kind, and — for images — `getimagesize()`, with dimensions capped at
   20000 px.
3. The file is stored as `YYYYMMDD-<20 hex>.<ext>` in `storage/uploads/`, mode
   `0640`; the directory is `0750`. The original name is kept in the database
   only, for display.
4. A `media` row is inserted (size, width, height, empty alt, uploader), then
   `Audit::log('media.uploaded')` and the `media.uploaded` action fire, so a
   plugin can react.

Failures return `413` (too large), `415` (wrong or corrupt type) or `422`
(invalid upload), with a translated message shown above the library.

## Serving

Public URL: `/media/{id}/{filename}`.

- The filename in the URL must match the stored name (`hash_equals`), otherwise
  `404`. Guessing an id alone is not enough.
- The resolved path is checked to stay inside `storage/uploads/` after
  `realpath()`, so no traversal reaches another directory.
- Images and PDFs are sent whole, with `ETag`/`Last-Modified` and a one-day
  cache; a PDF is sent as an attachment, an image inline.
- Video is sent with **HTTP Range** support (`206 Partial Content`, `416 Range
  Not Satisfiable`), which is what makes seeking work without downloading the
  whole file.
- Every response carries `Cross-Origin-Resource-Policy: cross-origin` and
  `X-Content-Type-Options: nosniff`.

There are no derived files: no thumbnails, no resized variants, no sidecar
metadata. What you upload is what is served, which keeps backups and deletions
trivially consistent.

## Alt text and tags

Each file carries a description (up to 500 characters) edited inline in the
library and used as the `alt` attribute wherever the file is displayed. The
library falls back to the original file name when the description is empty, so
an image is never announced as an empty string to a screen reader.

Decorative images should be marked by leaving the description empty **and**
setting `alt=""` in the template; the editor writes the description for images
that carry meaning.

## Deleting

Deletion removes the row, the file on disk, and any `featured_image` reference
in `content` (set to `NULL`), then writes an audit entry. A deleted file never
leaves a dangling reference behind, and the confirmation dialog says exactly
that before you click.

## The demo set

Seven files ship with the CMS in `assets/demo/`: four images (JPEG, PNG, WebP,
GIF), one PDF and two videos (MP4, WebM). A fresh installation copies them into
`storage/uploads/` and registers them, so the library is never empty on the
first login. The public panel demo (`/demo-admin`) shows the same set read-only
from `/demo-media/{id}/{name}`; nothing there touches the visitor's own uploads.

To regenerate the set:

```bash
php tools/build-demo-media.php
```

The script needs GD and `ffmpeg`; it draws the images and encodes the videos in
monochrome, so the demo library matches the product's design.
