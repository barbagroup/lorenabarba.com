# AGENTS.md — working on lorenabarba.com

Operational guide for an AI agent (or human) continuing development and
maintenance of this project. For *installing* the theme, see `README.md`; for
the project's history and rationale, see `HISTORY.md`; for the design tokens,
see `DESIGN.md`. This file assumes you are editing and redeploying.

## What this is

The custom WordPress theme (`barba-2026`) and content-model plugin
(`mu-plugins/barba-core.php`) powering **https://lorenabarba.com**, the Barba
group research site. Rebuilt July 2026 to replace a 2012 agency theme.
Guiding principles: two-color design system, zero third-party requests on the
page, self-hosted libre fonts, no commercial dependencies, content model kept
out of the theme so it survives theme changes.

## Repository layout (this repo is the single source of truth)

```
barba-2026/        the theme (templates, style.css, js/, fonts/, template-parts/)
mu-plugins/        barba-core.php — publication/event/tweet CPTs, [pub]
                   shortcode, citation builder, Figshare API module, redirects
fields/            Secure Custom Fields field-group JSON (import via SCF → Tools)
tools/             build-import-packages.py — one-off legacy-data importers
docs/              REBUILD-PLAN.md and related planning docs
build.sh           builds dist/barba-2026.zip for upload
```

Edit files here, never in a separate working copy. There is intentionally only
one copy of the theme.

## Build & deploy

The theme and the mu-plugin deploy by **two different paths** — this trips
people up:

1. **Theme** — run `./build.sh` to produce `dist/barba-2026.zip` (it excludes
   `.DS_Store`; `.git` is a sibling of `barba-2026/`, never included). Upload
   via WordPress admin → Appearance → Themes → Add New → Upload Theme →
   "Replace active with uploaded."
2. **mu-plugin** — NOT in the theme zip. Deploy `mu-plugins/barba-core.php` by
   itself via the host's cPanel → File Manager → `public_html/wp-content/mu-plugins/`,
   uploading with "Overwrite" checked. (mu-plugins can't be installed through
   the WordPress plugin screen.)

After a theme change, **bump `Version:` in `barba-2026/style.css`**. WordPress
appends it as `?ver=` to the CSS/JS URLs, so bumping it cache-busts browsers;
forgetting to bump it is why an update sometimes "doesn't show."

`git` commits and pushes are done **by the user on their own machine**, never
from a sandbox — a sandbox sharing the repo's `.git` folder leaves stale
`*.lock` files (clear with `find .git -name '*.lock' -delete`).

## Verify before deploying

- PHP: parse every changed `.php` file. If no local PHP, use the Node
  `php-parser` package (`p.parseCode(fs.readFileSync(path))` with `php8: true`).
- JS: `node --check barba-2026/js/<file>.js`.
- Do these before handing the user a zip; errors in a live theme white-screen
  the site.

## Hosting & environment

- Host: AvaHost shared hosting, cPanel, PHP 8.3, MariaDB 10.6, Let's Encrypt
  SSL (AutoSSL), Force HTTPS on. Credentials are **not** in this repo.
- Domain registered at GoDaddy; GoDaddy holds DNS; the A record points at the
  AvaHost server. Registration and hosting are deliberately separate.
- Permalink structure: `/%category%/%postname%/` (fifteen years of inbound
  links depend on it — never change it).
- Media sizes: thumbnail 150×150 cropped, medium 285×600, large 1024.

## Conventions

- **Colors/type/spacing**: use the CSS custom properties from `DESIGN.md §7`
  (defined at the top of `style.css`). Never hard-code hex values.
- **No third-party requests**: fonts are self-hosted WOFF2 (Merriweather +
  Source Sans 3, SIL OFL) in `barba-2026/fonts/`; icons are inline SVG in
  `functions.php` (`barba_icon()`). The one exception is KaTeX, loaded from
  jsDelivr only on posts containing math — and it prefers a self-hosted copy
  automatically if `barba-2026/katex/` exists.
- **Custom fields**: this site uses **Secure Custom Fields** (the free
  WordPress.org fork), not ACF PRO. `get_field()` calls are compatible.
- Comments are **read-only** site-wide (archived history; `comments_open` is
  filtered to false). Don't re-enable without intent.

## Content model (in `mu-plugins/barba-core.php`)

- `publication` CPT + `[pub id=...]` shortcode; citation built by
  `barba_pub_citation()`. The publications archive derives its filter types
  from the data, so missing types can't error (the old site's fatal bug).
- `event` CPT drives the `/events/` timeline (`archive-event.php`). Meta keys:
  `event_date` (YYYY-MM-DD, used for sorting/year grouping, **required or the
  event won't show**), `date_display` (e.g. "Jan. 22–23"), `badge`
  (`milestone` | `canceled` | `postponed`, optional). Field group in
  `fields/event-field-group.json`.
- `tweet` CPT is the archived pre-2023 Twitter record; non-public, surfaces in
  the home feed as visitors page back in time.
- **Figshare**: posts in the `figshare` category with a `doi` field.
  `barba_figshare_record()` fetches V3 `/items` first and falls back to V2
  `/articles` (figshare migrated V2→V3 in Dec 2026); `barba_figshare_fetch()`
  normalizes either response shape. Stats (views/downloads) use the separate,
  unaffected Stats API. Results cached in transients (12 h fresh, 30 d stale
  fallback so an API outage never blanks a card).
- Old year-bracket URLs (`/publications/2003-2007/`, `/events/2011-2012/`,
  etc.) 301-redirect to year anchors; map is in `barba-core.php`.

## Open threads (as of Dec 2026)

- Backfill events for 2023–2026 (add via Events → Add New once the field group
  is imported).
- Optional: import the X personal-archive tweets (tooling in `tools/`), and
  self-host KaTeX by dropping a release into `barba-2026/katex/`.
- Post-Dec-14 2026: confirm the Figshare V3 response shape matches what
  `barba_figshare_fetch()` expects, especially the links/related-materials
  mapping (inferred from docs, not yet verified against live V3).
