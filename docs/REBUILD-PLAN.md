# lorenabarba.com — Rebuild Plan

**Status:** v0.1 draft, July 12, 2026
**Strategy:** Rebuild fresh on new hosting; port only content and the elements that carry value. The old site stays live and untouched until the new one passes verification, then the domain moves and the old site is archived and decommissioned.

---

## 1. Goals

- A new custom WordPress theme implementing DESIGN.md exactly: two-color discipline, Merriweather + Source Sans 3, hairline cards, square corners.
- Preserve the signature homepage experience: mixed masonry feed of news, blog posts, Figshare artifacts, and (deep in the past) archived tweets, with the static section cards sprinkled in.
- Preserve all content, permalinks, and the publications database.
- Preserve the comment history in documentary (read-only) form, without an active Disqus dependency.
- Keep the Figshare integration, rebuilt on the current v2 API with server-side caching.
- Cut the plugin count from 12 to ~4; remove every dead dependency (Twitter API, Typekit, icon fonts, browser-side LESS, jQuery 1.7.2).

**Non-goals:** redesigning the brand (DESIGN.md is the spec, not a starting point); migrating the old theme or database wholesale; keeping any Spruce Interactive/agency dependency.

---

## 2. Port / drop / replace decisions

| Element | Decision | Notes |
|---|---|---|
| Posts, pages, media | **Port** | WXR export + `wp-content/uploads` copy; not a DB clone (the 822 MB database is mostly bloat for 142 indexed documents). |
| Permalink structure `/%category%/%postname%/` | **Port exactly** | Years of inbound links (incl. the CFD Python post, ~2000 visits/mo) depend on it. RSS feed URLs also survive automatically. |
| `publication` CPT + 20 ACF fields | **Port, relocated** | Register the CPT and `[pub]` shortcode in a small **mu-plugin**, not the theme, so the publications database survives any future theme change. ACF field groups exported to JSON and loaded via ACF Local JSON. |
| ACF PRO | **Keep** | Repeater fields (authors, external links) require PRO; license already owned. |
| Figshare cards + single view | **Rebuild on API v2** | v1 (used by the theme) is retired and returns nothing — the live cards are already broken. See §5. |
| Tweet cards | **Convert to archive** | `wp_twitter` table → `tweet` CPT with original dates, so they surface as visitors page back in time. See §6. |
| Disqus comments | **Freeze as native WP comments** | Import history, close commenting (or reopen native comments later if desired). See §7. |
| Masonry + infinite scroll (jQuery plugins) | **Replace** | Modern layout + "load more" button. See §4. |
| Icon font (SS Symbolicons) + Typekit | **Replace** | Inline SVG icons; self-hosted Merriweather + Source Sans 3 (both SIL OFL). |
| LaTeX for WordPress | **Replace with KaTeX** | Audit which posts use LaTeX markup first; convert delimiters if needed. |
| Relevanssi | **Keep** | Index `post` + `publication`; rebuild index after import. |
| Akismet | **Keep only if comments reopen** | Not needed for a frozen archive. |
| UpdraftPlus | **Keep (or host backups)** | This time: remote storage destination + schedule, not manual-only. |
| Defender + Really Simple Security | **Drop both, pick one** (or neither) | Redundant pair; decide per new host's hardening. |
| LiteSpeed Cache | **Per host** | Only if the new host runs LiteSpeed; otherwise a simple page-cache plugin or host-level caching. |
| MonsterInsights | **Drop** | Not connected to any GA property; the theme's old `ga.js`/UA snippet is dead anyway. Decide analytics fresh (see §8). |
| Exclude Pages from Navigation, WP Anything Downloader | **Drop** | New theme controls its own nav; audit confirms downloader usage before dropping. |
| Old agency/user accounts | **Do not port** | Fresh install gets `labarba` admin + active group members only. |

---

## 3. Hosting and environment

Requirements the new host must meet, whoever it is:

- PHP 8.2+ (64-bit), memory limit ≥ 256M, upload/post size ≥ 32M
- MariaDB 10.6+ or MySQL 8, `utf8mb4` / `utf8mb4_unicode_520_ci`
- Free SSL (Let's Encrypt), auto-renewing
- SSH access with **WP-CLI** — this matters for the import scripts below
- A way to stage under a temporary URL (subdomain or hosts-file preview) before DNS cutover
- Daily automated backups (host-level or UpdraftPlus to remote storage)

**A caution on "AVA hosting":** there are two similarly named providers with very different reputations. The long-established **AvaHost** reviews reasonably well (cheap, SSH, cPanel); the newer **AVA.HOSTING (Webspace Hub)** has recent complaints about suspensions and overselling on LowEndTalk and Trustpilot. Confirm with your colleague exactly which company and plan they use, then verify the checklist above against that plan before paying for a year. The plan itself is host-agnostic; nothing below locks you in.

---

## 4. The new theme

A lean classic PHP theme (working name `barba-2026`): `style.css` compiled from the DESIGN.md tokens, `functions.php`, `header/footer/index/single/page/archive-publication/single-publication/404/search` templates. No page builders, no build step beyond optional Sass, no jQuery.

**Homepage grid.** Native CSS masonry ("grid lanes" / `item-flow`) shipped in Safari 26 but is still behind flags in Chrome and Firefox, so it cannot be the baseline yet. Approach:

1. Baseline: a small dependency-free JS column-balancer (~40 lines: distribute cards across 1–4 columns by height, columns collapse responsively), or vanilla Masonry.js (still maintained, no jQuery needed) if we prefer zero custom code.
2. Progressive enhancement: `@supports` block adopting native grid-lanes as browsers ship it, so the JS retires itself over time.
3. No-JS fallback: plain CSS grid (equal-height rows) — content fully accessible.

**"Load more" instead of infinite scroll.** A button that fetches the next page via the REST API and appends cards; the same URLs work as real paged archives (`/page/2/`) for SEO, accessibility, and back-button behavior. This is also what lets a patient visitor page all the way back into the tweet archive era.

**Static section cards** (Research, Publications, Code, Events, Blog, People): keep the current behavior — injected into page 1 of the feed at randomized positions (a quirk worth preserving) — but rendered with inline SVG icons in `--color-red` with the grey hover, per DESIGN.md §4.

**Typography and icons.** Self-host Merriweather (400, 700) and Source Sans 3 as WOFF2 with `font-display: swap`; delete Typekit, Google Fonts CDN, and all four icon-font families. Redraw the seven glyphs (atom, compose, calendar, people, grid, puzzle, document) plus GitHub as inline SVGs.

---

## 5. Figshare module (rebuilt)

Verified July 2026: `api.figshare.com/v1` is dead; **v2 works publicly, no authentication**, for article lookups.

Design, replacing the current per-pageview `file_get_contents` calls:

- A `figshare_article($doi_or_id)` function in the mu-plugin: resolves the stored DOI to a v2 article record (`GET /v2/articles/{id}`, or `GET /v2/articles?doi=...` when only the DOI is stored), returns description, files, links, and stats.
- Note the v1→v2 field changes: views/downloads now come from the stats endpoint (`stats.figshare.com`) or the article record's usage fields; the file objects use `download_url`/`name` keys directly.
- **Cache with WP transients, 12–24 h TTL, per article.** A miss or API failure serves the stale cached copy rather than an empty card, so Figshare downtime never blanks the homepage again.
- Cards keep the current anatomy: title, 45-word excerpt, Views / DLs figures, Altmetric donut (the embed.js still works, loaded deferred), category footer.
- Content model unchanged: posts in the `figshare` category with the ACF `doi` field. No re-entry of data needed.

Estimated size: under 150 lines including cache handling. Maintenance burden: near zero; v2 has been stable for years.

---

## 6. Tweet archive

The cache lives in a custom `wp_twitter` table (`status_time`, `tweet_id_str`, `tweet_text` with links already anchored, `username`). Migration:

1. Export the table on the old host: `wp db query "SELECT * FROM wp_twitter" --format=csv > tweets.csv` (or phpMyAdmin export).
2. On the new site, a one-time WP-CLI script creates a **`tweet` CPT** entry per row: post date = `status_time`, content = `tweet_text`, meta = tweet ID. Not public individually (`publicly_queryable => false`), excluded from search and RSS.
3. The home feed query interleaves `tweet` posts chronologically with regular posts (`post_type => ['post','tweet']`). Because all tweets predate 2023, they appear only once a visitor has loaded enough pages to reach that era — exactly the "documentary sediment" behavior you described.
4. Card treatment: the current tweet-card look, plus a small "archived" marker and the original date; the View link can point to the original status URL (may or may not resolve on today's X), and the Reply/Retweet/Like intents are dropped.

**Security note:** `api/twitter.php` contains hardcoded OAuth consumer and access tokens. They are presumably dead, but revoke them in the X developer portal if the account still exists, and never carry these files forward. Same for the Disqus secret key printed in the Comet report — rotate it.

---

## 7. Comments: freeze the history, drop Disqus

Goal: comments on old posts (especially [CFD Python: 12 steps to Navier-Stokes](https://lorenabarba.com/blog/cfd-python-12-steps-to-navier-stokes/)) remain readable forever, with no Disqus account, plan, or JavaScript.

**Step 0 — check the WP database first.** Older versions of the Disqus plugin synced comments back into `wp_comments`. On the old host: `wp comment count` / inspect `wp_comments` for the CFD Python post. If the history is already there, the WXR export in the migration carries it automatically and steps 1–2 vanish.

Otherwise:

1. **Export from Disqus** (free, no plan needed): Disqus Admin → Community → Export → gzipped XML emailed to the account address. Do this early; large exports can take days to arrive.
2. **Convert XML → WP comments.** A small script maps each Disqus thread to its WP post by URL and emits comments (author name, date, text, threading) — either directly via WP-CLI on the new site or as a WXR fragment for the standard importer. Anonymized email/IP fields are dropped.
3. **Freeze.** Site-wide: new-post comments off, existing comments displayed. Template shows "N archived comments" with the thread below, styled per DESIGN.md; no comment form (or a `mailto:` invitation instead).
4. Result: zero third-party requests, comments become part of the site's own content, indexed by Relevanssi and search engines.

If you ever want live discussion again, native WP comments + Akismet can be switched on per-post without disturbing the archive.

---

## 8. Remaining decisions (small)

- **Analytics:** the old UA snippet has been dead since 2023. Options: GA4, or a lighter open-source option (Plausible, Umami — self-hostable, cookie-free, better aligned with the group's open ethos), or nothing.
- **LaTeX:** confirm how many posts use `$latex ...$` markup; KaTeX auto-render handles standard delimiters, a one-time regex pass converts the plugin's syntax.
- **WP Anything Downloader:** grep post content for its shortcodes before dropping.
- **People/Research/Code pages:** port as-is initially; content refresh can follow the launch.

---

## 9. Migration runbook

### Phase A — Harvest from the old site (nothing changes on it)

1. Full UpdraftPlus backup (files + DB), downloaded locally — the insurance copy.
2. WXR export: Tools → Export → All content (posts, pages, publications, media references, native comments if present).
3. Copy `wp-content/uploads` (176 MB) via SFTP.
4. Export ACF field groups to JSON (ACF → Tools → Export).
5. Export `wp_twitter` table (§6).
6. Request Disqus XML export (§7) — start this first; it is the slowest to arrive.
7. Record: Akismet key (if keeping), Relevanssi settings, the exact permalink structure, date format `m.j.Y`, site title/tagline.

### Phase B — Build on the new host (temporary URL)

1. Fresh WordPress install; `utf8mb4` DB; SSL on the staging URL; `WP_DEBUG` off.
2. Settings: permalinks `/%category%/%postname%/`, timezone America/New_York, date format `m.j.Y`, posts per page 6, media sizes per the old site (150 crop / 285×600 / 1024).
3. Install the mu-plugin (CPT + shortcode + Figshare module + tweet CPT), ACF PRO (license re-activated), Relevanssi.
4. Install `barba-2026` theme; build against DESIGN.md tokens with the screenshots as reference.
5. Import WXR; copy uploads; run the tweet-import and (if needed) comment-import scripts; import ACF JSON; rebuild Relevanssi index.
6. Regenerate thumbnails (`wp media regenerate`).

### Phase C — Verify (checklist in §10), iterate until clean

### Phase D — Cutover

1. Lower DNS TTL a day ahead; put the old site in a quiet state (no new posts).
2. Final delta: re-export WXR for anything published since Phase A (or just freeze posting during the build).
3. Update `WP_HOME`/`WP_SITEURL` + `wp search-replace` staging URL → `https://lorenabarba.com`; point DNS; issue the production SSL certificate.
4. Watch Search Console for crawl errors the first week.

### Phase E — Archive and decommission

1. Keep the final UpdraftPlus archive in two places (local + cloud).
2. Take a static crawl of the old site as a browsable archive (`wget --mirror`) before shutdown — cheap insurance and a historical record.
3. Cancel GoDaddy after one clean billing cycle on the new host; delete the old install.

---

## 10. Verification checklist (Phase C)

- [ ] Homepage: masonry renders with JS disabled (fallback grid); "load more" pages correctly; back-button returns to position; static cards appear on page 1 only.
- [ ] Deep paging reaches the tweet-archive era; tweet cards render with dates and archived marker.
- [ ] Figshare cards show live v2 data; pull a card's DOI and cross-check views/downloads against figshare.com; kill the network to Figshare (edit hosts) and confirm stale-cache behavior.
- [ ] `/blog/cfd-python-12-steps-to-navier-stokes/` resolves at the same URL, full comment history visible, no Disqus requests in the network tab.
- [ ] 20 random old URLs (posts, categories, publications, feed URLs) return 200 at identical paths.
- [ ] Publications archive and `[pub id=...]` shortcode render full citation strings; spot-check 5 entries against the old site.
- [ ] LaTeX posts render with KaTeX.
- [ ] Search returns publications and posts.
- [ ] Lighthouse: no mixed content, no requests to typekit/twitter/google-fonts/disqus; fonts self-hosted; performance ≥ 90.
- [ ] `WP_DEBUG` false; only expected users exist; backups scheduled to remote storage; old Twitter/Disqus credentials revoked/rotated.
- [ ] RSS feed validates and includes thumbnails (port the RSS-thumbnail filter).

---

## 11. Effort estimate

| Work item | Estimate |
|---|---|
| Theme build (templates + CSS from DESIGN.md + SVG icons) | 3–5 days |
| Mu-plugin: CPT, shortcode, Figshare v2 module | 1 day |
| Tweet archive import script | 0.5 day |
| Disqus export → native comments | 0.5–1 day (plus export wait) |
| Content import + settings + QA | 1–2 days |
| Cutover + monitoring | 0.5 day |

Roughly **7–10 working days** of focused effort, spreadable over a few weeks; the Disqus export request and DNS TTL change are the only calendar-bound items, so start those first.
