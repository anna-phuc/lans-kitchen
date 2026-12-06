# Lan's Kitchen – maintaining and redesigning a slow restaurant website

Portfolio case study. Lan's Kitchen is a fictional Vietnamese family restaurant; the "before" site is **an old site
rebuilt on purpose** to look and behave like a neglected one. It is not a client site. The hub site where this page
should live does not exist yet; the owner will move this text there.

## Problem

The old WordPress site (Hello Elementor + Elementor) had grown the way many small-business sites do: 15 active plugins
in older versions (two sliders, two SEO plugins, two form plugins, unused helpers), 3–4 MB camera photos with no
resizing or lazy loading, five hard-coded fonts and scattered colours, a mobile menu that never opened, a JavaScript
error on every page, two dead links, no meta descriptions, no HTTPS redirect, public user lists and XML-RPC, and a
reservation form that said "Thanks" but stored and sent nothing.

How the "before" was made: real plugins from wordpress.org in older versions (only versions without known serious
security issues) plus a small simulator plugin (`lk-legacy`) that reproduces the visible faults. A first measurement
scored 56 on mobile, faster than the site it imitates, so before freezing the numbers one more image carousel and a
late-loading announcement bar were added. The "before" figures below therefore describe a **deliberately heavy,
simulated** site, measured once and frozen.

## Approach

1. **Audit** – Lighthouse (Home and Menu, mobile and desktop, median of 3), screenshots, axe accessibility scan,
   link crawl, Site Health, PHP log, plugin inventory with a keep/remove decision for each plugin.
2. **Backup and restore drill** – full copy of database, uploads and code, integrity check, row counts compared;
   UpdraftPlus set to local storage.
3. **Updates** – theme and plugins one at a time, each result logged.
4. **Clean-up** – 13 plugins switched off (not deleted), one page builder, no sliders.
5. **Redesign** – Elementor Global Colors and Fonts (2 self-hosted fonts), child theme for header/footer, new Home
   and Menu with the same text and URLs, menu data stored as real dishes, WebP images with lazy loading.
6. **Fixes** – working reservation, catering quote, contact and newsletter forms (stored privately, sent to the
   restaurant inbox, spam traps), 301 redirects for the dead links, meta descriptions, `Restaurant` + `Menu` schema.
7. **Security** – login attempt limits, Two Factor plugin, XML-RPC off, user list hidden, no file editor, HTTPS switch
   ready for the host.
8. **Speed** – page cache (WP Super Cache), jQuery moved out of the head, page-builder scripts dropped on pages that
   only use static widgets, preloaded hero image with a smaller phone crop.

Everything is scripted and repeatable: one command switches the site between the before and after states.

## Results

Lighthouse 12.8.2, local machine, default mobile throttling, median of 3 runs (not PageSpeed Insights).

| Home page, mobile | Before | After |
| --- | --- | --- |
| Performance | 51 | **97** |
| Accessibility | 97 | 100 |
| Largest Contentful Paint | 159.98 s (simulated slow 4G, 3.4 MB slider image) | 2.48 s |
| Cumulative Layout Shift | 0.153 | 0 |
| Page weight | 30.2 MB | 0.32 MB |
| Requests | 66 | 21 |
| Active plugins | 15 | 6 |
| Fonts / dead links / console errors | 6 / 2 / 1 | 2 / 0 / 0 |
| Reservation reaches the restaurant | no | yes |

Menu page, mobile: 68 → 94. Desktop: Home 61 → 100, Menu 97 → 100. axe on Home and Menu: 8 serious/critical issues → 0;
after the QA round every public page (10 URLs, 375 and 1280 px) scans with 0 violations. Home LCP is now just under the
2.5 s goal (2.48 s); the Menu page is still above it (2.93 s) on this local server, which sends CSS and fonts uncompressed
(Elementor's main stylesheet is 54.7 KB raw, 7.3 KB gzipped). A real host with compression should do better, to be
confirmed with PageSpeed Insights after launch.

| | Before | After |
| --- | --- | --- |
| Home, mobile | ![Home before, 375 px](../sites/lans-kitchen/audit/before/home-mobile.png) | ![Home after, 375 px](../sites/lans-kitchen/audit/after/home-mobile.png) |
| Menu, desktop | ![Menu before, 1280 px](../sites/lans-kitchen/audit/before/menu-desktop.png) | ![Menu after, 1280 px](../sites/lans-kitchen/audit/after/menu-desktop.png) |

More screenshots and every number with its source file: `docs/lans-kitchen-audit.md`.

## Maintenance checklist (monthly)

1. Backup first (UpdraftPlus), restore test on staging every quarter.
2. Updates on staging first: core, theme, plugins one at a time; then live; clear the cache.
3. Uptime and SSL: monitor shows no outage, certificate valid, http redirects to https.
4. Forms: one test of reservation, catering, contact and newsletter; entries stored, notification received.
5. Logs: PHP error log, login lockouts, mail log.
6. Links and content: 0 dead links, hours and prices current.
7. Security: no unknown admins, 2FA on, file editor off, XML-RPC and user list closed.
8. Speed: PageSpeed mobile ≥ 85, new images WebP with alt text.

Full checklist: `docs/lans-kitchen-maintenance-checklist.md`.
