# Lan's Kitchen – maintenance audit

Portfolio case study (fictional restaurant). Site: WordPress 7.1.5 on PHP 8.2 + SQLite, local only (http://localhost:8884).
The "before" site is the old Lan's Kitchen rebuilt on purpose with real plugins in old versions and the defect simulator
plugin `lk-legacy` (map of `DEFECT-n` codes at the top of `sites/lans-kitchen/wp-content/plugins/lk-legacy/lk-legacy.php`).
All numbers below come from files in `sites/lans-kitchen/audit/before/`; nothing is rounded for effect.

## Method (phase B)

| Step | Tool | Evidence |
| --- | --- | --- |
| Lighthouse, Home and Menu, mobile and desktop, 3 runs each, median kept | `node sites/lans-kitchen/audit/measure.mjs before` (Lighthouse 12.8.2, headless Chrome, default throttling) | `audit/before/lh-*.json`, `audit/before/metrics.json` |
| Screenshots 1280 px and 375 px, console errors, fonts in use, overflow, mobile menu test | `node sites/lans-kitchen/audit/capture.mjs before` (Playwright, Chrome) | `audit/before/*.png`, `audit/before/capture.json` |
| Internal link crawl (replaces Broken Link Checker) | `node sites/lans-kitchen/audit/crawl-links.mjs before` | `audit/before/links.json` |
| Accessibility scan, WCAG 2.1 A/AA rules | `node sites/lans-kitchen/audit/axe.mjs before` (axe-core 4.14.1) | `audit/before/axe.json` |
| Site Health (core direct tests) | `bash scripts/wp.sh lans-kitchen eval-file sites/lans-kitchen/audit/site-health.php` | `audit/before/site-health.json` |
| Plugin inventory | `bash scripts/wp.sh lans-kitchen plugin list --format=json --skip-update-check` | `audit/before/plugins.json` |
| PHP error log | `bash qa/scripts/check-php-log.sh lans-kitchen` | section "PHP log" |

Query Monitor and the Health Check plugin (PLAN T07 step 2) were not installed: installing them was refused by the
permission system of this session. Replacement used: WordPress core Site Health tests run through WP-CLI (same checks as
the Site Health screen, without a plugin) and the PHP log. Query Monitor panels on a logged-in admin page = MANUAL.

Calibration (PLAN T06): the first full run gave Home mobile Performance 56 (> 55, file
`audit/before/calibration/metrics-pre-calibration.json`). Following the PLAN rule "add weight, do not fake numbers", the old
site got two more real defects before the frozen measurement: a third slider on Home (Elementor Image Carousel with six
5000 px originals) and `DEFECT-9`, an announcement bar injected after every image has loaded, plus `DEFECT-1h` (no
width/height on any image). The site was then measured again, three runs per page; that run is the frozen "before".

## Before metrics

Measured 2026-12-04, Lighthouse 12.8.2, median of 3 runs. Home mobile is the headline row (S4-AC1, S4-AC2).

| Page | Device | Performance | Accessibility | SEO | Best practices | LCP | CLS | FCP | TBT | Total weight | Requests |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Home `/` | mobile | **51** (runs 51 / 49 / 55) | 97 | 92 | 93 | 159.98 s | 0.153 | 3.9 s | 0 ms | 30,197,779 B (28.8 MiB) | 66 |
| Home `/` | desktop | 61 | 96 | 92 | 93 | 22.27 s | 0.095 | 1.1 s | 0 ms | 30,197,779 B | 66 |
| Menu `/menu/` | mobile | 68 | 95 | 92 | 96 | 5.29 s | 0 | 4.95 s | 0 ms | 748,655 B | 40 |
| Menu `/menu/` | desktop | 97 | 95 | 92 | 96 | 1.05 s | 0.051 | 0.97 s | 0 ms | 748,655 B | 40 |

Note on these numbers: the LCP of 159.98 s is a Lighthouse simulated value (default mobile throttling: Moto G Power on slow 4G), not a time anyone waited on this machine; it comes from the 3.4 MiB slider image that is the LCP element. The "before" site is a deliberately simulated old site (plugin `lk-legacy` plus real old plugins), including the extra weight added after calibration, and the case study must say so wherever these numbers are shown.

Other before numbers:

| Measure | Value | Source |
| --- | --- | --- |
| Active plugins (without `sqlite-database-integration` and the simulator `lk-legacy`) | 15 | `metrics.json` → `plugins` |
| Images on Home (transfer) | 10 requests, 29,001,386 B | `metrics.json` → `pages.home-mobile.by_type.image` |
| Scripts / stylesheets on Home | 29 scripts (796,700 B), 23 stylesheets (309,752 B) | same |
| Lighthouse "properly size images" saving on Home mobile | 27,692 KiB | `lh-home-mobile.json` → `uses-responsive-images` |
| Font families rendered on Home | 6 (Brush Script MT, Courier New, Georgia, Impact, Trebuchet MS + theme system font) | `capture.json` |
| Console errors per page | 1 (`$(...).slicknav is not a function`) on Home and Menu | `capture.json` |
| Page width at 375 px | 1110 px (menu overflows) | `capture.json` |
| `<h1>` on Home | 2 | `capture.json` |
| Meta descriptions | 0 on every page | `capture.json`, Lighthouse `meta-description` = fail |
| Images with `loading="lazy"` | 0 of 22 on Home (desktop) | `capture.json` |
| Dead internal links | 2 (`/events/`, `/catering-menu-2022/`) | `links.json` |
| axe rules violated (Home) | 3 (1 critical, 2 serious) | `axe.json` |
| Reservation e-mail delivered | no (form shows success, nothing stored, no mail) | T04 test, mail log empty |

## Plugin inventory

State on 2026-12-04 before any change (`audit/before/plugins.json`). Decisions are applied in T10 by DEACTIVATING
(folders stay on disk; deleting them is the owner's job, listed in `handoff/RELEASE.md`).

| Plugin (slug) | Version | Status | Purpose on the old site | Decision | Reason |
| --- | --- | --- | --- | --- | --- |
| Elementor (`elementor`) | 4.4.1 | active | page builder for every page | Keep, update | Pages are built with it; redesign uses Elementor free + Global Colors/Fonts |
| Yoast SEO (`wordpress-seo`) | 28.9 | active | SEO plugin 1 of 2 | Keep, update | One SEO plugin is enough; meta descriptions and sitemap after redesign |
| The SEO Framework (`autodescription`) | 5.2.1 | active | SEO plugin 2 of 2 | Remove (deactivate) | Duplicates Yoast; two plugins printing the same tags |
| MetaSlider (`ml-slider`) | 3.114.0 | active | slider 1 of 2 on Home | Remove (deactivate) | Static hero in redesign; slider loads 5000 px originals and jQuery code |
| Smart Slider 3 (`smart-slider-3`) | 3.5.1.42 | active | slider 2 of 2 on Home | Remove (deactivate) | Duplicate slider; own tables and scripts |
| Contact Form 7 (`contact-form-7`) | 6.1.4 | active | form plugin, no form in use | Remove (deactivate) | Unused; forms move to `lk-core` (stored in admin, nonce, honeypot). 6.2+ needs PHP 8.3 |
| WPForms Lite (`wpforms-lite`) | 2.0.5.2 | active | second form plugin, no form in use | Remove (deactivate) | Unused duplicate of CF7 |
| Akismet (`akismet`) | 5.7.2 | active | anti-spam, never connected (no API key) | Remove (deactivate) | Does nothing without a key; comments are closed; forms use honeypot + time trap |
| Hello Dolly (`hello`) | 1.7.2 | active | sample plugin shipped with WordPress | Remove (deactivate) | No purpose |
| Classic Editor (`classic-editor`) | 1.6.7 | active | editor switch | Remove (deactivate) | Pages are edited in Elementor |
| Classic Widgets (`classic-widgets`) | 0.3 | active | old widgets screen | Remove (deactivate) | Theme has no widget areas in use |
| Yoast Duplicate Post (`duplicate-post`) | 4.7 | active | admin helper | Remove (deactivate) | Not needed for a 8-page site |
| Regenerate Thumbnails (`regenerate-thumbnails`) | 3.1.5 | active | admin helper | Remove (deactivate) | Images are rebuilt as WebP by `seed/build-optimized.sh` (T15) |
| TablePress (`tablepress`) | 3.5 | active | tables, none published | Remove (deactivate) | Menu comes from the `lk_dish` data in `lk-core` |
| Firelight Lightbox (`easy-fancybox`) | 2.3.26 | active | lightbox on images | Remove (deactivate) | Extra front-end JS/CSS on every page, no gallery in redesign |
| WP Fastest Cache (`wp-fastest-cache`) | 1.5.5 | inactive | cache installed, never switched on | Remove (stays inactive) | Page cache is evaluated with `wp-super-cache` in T23 |
| Lan's Kitchen Legacy Defects (`lk-legacy`) | 0.3.0 | active | defect simulator for this case study | Off in the "after" state (state switch) | Not part of a real site; counted separately |
| Lan's Kitchen Core (`lk-core`) | 0.1.0 | inactive | own plugin for the redesign | Keep, activate | Data, forms, schema, hardening (T10 onwards) |
| SQLite Database Integration (`sqlite-database-integration`) | 3.1.3 | drop-in | database layer of this local setup | Keep (infrastructure) | Not counted |
| UpdraftPlus (`updraftplus`) | – | not installed | – | Add (T08) | Scheduled backups on the real host |
| Two Factor (`two-factor`), Limit Login Attempts Reloaded (`limit-login-attempts-reloaded`) | – | not installed | – | Add (T22) | Login hardening |
| WP Super Cache (`wp-super-cache`) | – | not installed | – | Try (T23) | Page cache |

Count: 15 active plugins + `lk-legacy`; target after cleanup ≤ 10 (PLAN section 4: 7).

## Findings

Visible and measured defects of the old site. Each code matches the defect map in `lk-legacy.php` (T04).

| # | Code | Finding | Evidence | Fix (task) |
| --- | --- | --- | --- | --- |
| 1 | DEFECT-1 | Heavy images: eight 5000 px JPEG originals (3.2–3.9 MiB each, 27.7 MB in Media), no sub-sizes, no srcset, no WebP, `loading="lazy"` on 0 images, no width/height (DEFECT-1h). Home transfers 29.0 MB of images | `metrics.json` (image bytes), Lighthouse `uses-responsive-images` 27,692 KiB, `capture.json` `images_lazy` = 0 | WebP pipeline, lazy-load, srcset (T15, T14) |
| 2 | DEFECT-1 | LCP on Home mobile 159.98 s (the LCP element is a slider image of 3.4 MiB) | `lh-home-mobile.json` → `largest-contentful-paint-element` | Static hero WebP ≤ 150 KB with `fetchpriority="high"` (T14, T23) |
| 3 | DEFECT-2 | No meta description on any page, no Open Graph tags, identical title "Lans Kitchen" on every page | `capture.json` `meta_description` = 0, Lighthouse SEO `meta-description` fail | Yoast meta + schema (T12) |
| 4 | DEFECT-3 | Mobile menu broken: at 375 px the menu is a 1100 px strip (page 1110 px wide), the hamburger has no handler (`aria-expanded` missing, panel stays closed) | `capture.json` `home-mobile.mobile_menu`, `home-mobile.png` | New header + `nav.js` in `lk-child` (T13) |
| 5 | DEFECT-3 | JavaScript error on every page: `$(...).slicknav is not a function` | `capture.json` `console_errors` | Old script removed with the simulator, new nav script (T13) |
| 6 | DEFECT-4 | Reservation form says "Thanks, we will confirm shortly" but stores nothing and sends no e-mail (silent failure) | T04 test: mail log has 0 messages after a submission | `lk_inquiry` + `wp_mail` to admin (T17, T18) |
| 7 | DEFECT-5 | No HTTPS redirect and no `Strict-Transport-Security` header (response headers of `/` have neither) | `curl -sI http://localhost:8884/`; local runs on http only | `lk_core_maybe_force_https()` + hosting config (T22, MANUAL on host) |
| 8 | DEFECT-6 | Two dead links: `/events/` ("Upcoming events") and `/catering-menu-2022/` ("Catering menu (PDF)") linked from the main menu, the footer, Home and Catering, found on all 6 pages | `links.json`: 8 internal URLs, 2 dead (404) | Fix links + 301 redirects (T22) |
| 9 | DEFECT-7 | Five hard-coded font families per widget (Impact, Brush Script MT, Courier New, Georgia, Trebuchet MS; 6 with the theme font), scattered hex colours, text at 10–13 px | `capture.json` `font_families`, `_elementor_data` (T05 count: 5 families) | Elementor Kit Global Colors/Fonts, 2 self-hosted fonts (T14) |
| 10 | DEFECT-7 | Low colour contrast on 9 elements on Home and 3 on Menu (grey `#999999` text, yellow on red banner, white on orange button) | `axe.json` `color-contrast` (serious) | Design tokens from `design.md` (T13, T14) |
| 11 | DEFECT-8 | 15 active plugins (+ simulator): two sliders, two SEO plugins, two form plugins, unused helpers; page cache installed but never switched on; 29 scripts and 23 stylesheets on Home | `metrics.json` `plugins_detail`, `by_type` | Update (T09), deactivate (T10), cache (T23) |
| 12 | DEFECT-9 | Announcement bar injected after all images load pushes the page down: CLS 0.153 on Home mobile (0.095 desktop) | `lh-home-mobile.json` `cumulative-layout-shift`, `layout-shifts` | Removed with the simulator; no late-injected content in redesign (T13/T24) |

## Additional findings (not simulated)

| # | Code | Finding | Evidence | Fix (task) |
| --- | --- | --- | --- | --- |
| 13 | SEC-1 | `/?author=1` redirects to `/author/lk-owner/`, which exposes the administrator login name | `curl -s -o /dev/null -w "%{redirect_url}" "http://localhost:8884/?author=1"` | Block author enumeration, author archives → Home (T21, T22) |
| 14 | SEC-2 | REST `/wp-json/wp/v2/users` is public (lists the author account) | `curl http://localhost:8884/wp-json/wp/v2/users` = 200 | Hide users endpoint for visitors (T22) |
| 15 | SEC-3 | XML-RPC enabled (`/xmlrpc.php` answers 405 "accepts POST requests only") | curl | Disable XML-RPC (T22) |
| 16 | SEC-4 | Default `admin` user: not present (the installer created `lk-owner`); `DISALLOW_FILE_EDIT` = 1. Fixed already at infrastructure level (PLAN section 8 #12) | `wp user list`, `wp config get DISALLOW_FILE_EDIT` | – |
| 17 | A11Y-1 | MetaSlider pagination: `aria-required-parent` (critical) and invalid list markup (serious) on Home | `axe.json` | Slider removed (T10, T14) |
| 18 | A11Y-2 | 10 images on Home with empty `alt` (decorative alt on food photos that carry content) | `capture.json` `images_without_alt` | English alt texts on WebP imports (T15) |
| 19 | SEO-1 | Two `<h1>` on Home (theme page title + widget heading) | `capture.json` `h1` = 2 | One H1 per page (T14, T21) |
| 20 | CORE-1 | WordPress core is current (7.1.5). The spec's "core 1–2 versions behind" is not reproduced: downgrading core is not part of a safe process (PLAN section 8 #5). Core updates are in the monthly checklist, run on staging = MANUAL | Site Health `wordpress_version` = good | Checklist (T27) |

## Site Health (core tests)

`audit/before/site-health.json`: 13 good, 7 recommended, 1 critical.

- Critical: "Your site is set to log errors to a potentially public file" – expected on this local development copy
  (`WP_DEBUG_LOG` on for QA); on the host `WP_DEBUG` must be off (RELEASE.md).
- Recommended: remove inactive plugins and themes (deletion is the owner's job), PHP 8.2 "older version" (the stack is
  fixed at PHP 8.2 by the spec), missing optional PHP modules and no opcode cache (local PHP build), a late scheduled event
  (no real cron on the local server), REST API loopback "unexpected result" (single local PHP server).
- Async tests that call external services (dotorg communication, background updates, loopback, HTTPS status,
  authorization header) were not run.

## PHP log

`bash qa/scripts/check-php-log.sh lans-kitchen` on 2026-12-04 (before state): `✓ C-07 PASS` – 0 warnings, notices,
fatals or deprecations. `runtime/lans-kitchen/wp-content/debug.log` holds three information lines only (two "Automatic
updates starting/complete" lines of core and "Easy FancyBox was upgraded from 0 to version 2.3.26" written by the plugin on
activation). The old plugin versions in use raise no PHP errors on PHP 8.2.

## Backup (phase C step 1, T08)

Taken before any update or cleanup, with `bash sites/lans-kitchen/seed/backup.sh --zip` (copy only, nothing deleted).

| Item | Value |
| --- | --- |
| Backup folder | `runtime/backups/lans-kitchen/20261204-2138/` (git-ignored, stays on this machine) |
| Contents | `database.sqlite` (sqlite3 `.backup`, 1,372,160 B), `uploads/` (22 files), `code/` (lk-child, lk-core, lk-legacy), `seed/` (without the heavy originals), `plugins.json`, `themes.json`, `core.txt`, `wp-config.redacted.php` (11 secret lines replaced by `redacted`), `manifest.json` (sha256 of every top-level file) |
| Size | 55 files, 30,517,772 B (29.1 MiB) |
| Integrity | `sqlite3 database.sqlite 'PRAGMA integrity_check'` → `ok` |
| Restore drill | Row counts of the copy equal the live database: wp_posts 65/65, wp_postmeta 423/423, wp_options 229/229, wp_users 2/2, wp_usermeta 31/31, wp_terms 4/4, wp_term_relationships 13/13; `page_on_front` 20/20; 6 published pages in the copy; uploads 22/22 files → `ok` (`manifest.json` → `restore_drill`) |
| Portable copy | `backups/lans-kitchen-20261204-2138.zip` (64,508,768 B) from `scripts/backup-site.sh`: MySQL dump (36 tables, 854 rows), SQLite copy, source zip without `.env`, uploads zip, RESTORE.md |
| First attempt | `runtime/backups/lans-kitchen/20261204-2137/` – integrity `ok` but restore drill `mismatch` (wp_options 229/230: a WP-CLI call wrote a transient between the copy and the count). Script fixed to count right after the copy; folder kept, not deleted |
| Full restore on staging | MANUAL – there is no staging server in this local setup (PLAN section 8 #6) |
| UpdraftPlus | Folder installed by the owner, activated and configured by `bash sites/lans-kitchen/seed/updraftplus-local.sh` (2026-12-04): local storage only (`updraft_service` = none, folder `wp-content/updraft/`), manual schedule, keep 2 file / 2 database sets, no report email, no remote storage, no account. The free plugin has no WP-CLI command, so the first "Backup Now" is MANUAL in wp-admin (`handoff/RELEASE.md`); `seed/backup.sh` above stays the scripted evidence (PLAN section 8 #6) |

## Update log (phase C step 2, T09)

`bash sites/lans-kitchen/seed/update.sh` on 2026-12-04, one item at a time, after the backup. WordPress core was not
touched (7.1.5 is current; core updates on staging = MANUAL, PLAN section 8 #5). Own code carries `Update URI: false`
(added in T09) so wordpress.org can never overwrite `lk-core`, `lk-legacy` or `lk-child`. Raw records:
`sites/lans-kitchen/audit/update/` (`plugins-before.json`, `plugins-after.json`, `themes-before.json`, `themes-after.json`,
`results.tsv`).

| Type | Item | From | To | Result | Problem and handling |
| --- | --- | --- | --- | --- | --- |
| plugin | Classic Editor (`classic-editor`) | 1.6.7 | 1.7.0 | updated | – |
| plugin | Elementor (`elementor`) | 4.4.1 | 4.4.2 | updated | Elementor queued its data updater; `wp elementor update db` → "The DB is already updated". CSS of 7 documents (6 pages + Kit) regenerated by overwrite (`seed/lib/elementor-regenerate-css.php`), no cache flush. Elementor printed a log line on stdout that garbled the version read-back in the first log line; version re-checked (4.4.2) and the script now reads only the last line |
| plugin | MetaSlider (`ml-slider`) | 3.114.0 | 3.114.1 | updated | – |
| plugin | Regenerate Thumbnails (`regenerate-thumbnails`) | 3.1.5 | 3.1.6 | updated | – |
| plugin | The SEO Framework (`autodescription`) | 5.2.1 | 5.2.3 | updated | – |
| plugin | WPForms Lite (`wpforms-lite`) | 2.0.5.2 | 2.0.5.3 | updated | – |
| plugin | Yoast SEO (`wordpress-seo`) | 28.9 | 29.0 | updated | No migration error on SQLite |
| theme | Hello Elementor (`hello-elementor`) | 3.4.9 | 3.5.2 | updated | – |
| plugin | Contact Form 7 (`contact-form-7`) | 6.1.4 | 6.1.4 | held | 6.2.6 requires PHP 8.3; WP-CLI marks the update "unavailable" on PHP 8.2. Not forced; plugin deactivated in T10 |
| plugin | akismet 5.7.2, hello 1.7.2, classic-widgets 0.3, duplicate-post 4.7, smart-slider-3 3.5.1.42, tablepress 3.5, easy-fancybox 2.3.26, wp-fastest-cache 1.5.5 | – | – | already current | – |

After the updates: `wp plugin list --update=available --format=count` → 0, `wp theme list --update=available --format=count` → 0;
`/`, `/menu/`, `/catering/`, `/reservations/`, `/about/`, `/contact/` → 200; `debug.log` unchanged (no new line), `check-php-log.sh` → PASS.

## Plugin cleanup (phase C step 3, T10)

`bash sites/lans-kitchen/seed/cleanup-plugins.sh` reads `seed/plugins-after.txt` and only DEACTIVATES; plugin folders stay on
disk (deletion commands for the owner: `sites/lans-kitchen/handoff/RELEASE.md`).

| | Before (T06) | After T10 |
| --- | --- | --- |
| Active plugins (without the SQLite drop-in and the simulator) | 15 | 3 (`elementor`, `wordpress-seo`, `lk-core`) |
| Deactivated in T10 | – | 13: autodescription, ml-slider, smart-slider-3, contact-form-7, wpforms-lite, akismet, hello, classic-editor, classic-widgets, duplicate-post, regenerate-thumbnails, tablepress, easy-fancybox (wp-fastest-cache was never on) |
| Inactive plugins kept on disk | 3 | 15 |
| Pending additions | – | updraftplus (T08, install refused in this session), two-factor + limit-login-attempts-reloaded (T22), wp-super-cache (T23); target total 7 |

The slider shortcodes still present in the old Home content render nothing (`lk-core/includes/retired-shortcodes.php`,
only registered while the slider plugins are off) until Home is rebuilt with a static hero in T14. `lk-legacy` stays on
until the switch to the "after" state, so the simulated defects (mobile menu, console error, no meta description…) are
still visible and are fixed task by task. Option `lk_seed_state` = `maintenance` from T10 on, so the "before" scripts
refuse to measure this mixed state.

## Fixes and hardening (phase C steps 6–7, T22)

Code: `sites/lans-kitchen/wp-content/plugins/lk-core/includes/hardening.php`; settings: `bash sites/lans-kitchen/seed/harden.sh`
(called by `seed-after.sh`, idempotent).

| Finding | Fix | Check (2026-12-04) |
| --- | --- | --- |
| DEFECT-6 dead links | New layouts link to `/menu/` and `/catering/`; 301 `/events/` → `/catering/`, `/catering-menu-2022/` → `/menu/` (only when the URL is a 404) | `curl -sI` → 301 with the right `Location`; `crawl-links.mjs after` → 0 dead links |
| DEFECT-5 no HTTPS redirect | `lk_core_maybe_force_https()`: 301 to https when option `lk_force_https` = 1 and the site is not local; respects `X-Forwarded-Proto: https`; never redirects to a host other than the site's own; HSTS (1 year) on https responses. Off on this local copy | `wp eval-file`: option on + production → `https://localhost:8884/menu/?ref=x`; behind an https proxy → no redirect; local → no redirect. Switching it on = host (RELEASE.md) |
| SEC-3 XML-RPC | `xmlrpc_enabled` false, no methods, no `X-Pingback`, `/xmlrpc.php` → 403 | curl 403; `xmlrpc_enabled` = false |
| SEC-2 REST users | `/wp/v2/users…` → 401 for visitors (logged-in editors keep it) | `/wp-json/wp/v2/users`, `/users/2`, `?rest_route=` → 401 |
| SEC-1 author enumeration | (T12) every author URL → 301 Home | – |
| Login limits | Limit Login Attempts Reloaded 3.4.11, local app (no cloud), lockouts logged only, all digest messages off (options written before activation) | `wp plugin is-active` ok; options `limit_login_active_app` = local, `lockout_notify` = log, digests 0 |
| 2FA | Two Factor 0.17.0 active; no provider set for any user, so nobody is forced into 2FA. Enabling TOTP for the owner = MANUAL | both users: 0 providers |
| File editor | `DISALLOW_FILE_EDIT` = 1 (`wp config get`) | – |
| Default `admin` user | not present (SEC-4) | `wp user get admin` → not found |

## Performance (phase C step 4, T23)

No third-party code was edited. Tools: WordPress script API, Elementor options, WP Super Cache settings.
Settings: `bash sites/lans-kitchen/seed/perf.sh` (Elementor options, hero phone crops, WP Super Cache) – called by `seed-after.sh`.

| Step | Change | Home mobile (Lighthouse, same settings as `measure.mjs`, quick runs, not the official numbers) |
| --- | --- | --- |
| 0 | After T21 (redesign, WebP, no sliders) | 79–80, LCP 4.66 s, FCP 2.40 s, 712,037 B, 33 requests. LCP = hero image, 80 % "load delay" behind render-blocking jQuery (87 KB) + jquery-migrate and Elementor CSS |
| 1 | jQuery printed in the footer, jquery-migrate not loaded on public pages (`lk-core/includes/performance.php`) | 82–85, FCP 1.95 s |
| 2 | Elementor `elementor_css_print_method` = internal (Kit and page CSS inline, 2 fewer requests) | 82–93 (unstable), 31 requests |
| 3 | `<link rel="preload" as="image">` for the hero, same srcset/sizes as the `<img>` (`lk-child/functions.php`) | 82–93, load delay 3.7 s → 1.8–2.9 s |
| 4 | WP Super Cache on, simple/PHP mode, gzip copy of each page | 85, 85, 85 (HTML 51 KB → 11 KB, TTFB from cache) |
| 5 | Elementor front-end JavaScript (frontend, modules, runtime, jQuery UI core, jQuery and lazy chunks, ~250 KB) not printed on pages built only from static widgets (all 6 Elementor pages: containers, heading, text, image, button, HTML, shortcode) | 94, 94, 94, LCP 3.00 s, 355,962 B, 23 requests |
| 6 | Phone crop of the hero: 3:2 WebP 720×480 (52 KB) and 480×320 via `<picture>` below 768 px instead of the 4:5 768×960 file (87 KB) | 96, 96, 96, LCP 2.63 s, 321,320 B |
| tried | Theme CSS printed inline | no LCP gain, FCP 1.65 → 1.80 s: reverted |
| tried | No font preload | 94, LCP 2.78 s, CLS 0.025: reverted |
| Menu | Head band background: 768 px sub-size instead of the 1,600 px file (137 KB → 78 KB) and not lazy (`e-no-lazyload`), it is the LCP element | 89–92 (LCP 3.3–3.6 s) → 94 (LCP 2.93 s) |

WP Super Cache (3.1.5) settings (`seed/lib/wpsc-config.php`): simple mode (PHP serves the cached file, `php -S` has no
mod_rewrite; Expert mode = on the host), pages live 1,800 s (≤ 3,600 s so form nonces and the signed form time stamp in a
cached page stay valid), no cache for logged-in users or URLs with a query string (form results use `?lk_status=`),
`slash_check` on, cache cleared when a page is edited but NOT when a form creates an `lk_inquiry` (filter in
`lk-core/includes/inquiry.php`), `X-WP-Super-Cache` header and HTML comment on, add-on `lk-core/wpsc/static-export.php` so a
request with `X-Static-Export: 1` never reads or writes the cache. Check: second request to `/menu/` →
`X-WP-Super-Cache: Served supercache file from PHP`, with `Accept-Encoding: gzip` → `Served supercache gzip file`, 11,131 B;
`X-Static-Export: 1` and `?x=1` → no cache header. All four forms were sent once from cached pages with Playwright
(reservation LK-2026153, catering LK-2026154 estimate $960, contact, newsletter): success message, stored, one message each
in the local mail catcher; the cached pages kept their time stamp (no purge).

**LCP target not met on this machine (T23).** PLAN T23/C-3 aim at LCP < 2.5 s; the T26 run gave 2.63 s (Home) and 2.93 s
(Menu); after the QC round 1 fixes Home is 2.48 s, Menu still 2.93 s (see "QC round 1 fixes" below). Cause: the local PHP server sends CSS, JS and fonts without compression and without cache headers. Lighthouse lists
70 KiB of text-compression savings on Home; for example Elementor's `frontend.min.css` is 54,666 B raw and 7,287 B gzipped,
`main.css` 26,233 B raw and 6,384 B gzipped. On a host with gzip/brotli these files shrink by about 85 %; that has not been
measured (PageSpeed Insights on a public URL = MANUAL), so no better number is claimed here.

## State switch (T24)

`bash sites/lans-kitchen/seed/state.sh before|after` – only activates/deactivates plugins, switches theme, writes options
and moves pages between draft and publish. Run on 2026-12-04: after → before → after → after.

| Count | after (start) | before | after | after again |
| --- | --- | --- | --- | --- |
| Published pages | 8 | 6 (About this project, Privacy Policy → draft) | 8 | 8 |
| `lk_dish` (published) | 16 | 16 | 16 | 16 |
| Attachments | 20 | 20 | 20 | 20 |
| `lk_inquiry` (private) | 8 | 8 | 8 | 8 |
| Revisions (kept: seed scripts set `wp_revisions_to_keep` = −1) | 35 | 53 | 71 | 71 |
| Active plugins (without SQLite / lk-legacy) | 6 | 16 (15 old + WP Super Cache with caching OFF) | 6 | 6 |

Before state: 375 px page 1,110 px wide, hamburger does nothing, console error `$(...).slicknav is not a function`, 2 H1,
no meta description, `/events/` and `/catering-menu-2022/` 404. After state: page 375 px wide, menu opens
(`aria-expanded` false → true), 0 console errors, 1 H1, meta description, both old URLs 301. PHP log: no warning; one info
line from WPForms' Action Scheduler cron (plugin of the before state) was written while it was active.
WP Super Cache is not deactivated in the before state on purpose: its deactivation hook deletes `wp-content/cache` and
edits `wp-config.php`; `seed/lib/wpsc-off.php` only switches caching off.

## Coding standards (T25)

`composer.json` + `phpcs.xml.dist` in `sites/lans-kitchen/` (WPCS 3.4.1, PHPCompatibilityWP, PHP 8.2+, WordPress 6.8+,
text domain `lk`, prefixes `lk_core` / `lk_child`), installed with the PHP and `composer.phar` shipped with LocalWP.
First run: 10 errors, 9 warnings in 10 files; `phpcbf` fixed 5; fixed by hand: template globals renamed `$lk_child_*`,
`$class` parameters renamed `$css_class`, `$_GET` read as `sanitize_text_field( wp_unslash() )` then shortened, two
documented ignores (Hello Elementor's `hello_elementor_page_title` filter; one bounded `posts_per_page` for the 16-dish menu).
Result: `"$WPP_PHP" vendor/bin/phpcs` → 28 files, 0 errors, 0 warnings, exit 0. `lk-legacy` is excluded: it is the defect
simulator of the before state (it breaks things on purpose) and is off in the after state.

## After metrics (T26) and before/after

Measured again on 2026-12-05 after the QC round 1 fixes, with the same scripts and settings as T06 (`measure.mjs after`,
`capture.mjs after`, `crawl-links.mjs after`, `axe.mjs after`), files in `sites/lans-kitchen/audit/after/` (first T26 run
2026-12-04: Home mobile 96, LCP 2.63 s, 321,325 B, 23 requests). Check script:
`node sites/lans-kitchen/audit/compare.mjs` → 6 × PASS (Home mobile ≥ 85 and +46, a11y ≥ 90, CLS < 0.1, Menu mobile ≥ 85,
plugins ≤ 10), LCP < 2.5 s on Home: MET (2.48 s); Menu mobile LCP 2.93 s is still above it. `axe.mjs` now runs with `reducedMotion: 'reduce'` (the after state fades
sections in while scrolling; the before state has no motion, so its frozen result is unaffected).

| Page | Device | Performance | Accessibility | SEO | Best practices | LCP | CLS | FCP | TBT | Total weight | Requests |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Home `/` | mobile | **97** (runs 97 / 97 / 97) | 100 | 100 | 100 | 2.48 s | 0 | 1.5 s | 0 ms | 319,187 B | 21 |
| Home `/` | desktop | 100 | 100 | 100 | 100 | 0.62 s | 0 | 0.36 s | 0 ms | 621,092 B | 23 |
| Menu `/menu/` | mobile | 94 (94 / 94 / 94) | 100 | 100 | 100 | 2.93 s | 0 | 1.8 s | 0 ms | 390,040 B | 19 |
| Menu `/menu/` | desktop | 100 | 100 | 100 | 100 | 0.58 s | 0 | 0.4 s | 0 ms | 390,040 B | 19 |

| Measure (Home, mobile unless stated) | Before (T06, frozen) | After (T26) | Source |
| --- | --- | --- | --- |
| Performance | 51 | 97 | `metrics.json` |
| Accessibility | 97 | 100 | `metrics.json` |
| LCP | 159.98 s | 2.48 s | `metrics.json` |
| CLS | 0.153 | 0 | `metrics.json` |
| Total page weight | 30,197,779 B | 319,187 B | `metrics.json` |
| Requests | 66 | 21 | `metrics.json` |
| Active plugins (without SQLite drop-in and simulator) | 15 | 6 | `metrics.json` → `plugins` |
| Font families rendered | 6 | 2 (Lora, Nunito Sans) | `capture.json` |
| Dead internal links | 2 | 0 | `links.json` |
| Console errors (Home) | 1 | 0 | `capture.json` |
| axe serious/critical rules (Home + Menu, 2 widths) | 8 | 0 (and 0 rules violated on all 10 public pages × 2 widths) | `axe.json` |
| Page width at 375 px | 1,110 px | 375 px | `capture.json` |
| Reservation notification delivered | no | yes (local mail log: `[Lan's Kitchen] New reservation – LK-2026153`) | T04 test / T23 test |

The "before" column is a deliberately rebuilt old site (real old plugin versions plus the `lk-legacy` simulator, including
the extra slider and the late announcement bar added in the T06 calibration). Local Lighthouse numbers, not PageSpeed
Insights. Screenshots: `audit/before/` and `audit/after/` × `home`/`menu` × `desktop` (1280 px)/`mobile` (375 px).

## QC round 1 fixes (2026-12-05)

QC round 1 (`sites/lans-kitchen/handoff/QC-REPORT.md`) found that the first "after" screenshots showed a layout bug: the
child theme's stylesheet was printed BEFORE Elementor's `frontend.min.css`, so Elementor's `.e-con` rules (padding, margin,
gap, border radius, overflow) won over the layout classes at equal specificity and every section lost its spacing (Home
1280 px was 4,088 px tall instead of about 5,072 px in the wireframe). Fixed at the root: `lk-child` now enqueues its CSS
after Elementor (priority 30); Home 1280 px is 5,000 px tall (wireframe 5,072 px) and every Elementor page follows its wireframe again at 360–1440 px. The
`audit/after/*.png` screenshots and the numbers above were taken again after the fix (the "before" files are untouched).
Other fixes in the same round: time trap that works on cached pages (signed stamp fetched from an uncached REST route),
underlined links in text (axe `link-in-text-block` on `/catering/`; `axe.mjs after` now scans all 10 public pages),
WebP sub-size over 150 KB re-encoded, four unused Elementor stylesheets not printed on static pages and the Menu header
image preloaded (Home LCP 2.63 → 2.48 s). Details per bug: `sites/lans-kitchen/handoff/BUILD-LOG.md` ("Fix QC r1").
