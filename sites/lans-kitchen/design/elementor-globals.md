# Elementor Kit globals - Lan's Kitchen (AFTER)

Applied by `seed/lib/elementor-after.php` through `wp eval-file` into the active Kit (`elementor_active_kit`). Free Elementor only (no Pro).

## Global Colors (5)
| ID | Title | HEX | Use in widgets |
| --- | --- | --- | --- |
| `lk_primary` | Chili red | `#B22D1B` | Button background, links, eyebrow text |
| `lk_secondary` | Herb green | `#2F5D3A` | Highlight strip background, icon colour |
| `lk_text` | Coffee brown | `#2B1D16` | Headings, body text, secondary button border |
| `lk_accent` | Turmeric gold | `#F2B33D` | Accents on dark sections only |
| `lk_bg` | Cream | `#FBF5EA` | Section background |

Sand (`#F3E7D3`), muted text (`#65534A`), borders and footer green live as CSS variables in `lk-child/assets/css/main.css`; set them on sections with the CSS Classes field (`lk-section-alt`, `lk-band`) so no widget carries a hard-coded HEX.

## Global Typography (2 families)
| Title | Family | Weight | Size (mobile / 768 / 1280) | Line-height |
| --- | --- | --- | --- | --- |
| Heading 1 / Display | Lora | 700 | 40 / 50 / 58 px | 1.08 |
| Heading 2 | Lora | 600 | 28 / 34 / 36 px | 1.18 |
| Heading 3 | Lora | 600 | 22 / 24 / 24 px | 1.18 |
| Lead | Nunito Sans | 400 | 19 / 20 / 20 px | 1.6 |
| Body | Nunito Sans | 400 | 17 px | 1.65 |
| Button / label / eyebrow | Nunito Sans | 700 | 16 px (eyebrow uppercase, 0.1em) | 1.3 |

Rules for the Builder:
- Never set a font family, size or colour on a single widget. Use the global reference. `typography_font_family` count of distinct values in `_elementor_data` must be 0 (the Kit supplies the fonts).
- Turn off Elementor's own Google Fonts loading (Settings > Advanced > Google Fonts = Disable) and load the self-hosted woff2 from `lk-child`.
- Disable default Elementor colours/fonts for the Kit (Settings > Features) so only these 5 colours and 2 families appear in the pickers.
- Container: boxed width 1200 px, gap 24 px; breakpoints 375 / 768 / 1024 / 1280 (add custom breakpoints if the free version allows, otherwise mobile/tablet defaults plus `lk-child` CSS).
- Widgets that are enough for every page: Container, Heading, Text Editor, Image, Button, Shortcode, HTML. Avoid Slides, Carousel, Testimonial widgets (weight, JS).
- Fallback (PLAN mục 8, item 7): if Elementor cannot meet the Lighthouse targets, build Home and Menu as PHP templates in `lk-child` using the same CSS classes as the wireframes (they are written to be portable: every class name in `design/wireframes/*.html` can move to a template unchanged).
