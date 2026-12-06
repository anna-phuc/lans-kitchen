# QC report – Lan's Kitchen (lans-kitchen) · QC vòng 1 (trạng thái SAU)

## Tóm tắt
- Site ở trạng thái SAU (`lk_seed_state = after`), 6 plugin bật (elementor, lk-core, limit-login-attempts-reloaded, two-factor, updraftplus, wp-super-cache). Admin: không có env `WP_ADMIN_USER`/`WP_ADMIN_PASSWORD` trong môi trường nên mọi mục cần đăng nhập ghi "chờ người dùng/QC có tài khoản"; `.env` không được đọc.
- Bài kiểm lần này khác QC trước ở chỗ: đo computed style và chụp toàn trang ở 360/375/768/1024/1280/1440 rồi so với `design/shots/*.png`. Kết quả: **lỗi bố cục lớn chung cho mọi trang dựng bằng Elementor** (BUG-001…004): CSS của child theme bị `.e-con` của Elementor ghi đè nên toàn bộ padding section và khoảng cách cột = 0. Số đo (Lighthouse, scrollWidth, H1, form, mail) đều đạt, nhưng giao diện không giống wireframe. Ảnh "sau" mà Builder nhúng vào audit và case study (`audit/after/home-desktop.png`) cũng đã có lỗi này.
- Ảnh: `sites/lans-kitchen/qa/qc-r1/` (88 tệp, 37 MB): `<trang>-<rộng>.png` toàn trang, `layout-results.json` (số đo từng trang/khung hình), ảnh tương tác (`menu-open-*`, `menu-chips-sticky-*`, `menu-anchor-desserts-*`, `back-to-top-*`, `res-errors-375`, `res-success-375`, `cat-errors-375`, `cat-success-375`, `contact-errors-375`, `contact-success-375`, `nl-errors-375`, `nl-success-375`, `focus-visible-1280`).
- Script QC viết mới trong `qa/scripts/` (không sửa code site): `lk-layout.mjs` (chụp + đo), `lk-slices.mjs` (cắt lát để xem), `lk-forms.mjs` (4 form), `lk-interact.mjs`, `lk-axe.mjs`, `lk-content.mjs`. Chưa viết `qa/tests/lans-kitchen.spec.ts` dạng Playwright Test; bằng chứng lấy từ các script này (ghi chú: nợ kỹ thuật của QA).

## Tóm tắt chạy
| Lệnh | Kết quả |
| --- | --- |
| `node scripts/lk-layout.mjs` (11 trang x 6 khung hình = 66 lượt) | scrollWidth = innerWidth ở 66/66; mỗi trang 1 H1; footer demo đúng 1 lần; 0 bình luận; CLS 0.000 mọi trang; 0 lỗi console (404 chỉ có dòng "404" của chính tài nguyên). Chữ < 16 px: 0 phần tử. Ảnh méo/vỡ/thiếu alt: 0. Các cảnh báo còn lại xem BUG-011/012 (một phần là dương tính giả do honeypot ẩn, `<details>` đóng, nhãn radio; đã loại trừ khi viết bug) |
| `node scripts/lk-forms.mjs` (375 px) | 4 form PASS chức năng, xem S4-AC15/19; phát hiện BUG-005 |
| `node scripts/lk-axe.mjs` (reducedMotion, 10 trang x 375/1280) | 18/20 sạch; `/catering/` serious `link-in-text-block` x2 ở cả 2 khung hình (BUG-006) |
| `node scripts/lighthouse.mjs lans-kitchen` + 3 lượt Home/Menu | Home mobile 96/100/100/100 (Perf/A11y/BP/SEO), LCP 2,63 s, CLS 0, 321 KB; Menu mobile 94/100/100/100, LCP 2,93 s, CLS 0, 389 KB. Khớp số Builder (96, 94) |
| `bash qa/scripts/check-php-log.sh lans-kitchen` | PASS (chạy trước và sau chu kỳ state.sh) |
| `bash qa/scripts/check-mail-log.sh lans-kitchen` | 13 `.eml`, người nhận duy nhất `owner@lans-kitchen.test`, địa chỉ khách chỉ ở `Reply-To`; không có email gửi ra ngoài |
| PHPCS (`cd sites/lans-kitchen && "$WPP_PHP" vendor/bin/phpcs`) | 28/28 tệp, 0 lỗi, 0 cảnh báo (WPCS 3) |
| `seed/state.sh after` -> `before` -> `after` | exit 0 cả ba; số đếm không đổi: inquiry 13, dish 16 (before: pages 6, plugins 17; after: pages 8, plugins 6). Kết thúc ở `after`, `/`, `/menu/`, `/catering/`, `/reservations/`, `/contact/` = 200, php-log PASS |
| `node sites/lans-kitchen/audit/compare.mjs` | 6 PASS, 1 MISS (Home LCP 2,63 s > 2,5 s) |
| Bảo mật | xem C-09 |
| `node scripts/check-handoff.mjs lans-kitchen qc` | chạy sau khi ghi báo cáo, xem cuối phiên |

Ghi chú thao tác QA: chạy `lk-forms.mjs` lần hai bị cắt bởi `head` (không tạo thêm bản ghi, số đếm vẫn 13 trước đợt state.sh). Rate limit 5/10 phút không bị vượt trong lượt chính. Bản ghi thử mới của QC: #195 (đặt bàn LK-2026195), #196 (catering LK-2026196, $1,280), #197 (liên hệ "QC Fast", xem BUG-005), #198 (liên hệ), #199 (newsletter `qc.newsletter@example.com`); cộng với #136–#139, #153–#156 của Builder là 13 bản ghi cần người dùng dọn (QC không xóa).

## Tiêu chí riêng
| Mã | Kết quả | Bằng chứng |
| --- | --- | --- |
| S4-AC1 | PASS | `compare.mjs` in đủ 6 chỉ số (Perf 51->96, LCP 159,98->2,63 s, CLS 0,153->0, 30 197 779->321 325 B, 66->23 request, 15->6 plugin); số trong `docs/lans-kitchen-audit.md` (mục "After metrics" và "Before metrics") khớp `audit/before|after/metrics.json` (kiểm từng dòng). Lighthouse QC chạy lại ra 96 / 321 326 B. PSI thật = MANUAL |
| S4-AC2 | PASS | Home mobile QC đo 96 (>= 85), tăng +45 (>= 30), A11y 100 (>= 90). Chạy 3 lượt cho cùng số (Lighthouse mô phỏng). PSI thật = MANUAL |
| S4-AC3 | PASS (có lưu ý) | 8 PNG có đủ: `audit/before/` và `audit/after/` x home/menu x desktop/mobile. LƯU Ý: ảnh `audit/after/home-*.png` thể hiện lỗi bố cục BUG-001, nên phải chụp lại sau khi sửa |
| S4-AC4 | PASS | Form đặt bàn qua Playwright tạo #195 `LK-2026195`; email `20261205-001929-49271.eml`: To `owner@lans-kitchen.test`, subject có ref, thân có Name/Date (Tuesday, December 8, 2026)/Time 6:30 PM/Party 4/Phone/Email/ref; `check-php-log` PASS; liên kết: 10 URL nội bộ quét 0 chết (`lk-content.mjs`; chỉ 404 là URL thử của QC), `audit/after/links.json` dead = 0. SMTP thật = MANUAL |
| S4-AC5 | PASS | `docs/lans-kitchen-case-study.md`: Problem -> Approach -> Results -> Maintenance checklist (đúng thứ tự, tiếng Anh, ~1 trang). Nói thẳng "an old site rebuilt on purpose", "deliberately heavy, simulated", nêu việc thêm carousel + announcement bar trước khi đóng băng; LCP 159,98 s ghi là giá trị mô phỏng; nêu LCP sau chưa < 2,5 s. Số khớp audit/metrics. 0 đường dẫn `/Users/`, 0 tên cá nhân (grep). Đặt lên hub = MANUAL. LƯU Ý: "axe 8 -> 0" chỉ gồm Home + Menu; Catering có 2 lỗi serious (BUG-006) |
| S4-AC6 | PASS (đóng băng) | Kiểm trên bằng chứng `audit/before/`: `plugins.json` (15 bật), `capture.json` (font: Brush Script MT, Courier New, Georgia, Impact, Trebuchet MS + hệ thống = 6; `images_lazy` 0/22); `find seed/originals -size +3M -size -5M` = 8. Không dựng lại TRƯỚC (chỉ kiểm chu kỳ state.sh) |
| S4-AC7 | PASS (đóng băng) | `capture.json` TRƯỚC: lỗi console `$(...).slicknav is not a function`, trang 1110 px ở 375, 0 meta description, 2 H1; `links.json` 2 link chết (`/events/`, `/catering-menu-2022/`). Form cũ không gửi mail: theo T04 (đóng băng) |
| S4-AC8 | PASS | `audit/before/plugins.json` 21 mục, `links.json`, `axe.json`, `site-health.json` có; audit nêu rõ Query Monitor/Health Check không cài được (bị từ chối quyền) và dùng Site Health qua WP-CLI thay thế |
| S4-AC9 | PASS (phần tự động) | `runtime/backups/lans-kitchen/20261204-2137`, `-2138` có; audit ghi `PRAGMA integrity_check ok`, `plugin list --update=available` = 0. Restore trên staging thật = MANUAL |
| S4-AC10 | PASS | `plugin list --status=active` = 6 (<= 10). Xóa thư mục plugin = MANUAL (RELEASE.md) |
| S4-AC11 | FAIL | Font computed: chỉ `Nunito Sans` và `Lora` trên mọi trang (PASS); 6 URL cũ 200, 2 URL chết 301 (`/events/` -> `/catering/`, `/catering-menu-2022/` -> `/menu/`) PASS; lazy-load: 8/9 ảnh Home lazy, ảnh hero `fetchpriority=high` không lazy (PASS); cache WP Super Cache `X-WP-Super-Cache: Served supercache file from PHP` PASS. FAIL vì WebP > 150 KB: `lk-dining-room-1536x1024.webp` = 157 338 B (dùng ở `/reservations/`) -> BUG-008 |
| S4-AC12 | PASS | meta description 131–156 ký tự trên 10/10 URL; JSON-LD parse được: Home `Restaurant`, Menu `Menu`; 404/search `noindex`; canonical đúng. `lk_core_maybe_force_https()` và HTTPS thật = MANUAL (hosting) |
| S4-AC13 | PASS | `user list`: `lk-owner` (administrator), `lan.nguyen` (editor), không có `admin`; `two-factor` + `limit-login-attempts-reloaded` bật; `/xmlrpc.php` 403; `config get DISALLOW_FILE_EDIT` = 1; `/wp-json/wp/v2/users` 401; `/?author=1`, `/?author=2`, `/author/lan-nguyen/` -> 301 về `/`. Bật 2FA cho user thật = MANUAL |
| S4-AC14 | PASS | `docs/lans-kitchen-maintenance-checklist.md` có backup, cập nhật, uptime, form, log (đã đọc); uptime = MANUAL |
| S4-AC15 | PASS | Contact: thông báo lỗi đúng tiếng Anh ("Please enter a valid email address…", "Your message is a little short…", "Please agree to the privacy policy…"); gửi hợp lệ -> "Thank you, your message has been sent." + bản ghi #198 `lk_inquiry` (private) + email tới `owner@`; `/wp-json/wp/v2/lk_inquiry` 404; honeypot (đặt bàn) -> báo thành công giả nhưng KHÔNG tạo bản ghi; 0 `#respond`/`comment-form` trên `/` ; `default_comment_status` = closed; mọi trang `comment_status` = closed. Ngoại lệ: bẫy thời gian 3 s không chạy trên trang cache (BUG-005); xem thêm BUG-012. Xem bản ghi trong admin = chờ người dùng/QC có tài khoản |
| S4-AC16 | PASS | Newsletter 1 hàng ở 360/375/768/1024/1280/1440 mọi trang: input và nút cùng hàng, cùng chiều cao (52/52, dy 0), 0 `row-height-mismatch` ngoài dương tính giả của ô honeypot ẩn. Ảnh `home-360.png`, `about-1280.png` |
| S4-AC17 | PASS | `motion.js` = 2 371 B (<= 3 072); `reducedMotion: 'reduce'` trong mọi lượt chụp/axe; Home Lighthouse 96 (>= 85); hero không có `lk-reveal`; back to top: hiện sau khi cuộn, 52x52, bấm -> scrollY 0 và focus `main`, nằm trên thanh hành động dính (bottom 88 px so với thanh 65 px). Tắt parallax khi reduced motion chưa đo riêng |
| S4-AC18 | PASS | 1280: ảnh hero cao 733 px so với khối chữ ~540 px (>= 90%), rộng 587/1120 = 52% (>= 45%); 375: ảnh trên chữ. Lưu ý chữ dính sát mép ảnh (BUG-001), tỉ lệ thì đạt |
| S4-AC19 | PASS | `/reservations/` ref `LK-2026195`; `/catering/#quote` 40 x $32 = "Estimated from $1,280", ref `LK-2026196`, thông báo "Estimated from $1,280; our team confirms…"; guests = 5 -> lỗi "Catering is for 10 to 300 guests…"; bản ghi #195/#196 và mail trong mail-log |

## QC checklist chung
| Mã | Kết quả | Bằng chứng |
| --- | --- | --- |
| C-01 | FAIL | Kỹ thuật PASS (scrollWidth = innerWidth 66/66, chữ >= 16 px, 0 ảnh méo) nhưng bố cục lệch wireframe lớn ở mọi khung hình (BUG-001…004), vùng chạm logo < 44 px (BUG-011). Khung 1920 không nằm trong phạm vi lần này (đã đo 1440) |
| C-02 | MANUAL | Chỉ chạy Chrome. Firefox/WebKit chưa chạy; Safari iOS thật = MANUAL |
| C-03 | FAIL | Perf 96/94, CLS 0, nhưng LCP Home 2,63 s và Menu 2,93 s > 2,5 s (BUG-007; Builder đã tự khai). PSI thật = MANUAL |
| C-04 | FAIL | axe reducedMotion: 0 critical; 2 serious `link-in-text-block` ở `/catering/` (BUG-006); Lighthouse A11y 100. Tab: 10 phần tử đầu tiên có outline 3 px `#1F5FBF` (`focus-visible-1280.png`); menu mobile Escape đóng được |
| C-05 | PASS | 1 H1, 1 title, meta description, canonical, OG trên 10 URL; sitemap `/wp-sitemap.xml` 200 liệt kê 8 trang công khai (không có user, không có `lk_inquiry`); `robots.txt` có Sitemap; permalink `/%postname%/` |
| C-06 | PASS (có lưu ý) | 4 form gửi được, thông báo tiếng Anh, honeypot chặn, validate server, rate limit không bị vượt. Lưu ý BUG-005 (time-trap vô hiệu trên trang cache) |
| C-07 | PASS | 0 link chết nội bộ, 0 lỗi console JS (11 trang x 6 khung hình), php-log PASS |
| C-08 | PASS | Không "lorem ipsum", không chuỗi tiếng Việt UI lạ (chỉ tên món có chú thích tiếng Anh, theo thiết kế), 0 request tới nguồn ngoài (không Google Fonts) |
| C-09 | PASS (có lưu ý) | Xem S4-AC13. Lưu ý BUG-009: `/wp-content/debug.log` truy cập công khai (200) và `/readme.html` 200 trên server local. Mật khẩu mạnh = MANUAL (không đọc `.env`) |
| C-10 | PASS | `link[rel~=icon]` có trên 10/10 URL, `/favicon.ico` 200; 404 thiết kế riêng ("This page is not on the menu", Back to home, tìm kiếm 1 hàng); `/privacy-policy/` 200; footer "Portfolio demo website – not a real business" đúng 1 lần/trang |
| C-11 | PASS (phần đã có) | Không có email ra ngoài: 13 `.eml`, chỉ gửi `owner@lans-kitchen.test`, không có email xác nhận cho khách. Cài lại từ đầu trên máy sạch = MANUAL |

## Danh sách lỗi vòng 1 (lịch sử, đã sửa ở vòng 2)
| Mã | Mức | Trang / khung hình / trạng thái | Mô tả và số đo | Ảnh | Gợi ý sửa |
| --- | --- | --- | --- | --- | --- |
| BUG-001 | Major | Home `/`, mọi khung hình (360–1440), trạng thái mặc định | CSS `lk-child/main.css` (`.section{padding:var(--s8) 0}`, `.hero{padding…}`, `.hero-grid{gap:var(--s4)}`…) bị quy tắc `.e-con` của Elementor (`padding:var(--padding-*)` = 0, `gap` = 0) ghi đè. Computed: `.hero`, `.section`, `.strip` padding `0px`; `.hero-grid` gap `0px`; `.hero-copy` chữ dính sát mép ảnh (x = 667 = mép phải ảnh); chữ eyebrow "VIETNAMESE FAMILY KITCHEN" sát đỉnh header; dải xanh 3 điểm nổi bật chữ sát mép trên/dưới; "Kind words", "Visit us", "Catering" không có khoảng thở, thẻ chạm đáy section; ảnh catering chạm chữ (gap 0). Chiều cao trang 1280 = 4 088 px so với wireframe 5 072 px. Thiếu icon mũi tên ở nút. Wireframe: `design/shots/home-1280.png` | `qa/qc-r1/home-1280.png`, `home-1024.png`, `home-375.png`; so với `design/shots/home-1280.png`; `audit/after/home-desktop.png` | Nâng độ ưu tiên: `.e-con.section{padding-block:…}`, `.e-con.hero-grid{gap:…}` hoặc đặt biến `--padding-*`/`--gap`/`--column-gap` trong class; chụp lại audit/after sau khi sửa |
| BUG-002 | Major | `/catering/`, 375/768/1024/1280/1440 | Cùng nguyên nhân BUG-001: chữ hero ("…weddings for 10") chạm ảnh; 2 nút hero chạm đáy section; tiêu đề "Three packages…" chạm viền trên băng cát; "How it works" 3 bước dính mép section, chữ bước 1 chạm đáy băng; cột trái "Request a quote" và thẻ form chạm nhau (gap 0), eyebrow sát đỉnh. Wireframe `design/shots/catering-1280.png` có khoảng cách 64–80 px | `qa/qc-r1/catering-1280.png`, `catering-375.png` | Như BUG-001 |
| BUG-003 | Major | `/reservations/` và `/contact/`, mọi khung hình | Cột phụ (Opening hours, Good to know; Find us, Opening hours) không có padding trong: chữ sát mép panel cát (x = 640, panel trái dính thẻ form), ảnh phòng ăn chạm tiêu đề "Opening hours" (gap 0); ở 375 panel "Find us" dính đáy thẻ form (y 928) và bản đồ dính panel. Ngoài ra khối "Find us" nằm DƯỚI form ở < 1024 (wireframe DR-09: nằm trên) | `qa/qc-r1/reservations-1280.png`, `reservations-375.png`, `contact-375.png`; so `design/shots/reservations-1280.png`, `contact-375.png` | Như BUG-001 cho `.panel`/cột phụ; đổi thứ tự cột ở < 1024 |
| BUG-004 | Major | `/about/`, `/menu/` (đầu trang và dải CTA), mọi khung hình | About: ảnh hero dính ngay dưới header (top = 81), breadcrumb sát ảnh; băng "Fresh herbs…" và CTA đỏ "Come and eat with us" không có padding; CTA: tiêu đề căn trái nhưng đoạn và nút căn giữa (lệch căn lề). Menu: breadcrumb "Home / Menu" sát đáy header, CTA đỏ "Ready to eat?" cùng lỗi (tiêu đề trái, đoạn + nút giữa) | `qa/qc-r1/about-1280.png`, `menu-1280.png`; so `design/shots/about-1280.png`, `menu-1280.png` | Như BUG-001; sửa căn lề `.cta-band` |
| BUG-005 | Major | Contact (và mọi form) trên trang đã cache | Trường `lk_ts` bị đóng băng theo trang cache của WP Super Cache: cùng giá trị `1796404492.2b6f9e8ce8d3d701` ở 2 lần curl cách nhau 2 s và cách thời điểm hiện tại 345 s -> bẫy thời gian 3 s không bao giờ kích hoạt. Tái hiện: mở `/contact/`, điền và gửi ngay (không chờ) -> thông báo thành công và tạo bản ghi #197 "Message from QC Fast" + email. Vi phạm RV-202/C-06 ("bẫy thời gian") | `qa/qc-r1/contact-success-375.png`; `post list` #197 | Lấy `lk_ts` bằng JS/REST sau khi tải trang (hoặc bỏ nó khỏi trang cache), hoặc chặn cache cho trang có form; kiểm lại trên trang cache |
| BUG-006 | Major | `/catering/`, 375 và 1280 | axe serious `link-in-text-block` x2: link trong đoạn chữ chỉ phân biệt bằng màu (ví dụ "(714) 555-0142", "Browse the full menu"). Tiêu chí C-04 yêu cầu 0 serious. Audit nêu "axe 0" vì chỉ quét Home + Menu | chạy `node qa/scripts/lk-axe.mjs` | Gạch chân link trong đoạn; mở rộng `audit/axe.mjs` ra mọi trang |
| BUG-007 | Minor | Home và Menu mobile | LCP Home 2,63 s, Menu 2,93 s > 2,5 s (PLAN C-3/T23). Builder đã tự khai là do server `php -S` không nén | `audit/after/lh-*.json` và Lighthouse QC | Giữ ghi chú; đo lại bằng PSI thật trên hosting (MANUAL); có thể giảm kích thước ảnh LCP |
| BUG-008 | Minor | `/reservations/` | `uploads/2026/12/lk-dining-room-1536x1024.webp` = 157 338 B > 150 KB (S4-AC11) | `find … -size +150k` | Nén lại q thấp hơn hoặc dùng biến thể 768 w |
| BUG-009 | Minor | Server local | `/wp-content/debug.log` trả 200 (665 B), `/readme.html` 200. Trên hosting là nguy cơ lộ log | `curl -I` | Thêm vào RELEASE.md: tắt WP_DEBUG, chặn `debug.log`, xóa `readme.html` |
| BUG-010 | Minor | `/reservations/` 1024–1440 | Ô "Time" cắt chữ "Choose a tim" (3 cột hẹp ~154 px); gợi ý dưới Date / Party size xuống 3 dòng ("More than 12? Use catering.") làm 3 cột lệch chiều cao | `qa/qc-r1/reservations-1280.png` | Cho cột Time rộng hơn hoặc rút chữ "Choose time"; để hint nằm dưới cả hàng |
| BUG-011 | Minor | Mọi trang | Link logo `a.brand` cao 34 px (375) / 40 px (1024+) < 44 px; link gợi ý ở trang search (Home, Menu, Reservations…) 28 px cao | `layout-results.json` | `min-height:44px` cho `.brand` và link danh sách |
| BUG-012 | Minor | `/contact/`, `/reservations/`, `/catering/` | HTML trùng `id="_lk_nonce"` (form chính và form newsletter cùng trang) | `curl … | grep -oE ' id="…"' | sort | uniq -d` | `wp_nonce_field( …, false )` hoặc id duy nhất |
| BUG-013 | Minor | Toàn site | Lệch so với design: nút không có icon mũi tên; không có nút "Load interactive map" (design ghi là phần thêm); testimonials ở 768 chia 2+1 (thẻ lẻ); chip nhóm món ở 375 bị cắt mép phải (cuộn ngang, không có gợi ý) | `home-768.png`, `menu-chips-sticky-375.png` | Quyết định với designer; nếu bỏ thì ghi vào design.md |
| BUG-014 | Minor | `/menu/` 375 | Tên món dài + pill "House favorite" xuống dòng xấu: "Bún chả Hà / Nội" tách làm 2 dòng, dấu chấm dẫn giá co lại | `qa/qc-r1/menu-chips-sticky-375.png` | Cho pill xuống dòng riêng ở < 480 px |

## MANUAL – không đánh PASS
- Mục cần đăng nhập admin (chờ người dùng/QC có tài khoản): xem bản ghi `lk_inquiry` trong admin, Site Health, bật 2FA cho user thật, UpdraftPlus Backup Now, đăng nhập chịu giới hạn của Limit Login Attempts.
- PageSpeed Insights thật (LCP < 2,5 s), Rich Results Test (JSON-LD `Restaurant`, `Menu`), Safari iOS/Firefox/WebKit, ép HTTPS trên domain thật, SMTP thật, WP Super Cache Expert trên hosting.
- Dọn 13 bản ghi `lk_inquiry` thử (#136–#139, #153–#156, #195–#199) và plugin đã tắt (người dùng tự làm).
- Chưa đo khung 1920 và Firefox/WebKit trong vòng này.

## Vòng 2 (2026-12-05, trạng thái SAU, kiểm lại 14 bug của vòng 1)
Phần trên là bản ghi vòng 1 (giữ nguyên làm lịch sử); trạng thái hiện hành là bảng dưới. Ảnh và số đo: `sites/lans-kitchen/qa/qc-r2/` (66 ảnh toàn trang `<trang>-<rộng>.png`, `layout-results.json`, `menu-top-375.png`, `menu-dish-375.png`, `home-testimonials-768.png`, `trap-immediate-375.png`, `trap-delayed-375.png`). Script QC vòng 2 (bản sao đổi thư mục ảnh của script vòng 1, thêm 3 script nhỏ): `qa/scripts/lk-r2-layout.mjs`, `lk-r2-axe.mjs`, `lk-r2-pad.mjs`, `lk-r2-trap.mjs`, `lk-r2-misc.mjs`. Ảnh đã tự xem: Home 1280, Reservations 1280, Catering 1280, Contact 375, Menu 375 (đầu trang và món), Home 768 (đánh giá).

### Bảng BUG -> trạng thái
| Mã | Mức | Kết quả vòng 2 | Bằng chứng (cùng phép đo vòng 1) |
| --- | --- | --- | --- |
| BUG-001 | Major (đã sửa) | PASS | Computed (375 và 1280): 7 khối `.section/.hero/.strip/.band` ở Home, 0 khối padding 0; `.hero-grid` gap 40 px (1280 là 64 px cho `.split`); chiều cao Home 1280 = 5 000 px (vòng 1: 4 088; wireframe 5 072), 375 = 7 169. Ảnh `home-1280.png`: khoảng thở đúng, chữ cách ảnh, dải xanh có padding, nút có mũi tên |
| BUG-002 | Major (đã sửa) | PASS | Catering: 0/4 khối padding 0, gap 64 px; `catering-1280.png`: hero, 3 gói, 3 bước, form cách nhau đều, cột trái và thẻ form có khoảng cách; cao 3 813 px |
| BUG-003 | Major (đã sửa) | PASS | Reservations/Contact: `.panel` padding 24 px, `.side` gap 24 px; `reservations-1280.png` thẻ form, ảnh, "Opening hours", "Good to know" có đệm trong và khe; `contact-375.png`: thứ tự Find us -> giờ -> bản đồ -> form (đúng DR-09). Lưu ý ảnh chụp fullPage có thanh Call/Directions/Reserve dính chồng lên nội dung (do `position:fixed`, không phải lỗi bố cục) |
| BUG-004 | Major (đã sửa) | PASS | About/Menu: 0 khối padding 0; `.cta-band` căn `center/center` (tiêu đề và đoạn); breadcrumb có gạch chân và cách header; About 1280 = 2 726 px, Menu 1280 = 4 435 px (wireframe 2 601 / 4 390) |
| BUG-005 | Major (đã sửa) | PASS | Trang cache (`X-WP-Super-Cache: Served supercache gzip file from PHP`), HTML `value=""` + `data-lk-ts`; token đã điền sau khi tải. Gửi ngay: bị chặn, "That was quick! Please wait a few seconds…" (`lk_err=fast`); chờ 3,5 s: "Thank you, your message has been sent…". Số `lk_inquiry` 16 -> 17 (chỉ lượt hợp lệ tạo bản ghi; 2 lượt gửi, trong hạn mức). Ảnh `trap-immediate-375.png`, `trap-delayed-375.png` |
| BUG-006 | Major (đã sửa) | PASS | `lk-r2-axe.mjs` (reducedMotion, 10 trang x 375/1280): 20/20 "clean", 0 vi phạm kể cả `/catering/`; Lighthouse A11y Home 100, Menu 100 |
| BUG-007 | Minor | PARTIAL (mở, chấp nhận) | Lighthouse mobile (1 lượt): Home 97/100/100/100, LCP 2,48 s (2 477 ms, sát ngưỡng), CLS 0, 319 187 B (khớp Builder 97, 2,48 s); Menu 94/100/100/100, LCP 2,93 s (2 927 ms) > 2,5 s, CLS 0, 390 040 B. Trang chốt C-3 (Home) đạt; Menu vẫn > 2,5 s do server `php -S` không nén (Builder đã khai) -> đo PSI thật trên hosting = MANUAL |
| BUG-008 | Minor | PASS | `find runtime/lans-kitchen -path '*uploads*' -name '*.webp' -size +150k` = 0 tệp |
| BUG-009 | Minor | PASS (có lưu ý) | `/wp-content/debug.log`, `/.ht.sqlite`, `/wp-config.php`, `/.env`, `/.git/config`, `/xmlrpc.php` = 403; `/wp-json/wp/v2/users` = 401. `/readme.html` và `/license.txt` vẫn 200 ở local; hướng dẫn chặn trong RELEASE.md mục 5b (việc của hosting) |
| BUG-010 | Minor | PASS | `reservations-1280.png`: Date + Time một hàng, "Choose a time" hiện đủ, Party size hàng riêng, mỗi hint 1 dòng |
| BUG-011 | Minor | PASS | `a.brand` cao 48 px ở 375 và 1280 (vòng 1: 34/40); 6 link kết quả tìm kiếm cao 48 px. `lk-r2-layout` còn `tap<44` chỉ ở ô honeypot ẩn và link "Privacy Policy"/"request catering"/số điện thoại nội dòng trong đoạn (loại trừ như vòng 1, WCAG 2.5.8 cho phép link trong câu) |
| BUG-012 | Minor | PASS | `grep -oE ' id="…"' | sort | uniq -d` rỗng trên 8 URL (/, menu, catering, reservations, contact, about, privacy-policy, about-this-project) |
| BUG-013 | Minor | PASS | Nút CTA có mũi tên (Home, Catering); `[data-map-load]` có trên Contact, 0 request openstreetmap trước khi bấm; Home 768: đánh giá hết hàng đẹp (2 thẻ + thẻ 3 xuống hàng); Menu 375: chip "Drinks" lộ một phần cùng bóng mờ báo còn cuộn |
| BUG-014 | Minor | PASS | `menu-dish-375.png`: "Bún chả Hà Nội ····· $16.00" một dòng, pill "House favorite" ở dòng riêng, chấm dẫn giá không co |

### Hồi quy
| Hạng mục | Kết quả |
| --- | --- |
| Tràn ngang | `lk-r2-layout`: 11 trang (10 URL công khai + 404) x 6 khung (360/375/768/1024/1280/1440 = 66 lượt) có scrollWidth = innerWidth ở 66/66 (gồm 768 và 1024 cho Home, Menu, Reservations, Contact) |
| H1 và footer demo | 1 H1 và đúng 1 dòng "Portfolio demo website" ở 66/66; 0 khối bình luận; font computed chỉ `Nunito Sans`, `Lora` |
| Padding section | Mọi section có padding khác 0 ở 375 và 1280 trên Home, Catering, Reservations, Contact, About, Menu (`lk-r2-pad.mjs`) |
| axe | 0 vi phạm (critical/serious/khác) trên 10 trang x 2 khung với reducedMotion |
| Console và CLS | 0 lỗi console (chỉ dòng 404 của trang 404 thử); CLS 0,000 ở mọi lượt |
| PHP log | `check-php-log.sh`: PASS (C-07) |
| Cảnh báo bố cục còn lại | `overlap`, `row-height-mismatch`, `cb-misaligned`, `overflow-x` do skip link, ô honeypot ngoài màn hình, `<details>` đóng ("Add an occasion or note"), nhãn radio gói: dương tính giả như vòng 1; ảnh `reservations-1280.png`, `catering-1280.png` không thấy chồng lấn |

### Kết quả tiêu chí sau vòng 2
- S4-AC3 (ảnh sau): ảnh `audit/after/*` đã chụp lại; Home 1280 của QC khớp bố cục sửa -> PASS không còn lưu ý.
- S4-AC11: WebP > 150 KB = 0 -> PASS.
- S4-AC15 và C-06: bẫy thời gian hoạt động trên trang cache -> PASS không còn lưu ý.
- C-01 (bố cục): PASS ở 360–1440 (khung 1920 và Firefox/WebKit chưa chạy, như vòng 1); C-04: axe 0 serious, PASS; C-03: Home Perf 97, LCP 2,48 s < 2,5 s, CLS 0 -> PASS (Menu LCP 2,93 s: BUG-007 Minor mở, PSI thật MANUAL); C-09: PASS (lưu ý readme.html local).
- Các tiêu chí còn lại giữ PASS như vòng 1; không có hồi quy.

### Bug list hiện hành (bug mới và bug còn mở)
Không có (BUG-015… không phát sinh). Bug còn mở: BUG-007 (Minor, giới hạn máy chủ local, chấp nhận), BUG-009 phần `readme.html` ở local (đã có hướng dẫn RELEASE.md). 0 Blocker, 0 Major.

### Ghi chú thao tác và MANUAL
- Bản ghi thử mới của QC vòng 2: 1 bản (liên hệ "QC Round2", `qc.r2@example.com`); `lk_inquiry` tổng 17. Người dùng dọn cùng #136–#139, #153–#156, #195–#199, #248–#250.
- Mục admin vẫn chờ (không đọc `.env`, không tạo phiên đăng nhập). PSI thật, Rich Results Test, Safari iOS, Firefox/WebKit, SMTP thật, HTTPS domain thật = MANUAL.
- Lệnh `node scripts/check-handoff.mjs lans-kitchen qc` chạy sau khi ghi báo cáo.

GATE: PASS
