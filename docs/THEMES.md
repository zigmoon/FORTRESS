# Themes

A Fortress CMS theme is a folder with two files. There is no build step, no
package manager and no cache to clear: drop the folder in, select it in the
panel, the public site changes.

```
app/themes/<name>/
├── theme.json       metadata (required)
├── theme.css        stylesheet (required)
├── theme.js         optional behaviour
└── views/           optional template overrides
```

## `theme.json`

```json
{
  "name": "photo",
  "title": "Photo",
  "version": "1.5.0",
  "author": "2.13 · zigmoon",
  "description": "A gallery-first theme: full-frame images, mono captions, almost no chrome.",
  "scheme": "dark"
}
```

| Field | Required | Meaning |
| --- | --- | --- |
| `name` | yes | Folder name. Used in the settings and in `<body data-theme>`. |
| `title` | yes | Human label shown in **Settings → Appearance**. |
| `version` | no | Free-form; shown in the panel. Default `1.0.0`. |
| `author` | no | Free-form; shown in the panel. |
| `description` | no | One sentence, shown under the theme card. |
| `scheme` | no | `light` (default) or `dark`. Sets the initial colour scheme. |

A folder without a readable `theme.json` is ignored, and the built-in `aurora`
theme is used as fallback — a broken theme never takes the site down.

## `theme.css`

Served at `/theme.css` after the core stylesheet, so a theme only overrides what
it wants to change. Everything else keeps working.

```css
:root {
    --radius: 2px;
    --font-sans: "Inter", system-ui, sans-serif;
}
.site-header { border-bottom: 1px solid var(--line); }
```

The design tokens available to a theme are declared in `assets/site.css`:
`--bg`, `--bg-soft`, `--surface`, `--ink`, `--ink-2`, `--dim`, `--line`,
`--accent`, `--accent-dark`, `--accent-soft`, `--accent-line`, `--radius`, and
the three font stacks `--sans`, `--display`, `--mono`. Override the tokens
rather than the components: a theme that only changes tokens keeps every page —
including the pages added by a future version — coherent.

## Tints

The tint is separate from the theme, so one theme works in four colours:

| Tint | Hex | Intent |
| --- | --- | --- |
| `azure` | `#0a66ff` | Default, institutional |
| `ink` | `#0b0d10` | Strictly monochrome |
| `emerald` | `#00a06b` | Editorial, calm |
| `violet` | `#6a3cff` | Creative |

The tint is stored in the `theme_tint` setting and exposed to templates as
`--accent`, `--accent-dark` and `--accent-soft`. A theme may ignore it (Photo
does), but must not hard-code a colour where the tint is expected.

## Template overrides

Any core template can be replaced by a file of the same relative path under
`views/`:

```
app/themes/studio/views/site/post.php   →  replaces app/views/site/post.php
```

`Theme::resolve()` accepts only `[A-Za-z0-9_/-]` with no `..`, so a template name
cannot climb out of the theme folder. Everything not overridden still comes from
the core, which is what keeps a theme small and upgrades safe.

## `theme.js`

Optional, served at `/theme.js` with `X-Content-Type-Options: nosniff`. It runs
on public pages only; the panel never loads theme JavaScript. Inline scripts on
public pages need the per-request CSP nonce, so a theme that must inject markup
should ship it in the template instead.

## Creating a theme

1. Copy `app/themes/aurora` to `app/themes/<your-name>`.
2. Edit `theme.json` — change `name` to the folder name.
3. Edit `theme.css`; start with tokens, then components.
4. Select it in **Settings → Appearance** and check the four pages that matter:
   home, blog index, one article, search results.
5. Check mobile at 380 px, and the dark scheme if you set `scheme: dark`.

Renaming a theme does not break a site: add an entry to `Theme::ALIASES`
(`app/Core/Theme.php`) so a stored name keeps resolving to the new folder. The
`midnight → photo` alias is the shipped example.

## What a theme cannot do

- It cannot execute PHP outside the template system: `app/` is denied by the
  web server for direct requests.
- It cannot add database tables, routes or settings. That is a plugin's job
  (see `PLUGIN-API.md`); themes are presentation only.
- It cannot load remote fonts, scripts or CSS: the Content-Security-Policy of
  public pages allows same-origin resources only. Ship the font files in the
  theme folder if you need a specific typeface.
- It cannot be uploaded from the panel. Themes are files on disk, installed the
  same way as the CMS itself — deliberately, so a compromised admin session
  cannot turn into code execution. Plugins are the only thing the panel accepts,
  and they arrive disabled (see `PLUGIN-API.md`).
