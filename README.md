# local_pwa — Moodle PWA (mobile app shell) plugin

Makes a Moodle site installable as a **progressive web app** on Android and
iOS: a browser install prompt, a standalone "app" view, offline caching of
static assets, and a home-screen icon that reflects your site branding.

Zero-DB local plugin (no tables, no upgrade steps) — drop it into
`local/pwa`, run the Moodle upgrade script (it self-registers on next visit),
and it works. Enabled by default.

## What it does

- **Web app manifest** served at `<site>/local/pwa/manifest.php` with the live
  site name, subpath-safe absolute URLs, `display: standalone`, and
  192 / 512 / maskable-512 icon entries.
- **Icons that track the site logo.** The manifest icons, the browser tab
  icon, and the iOS home-screen icon are sourced from the **Compact site
  logo** uploaded under *Site administration → Appearance → Logos and styles*
  (setting `core_admin/logocompact`). They are resized on the fly by the
  `logo.php` endpoint. When no logo is set, the logo is not a readable image
  (e.g. SVG), or the admin switch is off, the bundled plugin icons are used
  instead — so the icons always resolve.
- **Service worker** (`sw.js`, deployed at the web root) caching only
  Moodle's versioned static assets (CSS/JS/combo/images) with
  stale-while-revalidate. HTML pages, login, and any `token`/`sesskey`/
  signed-URL requests are never cached.
- **Head injection** via the core `before_standard_head_html_generation`
  output hook — fires for normal HTML pages only, never for AJAX/JSON.

## Requirements

- Moodle 4.3 or newer (modern output-hooks API). Tested on Moodle 5.2.
- PHP **GD** extension (for resizing the site logo). If GD is unavailable,
  the bundled icons are served instead.
- A secure (HTTPS) origin — required for service workers and PWA install.

## How the site logo is used

Only the **Compact site logo** is used for the app icon. Rationale:

| Site logo setting  | Filearea / shape        | Used for the PWA icon? |
|--------------------|-------------------------|------------------------|
| Compact site logo  | `logocompact`, ~square  | **Yes** — app icon, tab icon, iOS icon |
| Site logo (banner) | `logostrip`, wide       | No — not square |
| Favicon            | `favicon`, tiny         | No — too small to scale to 512 px |

Sizing behaviour of `logo.php`:

- `?size=192` and `?size=512` — the logo is fit into a square canvas
  aspect-preserving and centred, on a transparent background.
- `?size=512&maskable=1` — the logo is contained within the **80% central
  safe zone** and composited on a full-bleed background (the app theme colour
  when set, otherwise white), so Android can apply its own masking without
  clipping the logo.

How the logo file is located: the `core_admin/logocompact` setting stores the
file's **path** (e.g. `/ceq_hybrid_frame_128.png`), not a cmid. `logo.php`
parses that path and resolves the file by filearea + filename. In this
Moodle build the file lives under component **`core_admin`** (the plugin
segment of the setting name); some builds store it under `core`, so the
resolver tries `core_admin` first then `core`. A plain numeric cmid value is
also accepted, for robustness.

## Why `logo.php` and not a direct `pluginfile.php` link

The manifest and the icon `<link>` tags must be reachable **without a login
session** (the browser fetches the manifest and icons for any visitor,
including the install prompt on a logged-out login page). In Moodle 5.2,
`pluginfile.php` returns "the requested file could not be found" to
anonymous visitors for the `core/logocompact` filearea, so linking it
directly would break. `logo.php` streams the stored file itself (the same
bootstrap pattern `manifest.php` already uses), so the icons work
pre-authentication. The file is only read when served; nothing is copied or
written.

## Settings

Under *Site administration → Local plugins → PWA (mobile app shell)*:

| Setting                    | Default | Description |
|----------------------------|---------|-------------|
| Enable PWA                 | Yes     | Master switch for the manifest + head injection. |
| App name override          | (blank) | Name shown under the home-screen icon; blank = site short name. |
| Enable service worker      | Yes     | Toggle offline caching of static assets. |
| Theme color                | (blank) | Status-bar/splash hex colour; blank = `#00205b` (CityU blue). |
| Use the site logo as the app icon | Yes | Force the bundled icons instead of the uploaded compact logo. |

## File layout

```
local/pwa/
├── lib.php                  # plugin metadata hook (empty; zero-DB)
├── logo.php                 # public icon endpoint (?size=192|512 &maskable=1)
├── manifest.php             # public web app manifest endpoint
├── settings.php             # admin settings page (under Local plugins)
├── version.php              # release/version
├── sw.js                    # service worker source (copied to web root on deploy)
├── icon-192.png             # bundled fallback icon
├── icon-512.png             # bundled fallback icon
├── icon-512-maskable.png    # bundled fallback maskable icon
├── scripts/gen_icons.py     # regenerates the bundled icons
├── lang/en/local_pwa.php
├── classes/hook_listener.php
└── db/hooks.php             # output-hook registration
```

## Deployment (this project)

```bash
make pwa          # in dive-deploy/moodle-plugins/
```

This syncs `local/pwa` into the live instance, copies `sw.js` to the web
root, runs the Moodle upgrade, and purges caches. Verify with:

```bash
# manifest is valid JSON
curl -s https://<site>/local/pwa/manifest.php
# icons are served (PNG) even with no logo uploaded
curl -s -o /dev/null -w '%{http_code} %{content_type}\n' \
  https://<site>/local/pwa/logo.php?size=192
curl -s -o /dev/null -w '%{http_code} %{content_type}\n' \
  https://<site>/local/pwa/logo.php?size=512&maskable=1
# a normal page's <head> carries the manifest link (subpath-aware)
curl -s https://<site>/login/index.php | grep -o 'rel="manifest" href="[^"]*"'
```

To change the bundled fallback icons, edit `scripts/gen_icons.py` and run:

```bash
uv run --with pillow python3 scripts/gen_icons.py
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

GNU GPL v3 or later — see the licence header in each file.
