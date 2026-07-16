# History of lorenabarba.com

The **Barba group** website has run continuously at lorenabarba.com since 2013. This document records its history as an agency-built site that served for thirteen years at considerable cost, and the 2026 rebuild that replaced it, becoming self-directed, open source, and owned outright.

## The legacy site (2012–2026)

The group website was designed and developed in late 2012 into spring 2013 by a boutique agency (Spruce Interactive), for \$4,100. 
It was a custom WordPress theme with several
distinctive features: a masonry homepage grid mixing news, blog posts, and live data
cards; a publications database built on the Advanced Custom Fields (ACF) plugin with
the citation layout in straight PHP logic; and two API integrations—Figshare (views
and download statistics for the group's open research artifacts) and Twitter—cached
into the database on a WordPress cron schedule. Typography came from a TypeKit
Portfolio-level subscription; icons were embedded as webfonts from Symbolset. Hosting
was on MediaTemple, which was acquired by GoDaddy in May 2023. Hosting costs by 2026 had crept up to ~\$300/year, plus ~$\100/year for the SSL certificate.

Spruce Interactive dissolved in 2014. Maintenance passed to Permanent A&D
(Minneapolis) in May 2014. By fall 2015 the site was running a badly outdated
WordPress 3.5, and the Figshare API had changed—links broken, statistics not loading.
A January 2016 contract for an audit, API updates, WordPress upgrade, and visual
refresh cost approximately \$4,500. In the years that followed, recurring fixes and
updates came in invoices of \$400–1,600 each; the cumulative spend over the site's
life exceeded an estimated **\$12,000**, not counting hosting and font subscriptions.

Entropy accumulated faster than the fixes. The Twitter API shutdown of 2023 killed
the tweet cards (leaving dead credentials hardcoded in the theme). The Figshare v1
API was retired, silently emptying the data cards a second time. The year-bracket
publication pages accumulated visible PHP errors. The theme still loaded jQuery 1.7.2
over plain HTTP, compiled its stylesheets in the visitor's browser with less.js, and
depended on an icon font from a defunct vendor. In fall 2024, a quote for a full site rebuild using a Wordpress ready-made template added to approximately **\$9,000**.
With funding conditions being unfavorable, and the technical prospects unappealing, the site remained frozen and broken.

## The rebuild (July 2026)

In July 2026 the site was rebuilt from scratch in roughly three days, in a
collaboration between the author and Claude (Anthropic's AI assistant) working in
Cowork mode; Claude analyzing the legacy code, writing the new theme and migration
tooling, and guiding each step; the author making all decisions and performing every
action on live systems. External development cost: **\$0**. New hosting: ~$50/year, SSL included.

The approach was deliberate reconstruction rather than migration. From a 1.31 GB
installation with an 822 MB database, the content that mattered was harvested into
portable exports: a 3.4 MB content file, 176 MB of media, two ACF field-group
definitions, and a cache table of 8,967 tweets. Everything else was left behind.
Each element of the old site got an explicit verdict:

- **Ported:** all posts, pages, publications (153 records, 20 custom fields), media,
  permalink structure, and the 407-comment history, rescued from Disqus into native
  WordPress comments, displayed read-only as part of the archive.
- **Rebuilt:** the Figshare integration, on API v2 with server-side caching that
  tolerates outages (the old site fetched from a retired API on every pageview); the
  masonry-plus-infinite-scroll homepage, as dependency-free CSS grid with a "load
  more" control; the nine error-riddled publication bracket pages, as one
  self-organizing archive with year rail and type filters; the six hand-maintained
  events pages, as a timeline generated from structured entries (263 parsed
  automatically from the old HTML).
- **Transformed:** the dead Twitter integration became a documentary archive: tweets
  imported as a custom post type with original timestamps, surfacing chronologically
  as visitors page back into the site's history.
- **Dropped:** eight of twelve plugins, the TypeKit and Symbolset subscriptions,
  Google-hosted jQuery, browser-side LESS compilation, the Disqus dependency, and the
  commercial ACF PRO license—replaced by Secure Custom Fields, the free fork on
  WordPress.org.

The new theme (`barba-2026`) implements a design system reverse-engineered from what
had aged well in the original: two colors used with conviction, editorial serif
headings, hairline cards with square corners, restraint as a feature. Fonts are
self-hosted and libre (Merriweather and Source Sans 3, both SIL OFL). The content
model lives in a must-use plugin rather than the theme, so the publications database
can never again be held hostage by a theme change. The site makes no third-party
requests, with one optional exception (KaTeX from CDN, until self-hosted).

Cutover followed a written runbook: DNS A-record flip with a documented rollback,
Let's Encrypt certificate, and a static crawl of the old site (1,547 files, 104 MB)
preserved as its final portrait before decommissioning.

## Ledger

| | Old site | New site |
|---|---|---|
| Initial build | ~$4,100 (2013) | $0 |
| Major rescue | ~$4,500 (2016) | — |
| Total with ongoing maintenance | >$12,000 cumulative | $0 (self-maintained) |
| Quoted rebuild | ~$9,000 (2024, abandoned) | — |
| Hosting + SSL | ~$400/year | ~$50/year |
| Fonts | TypeKit subscription, followed by Google fonts | $0 (SIL OFL, self-hosted) |
| Plugin licenses | ACF PRO (agency-held) | $0 (all free/libre) |
| Who holds the keys | The agency of the moment | The author |

The lesson is the one the group has advocated for and taught all along: open tools, plain formats, and
owning your own infrastructure are not just principled choices—they are, over any
reasonable horizon, the economical ones.
The enabler in 2026 is human-machine collaboration with advanced coding agents like Fable 5 from Anthropic.
