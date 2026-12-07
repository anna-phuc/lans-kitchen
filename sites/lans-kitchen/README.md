# Lan's Kitchen – maintenance and redesign case study

Portfolio demo website – not a real business. Lan's Kitchen is a fictional Vietnamese family restaurant in
Westminster, California (en_US, prices in USD). The project shows website maintenance and redesign on one
WordPress site with two states that can be switched with one command:

- **Before**: the old site, rebuilt on purpose with typical problems (15 active plugins in older versions, two sliders,
  two SEO plugins, 3–5 MB images, five hard-coded fonts, broken mobile menu, a reservation form that never notifies
  anyone, dead links, no meta description). Built by `seed/install-before.sh` + `seed/seed-before.sh` and the defect
  simulator plugin `lk-legacy`. Its official numbers are the frozen files in `audit/before/` (T06).
- **After**: backup, updates, plugin clean-up (6 active plugins), WebP images, Elementor Global Colors/Fonts, child theme
  `lk-child`, data plugin `lk-core` (menu data, schema, SEO tags, forms, redirects, hardening), page cache.
  Numbers in `audit/after/` (T26).

Results (Home, mobile, Lighthouse median of 3 local runs): Performance 51 → 97, LCP 159.98 s → 2.48 s,
30.2 MB → 0.32 MB, 66 → 21 requests, 15 → 6 plugins. Details: `docs/lans-kitchen-audit.md`,
case study: `docs/lans-kitchen-case-study.md`, monthly checklist: `docs/lans-kitchen-maintenance-checklist.md`.

Local URL: http://localhost:8884 (WordPress + SQLite, PHP 8.2 from LocalWP, no Docker, no MySQL, no Git in the build).

Static preview (Vercel, the "after" site – forms are a demo there: they validate and confirm but send and store nothing): https://lans-kitchen.vercel.app/

## Demo

- Static copy (Vercel, after state): https://lans-kitchen.vercel.app/ – pages and content; the reservation, catering,
  contact and newsletter forms are a demo there (they validate and confirm but send and store nothing), and site search is not available.
- The full WordPress version, with working forms and search, runs locally: see *Run it locally* in the [repository README](../../README.md).

## Screenshots

Before and after, captured with Playwright at 1280 px (desktop) and 375 px (mobile) by `audit/capture.mjs`.

| | Before | After |
| --- | --- | --- |
| Home, desktop | ![Home before, 1280 px](audit/before/home-desktop.png) | ![Home after, 1280 px](audit/after/home-desktop.png) |
| Home, mobile | ![Home before, 375 px](audit/before/home-mobile.png) | ![Home after, 375 px](audit/after/home-mobile.png) |
| Menu, desktop | ![Menu before, 1280 px](audit/before/menu-desktop.png) | ![Menu after, 1280 px](audit/after/menu-desktop.png) |
| Menu, mobile | ![Menu before, 375 px](audit/before/menu-mobile.png) | ![Menu after, 375 px](audit/after/menu-mobile.png) |

## Install from scratch (local)

Run from the project root (the folder that contains `scripts/`). The four plugins UpdraftPlus, Two Factor,
Limit Login Attempts Reloaded and WP Super Cache must already be in `runtime/lans-kitchen/wp-content/plugins/` (the owner
installs them from wordpress.org; the seed scripts only activate and configure them).

```bash
bash scripts/setup-site.sh lans-kitchen          # WordPress core, SQLite, admin user, symlinks of lk-child/lk-core/lk-legacy
bash scripts/serve.sh lans-kitchen               # keep running in its own terminal tab
bash sites/lans-kitchen/seed/setup.sh            # locale, timezone, permalinks, comments off, author user, wp-config flags
bash sites/lans-kitchen/seed/fetch-originals.sh  # heavy original photos for the "before" state (not committed)
bash sites/lans-kitchen/seed/state.sh before     # old plugin stack, Hello Elementor, messy pages (installs old plugin versions from wordpress.org when missing)
bash sites/lans-kitchen/seed/state.sh after      # the redesign (ends here)
```

`state.sh after` runs `cleanup-plugins.sh` and `seed-after.sh`, which builds WebP images (`build-optimized.sh`,
`import-optimized.sh`), dishes, pages, menus, Elementor layouts, then `updraftplus-local.sh` (local backups only),
`harden.sh` (login limits, 2FA plugin, DISALLOW_FILE_EDIT) and `perf.sh` (Elementor options, hero phone crops,
WP Super Cache in simple mode).

Every script can be run again; it only changes what differs and never deletes anything (plugins are deactivated,
pages are moved to draft, layouts are overwritten with revisions kept). The admin login is stored in
`sites/lans-kitchen/.env` (not committed).

### Switching states

```bash
bash sites/lans-kitchen/seed/state.sh before   # rebuild the old site (e.g. to take new screenshots)
bash sites/lans-kitchen/seed/state.sh after    # back to the redesign
```

Plugin versions are never downgraded, so a rebuilt "before" runs the updated plugin versions; the frozen numbers in
`audit/before/` stay the reference. In the before state WP Super Cache stays active with caching switched off.

### Measuring

```bash
node sites/lans-kitchen/audit/measure.mjs after --force   # Lighthouse, Home + Menu, mobile + desktop, 3 runs each
node sites/lans-kitchen/audit/capture.mjs after --force   # screenshots 1280 / 375 px + facts
node sites/lans-kitchen/audit/crawl-links.mjs after --force
node sites/lans-kitchen/audit/axe.mjs after --force
node sites/lans-kitchen/audit/compare.mjs                  # before/after table + PASS/FAIL
```

The scripts refuse to measure when the site is not in the requested state (option `lk_seed_state`) and never overwrite
the frozen files without `--force`. They need Playwright, Lighthouse and axe from `qa/node_modules`.

### Coding standards

```bash
cd sites/lans-kitchen
source ../../scripts/env.sh
"$WPP_PHP" /Applications/Local.app/Contents/Resources/extraResources/bin/composer/composer.phar install
"$WPP_PHP" vendor/bin/phpcs      # WPCS 3 on lk-child and lk-core: 0 errors, 0 warnings
```

`lk-legacy` is not scanned: it is the defect simulator and breaks things on purpose.

## Own code

| Path | What |
| --- | --- |
| `wp-content/themes/lk-child/` | Child theme of Hello Elementor: header, footer, 404, design tokens, self-hosted fonts, motion (hover, reveal, back to top, parallax; off with reduced motion), hero preload and phone crop |
| `wp-content/plugins/lk-core/` | Dishes (`lk_dish`, `lk_course`), shortcodes (`[lk_menu]`, `[lk_featured_dishes]`, `[lk_hours]`, `[lk_map]`), meta description + Open Graph, JSON-LD `Restaurant` / `Menu`, author privacy, forms (reservation, catering quote with estimate, contact, newsletter) stored as private `lk_inquiry` and sent to the admin address, redirects, HTTPS switch, XML-RPC off, REST users hidden, jQuery/Elementor script trimming, Elementor widgets in the "Lan's Kitchen" category (`elementor/`), SEO box (title + description), "Restaurant detail" format for the block editor |
| `wp-content/plugins/lk-core/wpsc/static-export.php` | WP Super Cache add-on: no cache for the local static export |
| `wp-content/plugins/lk-legacy/` | Defect simulator for the before state (case study only, off in the after state; never upload it to a live host) |
| `seed/` | Setup, state switch, content, image, hardening and performance scripts |
| `audit/` | Measurement scripts and the before/after evidence |

Plugins used in the after state: Elementor (free), UpdraftPlus, Two Factor, Limit Login Attempts Reloaded,
WP Super Cache (+ SQLite Database Integration as infrastructure). No paid plugin, no external service, no account.

## Editing content in wp-admin

| What | Where |
| --- | --- |
| Restaurant name, address, phone, email, directions link, map point | **Settings → Lan's Kitchen** → Restaurant |
| Opening days and hours, last table | Settings → Lan's Kitchen → Opening hours (hours table, footer, page sentences, reservation time slots, JSON-LD) |
| Party size limits, days ahead for online booking | Settings → Lan's Kitchen → Table reservations |
| Catering guest limits and the packages (name, price per person, summary, included items, "Most popular") | Settings → Lan's Kitchen → Catering: one row per package, an empty row adds one, "Remove" takes one off (up to 6). The Catering page cards and the quote form estimate read the same rows |
| Footer about text, newsletter heading and text, copyright line (`{year}` = current year) | Settings → Lan's Kitchen → Footer. The demo notice is fixed on purpose |
| Dishes, prices, dietary labels, courses | Dishes, Dishes → Courses |
| Page text and layout | Pages → Edit with Elementor (widgets of the "Lan's Kitchen" category, see below) |
| Privacy Policy, About this project | Pages → Edit (block editor: Group "prose" with Paragraph, Heading, List and Table blocks) |
| Logo | Appearance → Customize → Site Identity → Logo. Without a logo the header and footer show the drawn bowl and the Site Title |
| Brand name in header/footer | Settings → General → Site Title (the last word is the coloured one: "Lan's *Kitchen*") |
| SEO title and meta description of a page | Pages → Edit → box **SEO** below the content (also for Elementor pages). Empty = page title + site name / automatic description |
| Menus | Appearance → Menus (Primary = header, "Footer (Lan's Kitchen)" = footer). Hello's unused "Footer" location is hidden; the old menu is kept |
| Reusable sections | Elementor → Templates → Saved Templates: "Lan’s Kitchen – CTA: Reserve a table", "– Guest reviews", "– Inner page hero" (insert from the folder icon in the Elementor editor) |
| Form messages from guests | Inquiries |

**Elementor widgets "Lan's Kitchen"** (panel category, lk-core). The page layouts use no HTML widget.

| Widget | Used for | How to edit |
| --- | --- | --- |
| Eyebrow label | small red label above headings (optional shorter phone text, optional city from Settings) | click the text on the canvas and type |
| Plain heading | panel titles ("Find us", "Opening hours", "Good to know") | on the canvas |
| Feature list | green strip of Home, value cards of About (icon, title, text) | on the canvas; items in the panel list (add, duplicate, drag, remove) |
| Guest reviews | review cards (quote, name, place, stars) | on the canvas; items in the panel list |
| Numbered steps | "How it works" on Catering | on the canvas; drag to reorder, numbers follow |
| Story text | long text in the reading column (About) | on the canvas with the text toolbar |
| Note box | allergy note of the Menu page (icon, text, anchor `allergies`) | on the canvas |
| Business detail | one fact of Settings → Lan's Kitchen with text before/after (hero hours line, "Last table is seated at …") | panel; the value itself in Settings |
| Breadcrumb (automatic) | "Home / page title" | automatic (page title and parents) |
| Find us | address, phone, email, Call button, directions | Settings → Lan's Kitchen; the panel switches parts on/off |
| Good to know list | short policy lines; may contain links and `[lk_*]` shortcodes, shown as values in the editor too | panel list |
| Dietary labels legend | "Labels: Vegetarian · …" on the Menu page | labels = dish labels; texts in the panel |

**Block editor – "Restaurant detail".** In a paragraph, heading or list item, the toolbar button with the shop icon
inserts a restaurant detail (phone, email, address, hours…) as a highlighted token. The live page always shows the
current value of Settings → Lan's Kitchen; the token text in the editor is the value at the time it was inserted.

Seed and your edits: `seed/seed-after.sh` re-saves a layout, a Saved Template, a plain page or a meta description only
while it is still exactly what the seed wrote; anything edited in wp-admin is kept (the seed prints a warning).

Invalid values (bad email, closing before opening, minimum above maximum, price 0) are refused with a message and the
previous value is kept. Saving the settings empties the WP Super Cache page cache, so every page shows the new values.

Info shortcodes (lk-core) put these facts into any page, so they are never typed twice. They work in the block
editor and in Elementor Text Editor, Shortcode, HTML and "Good to know list" widgets (prefer the "Business detail"
widget: its editor preview shows the real value):

| Shortcode | Output |
| --- | --- |
| `[lk_phone]`, `[lk_phone link="yes"]` | (714) 555-0142, or a call link |
| `[lk_call class="btn secondary"]…[/lk_call]` | call link around any content |
| `[lk_email]`, `[lk_email link="yes"]` | email, or a mailto link |
| `[lk_address]`, `format="lines"`, `format="city"`, `name="yes"` | 123 Demo Street, Westminster, CA 92683 |
| `[lk_directions class="link-arrow"]…[/lk_directions]` | directions link (new tab) |
| `[lk_hours_text]`, `closed="yes"` | Open Tuesday to Sunday, 11:00 AM to 9:00 PM (. Closed Monday.) |
| `[lk_last_seating]` | 8:30 PM |
| `[lk_limit field="guests_min"]` (`guests_max`, `party_min`, `party_max`, `days_ahead`) | 10 |
| `[lk_price_from]` | $24, the cheapest catering package |
| `[lk_hours]`, `[lk_contact_list]`, `[lk_map]`, `[lk_catering_packages]`, `[lk_featured_dishes]`, `[lk_menu]` | blocks built from the same data |
| `[lk_reservation_form]`, `[lk_catering_form]`, `[lk_contact_form]`, `[lk_newsletter_form]` | the forms |

The meta descriptions (box SEO, meta `lk_meta_description`) may use the same shortcodes; the SEO title is meta
`lk_seo_title`.

## Image credits

All photos are from Unsplash (Unsplash License, https://unsplash.com/license: free to use, attribution
appreciated). Full list with the "after" usage: `design/assets/CREDITS.md`. Fonts (Lora, Nunito Sans, OFL 1.1),
logo and icons: see the same file.

### Before-state originals (`seed/originals/`, not committed)

`seed/fetch-originals.sh` builds eight heavy JPEG "camera originals" (3–4 MiB, 5000 px long side) for the
before state. The list is `seed/data/originals.tsv`. Each file is the credited Unsplash photo from
`design/assets/` (downloaded by the Designer with GET from images.unsplash.com), upscaled with PHP GD and saved
at high JPEG quality with a light grain layer, to reproduce an unoptimised upload. A row can also carry a direct
images.unsplash.com / images.pexels.com URL, which the script downloads with GET instead.

| File | Photographer | Source page |
| --- | --- | --- |
| catering-flash-before.jpg | Jamie Trinh | https://unsplash.com/photos/pHQKkShMNyQ |
| hero-family-table.jpg | Khuc Le Thanh Danh | https://unsplash.com/photos/nOG5RGMmEKk |
| pho-bo.jpg | You Le | https://unsplash.com/photos/i5OO8PJQ-HY |
| bun-cha.jpg | Thomas Hoang | https://unsplash.com/photos/YC8i6bBGiZk |
| banh-xeo.jpg | Vincent Yap | https://unsplash.com/photos/fh22kPiZobM |
| cha-gio.jpg | You Le | https://unsplash.com/photos/5wWAIfnx1rM |
| dining-room.jpg | Jelezniac Bianca | https://unsplash.com/photos/3rAXuDp3pVs |
| kitchen-seasoning.jpg | Louis Hansel | https://unsplash.com/photos/zk5vJ8Duw9k |
