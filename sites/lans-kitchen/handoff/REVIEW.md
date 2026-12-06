# Review – Lan's Kitchen (lans-kitchen) · Vòng 1

Phạm vi (dự án không dùng Git, thay cho diff): đọc toàn bộ code tự viết theo danh sách file trong BUILD-LOG –
`wp-content/plugins/lk-core/` (lk-core.php, 19 tệp `includes/`, `wpsc/static-export.php`, `assets/*.js|css`),
`wp-content/themes/lk-child/` (functions.php, header/footer/404, `template-parts/`, `inc/icons.php`, JS/CSS),
`wp-content/plugins/lk-legacy/` (bộ mô phỏng lỗi TRƯỚC), `seed/` (state.sh, setup.sh, harden.sh, perf.sh, backup.sh,
`lib/*.php`), `audit/*.mjs`, `docs/lans-kitchen-*.md`, README. Đầu vào: PLAN (GATE PASS), QC-REPORT vòng 2 (GATE PASS),
BUILD-LOG (GATE PASS, mục "Fix QC r1"). Site kiểm ở http://localhost:8884, trạng thái `lk_seed_state` = after; chỉ GET
(curl) và WP-CLI đọc; không POST, không đăng nhập, không đọc `.env`.

## Checklist
| Mục | Kết quả | Ghi chú |
| --- | --- | --- |
| Bảo mật – escape/sanitize | PASS | Mọi output qua `esc_html/esc_attr/esc_url/wp_kses` (label checkbox, hint chỉ cho `<a href>`); phcs:ignore còn lại đều có chú thích và đúng (SVG tĩnh, chuỗi đã escape). JSON-LD `wp_json_encode(... JSON_HEX_TAG)`. Meta box `lk_inquiry` chỉ đọc, `nl2br(esc_html())` |
| Bảo mật – RV-201 | PASS | Mọi trường POST qua `lk_core_post_string()` (`is_string` trước sanitize, cắt 20 000 ký tự), honeypot `lk_core_post_filled()` bắt cả `lk_website[]`. Tự kiểm bằng `wp eval-file` (file ngoài repo): `name[]` → `''`, khóa mảng → `''`, `post_int` mảng → `NULL`, honeypot mảng → `true`; debug.log không thêm dòng |
| Bảo mật – RV-202 | PASS | `lk_core_form_guard()`: nonce → honeypot (giả thành công) → token thời gian (HMAC sai → giả thành công; > 2 h → expired; < 3 s → fast) → mới `lk_core_form_trusted(true)`. Transient trạng thái lỗi và bộ đếm `fail/site` chỉ ghi khi đã trusted; `message`/`notes` không bao giờ vào transient; rate limit 5/10 phút theo HMAC của IP (IPv6 /64), không lưu IP thô |
| Bảo mật – RV-203 / CPT `lk_inquiry` | PASS | `public/publicly_queryable/show_in_rest` = false, `rewrite/query_var` false, mọi cap → `manage_options`, `create_posts` = `do_not_allow`, loại khỏi sitemap. Tự kiểm: editor `lan.nguyen` `edit_post`/`read_post` = false, khách = false; `/wp-json/wp/v2/lk_inquiry` 404; sitemap chỉ 8 trang |
| Bảo mật – QC-LK-005 (token) | PASS | `GET /wp-json/lk/v1/form-token`: `Cache-Control: no-store, no-cache, must-revalidate, max-age=0`, `Expires` 1984, `DONOTCACHEPAGE`; 3 lần curl cách 1 s → 3 giá trị khác nhau `<time>.<hmac16>`; chữ ký `hash_hmac(sha256, wp_salt('nonce'))`, so bằng `hash_equals`; TTL 7 200 s (filter). HTML 9 trang cache (`X-WP-Super-Cache: Served supercache file from PHP`) chỉ in `lk_ts value=""`. Không JS → nhận nếu honeypot rỗng + chưa quá rate limit, cờ `no_js` |
| Bảo mật – nonce, PRG, redirect | PASS | Nonce riêng từng form (`lk_core_form_<type>`), không `id` (không trùng); PRG 303 bằng `wp_safe_redirect`; URL quay lại `wp_validate_redirect` cùng host; số tham chiếu chỉ hiện khi chữ ký hợp lệ. WPSC không cache URL có query (`wp_cache_no_cache_for_get` = 1) nên trang lỗi/cảm ơn không bị cache; TTL cache 1 800 s ≤ 3 600 |
| Bảo mật – hardening | PASS | `/xmlrpc.php` 403; `/wp-json/wp/v2/users`, `/users/1`, `?rest_route=/WP/V2/users` 401; `/?author=1`, `/author/lk-owner/`, `/author/lan-nguyen/` 301 → `/` (không lộ slug); `DISALLOW_FILE_EDIT` = 1; không user `admin`; HTTPS switch chỉ redirect về host của `home_url` (không tin Host giả); `/wp-content/debug.log`, `/.ht.sqlite`, `/wp-config.php` 403 (router); `readme.html` 200 ở local → RELEASE |
| Bảo mật – bí mật, dữ liệu cá nhân | PASS | grep `sk_`/`password`/`secret`/`api_key`: chỉ `.env.example` (`STRIPE_TEST_SECRET_KEY=sk_test_` rỗng). 0 tên/email thật; doanh nghiệp, địa chỉ, SĐT (`(714) 555-0142`, `hello@example.com`) hư cấu; tác giả 8 trang công khai = `lan.nguyen` (#2, editor, hư cấu); 0 chuỗi `lk-owner` trong HTML 9 trang; `backup.sh` che salt/khóa trong `wp-config.redacted.php`; `wp user create` không in mật khẩu |
| Đúng spec / phạm vi | PASS | T01–T27 có trong BUILD-LOG với file + bằng chứng; lệch PLAN đều có lý do (plugin bật trong `seed-after.sh` thay `setup.sh`, `lk-legacy` không quét PHPCS, 6 plugin thay 7). Không thấy tính năng ngoài phạm vi (nút bản đồ OSM theo design.md, chỉ tải khi bấm) |
| Mục 7 plugin | PASS | Bật đúng 6: `elementor` (nền tảng site Elementor), `lk-core`, `updraftplus`, `two-factor`, `limit-login-attempts-reloaded`, `wp-super-cache`; 16 plugin của TRƯỚC + `lk-legacy` + `wordpress-seo` đều inactive (không xóa); bước dọn ghi RELEASE. `sqlite-database-integration` chạy dạng drop-in `db.php` (hạ tầng) |
| Không sửa theme cha / plugin bên thứ ba | PASS | Mọi tệp PHP của `hello-elementor`, `elementor`, 4 plugin cho phép có cùng mtime lúc cài (2026-12-04 21:39 / 21:47); `sites/lans-kitchen/wp-content/` chỉ có `lk-child`, `lk-core`, `lk-legacy` (symlink) |
| Quy ước | PASS | Prefix hàm/hook/hằng `lk_core_*`, `lk_child_*`, `LK_CORE_*`; option/meta `lk_*`; text domain `lk` (WPCS I18n enforce). Enqueue qua `wp_enqueue_scripts` (child priority 30 để đứng sau CSS Elementor – lý do ghi trong code), JS `defer` + footer, script form/bản đồ chỉ enqueue khi in form. Dữ liệu (CPT, taxonomy, meta, inquiry) trong plugin, theme chỉ trình bày. PHPCS (PHP 8.2.29 LocalWP) 28/28 tệp, exit 0 |
| Seed idempotent, không xóa | PASS (theo bằng chứng) | grep `rm`/`wp_delete`/`plugin delete`/`unlink`/`DROP` trong `seed/`, `audit/`: 0. Mọi bước "chỉ ghi khi khác"; BUILD-LOG + QC ghi chạy 2 lần (`seed-after.sh`: dish 16, inquiry 16 cả 2 lần) và chu kỳ `state.sh after→before→after` giữ nguyên số đếm. Reviewer không chạy lại seed (có ghi dữ liệu) |
| Chất lượng | PASS (có nit) | Hàm ngắn, có docblock; một truy vấn cho cả menu (cache meta/term được prime); không `var_dump`/`print_r`/`error_log`/`console.log`. Nit N1–N6 bên dưới |
| Ngôn ngữ & nội dung | PASS | en_US, USD; 0 "lorem ipsum" trong `wp-content`, `seed`, docs; 9 trang: 1 H1, 1 meta description, 0 khối bình luận, 0 request Google Fonts; footer "Portfolio demo website – not a real business" đúng 1 lần/trang (cả 404); ảnh: 16 `<img>` trên 6 trang đều có alt khác rỗng, ảnh LCP không lazy + `fetchpriority="high"`; nguồn ảnh Unsplash trong README + `design/assets/CREDITS.md` |
| Đường dẫn tuyệt đối | PASS | `grep -rIl "/Users/\|/private/" sites/lans-kitchen docs/lans-kitchen-*.md` (trừ `.env`, `vendor`): chỉ 3 dòng trong PLAN/BUILD-LOG/QC-REPORT ghi chính câu lệnh grep/luật (được bỏ qua theo giao việc); 0 trong JSON Lighthouse/axe, ảnh, code, docs |
| Tự kiểm lại tiêu chí QC | PASS | Xem bảng dưới (9 tiêu chí QC đánh PASS, kết quả khớp QC) |

## Tự kiểm lại tiêu chí QC đã PASS
| Tiêu chí | Lệnh (Reviewer chạy lại) | Kết quả |
| --- | --- | --- |
| S4-AC2 / C-03 (Home) | `cd qa && node scripts/lighthouse.mjs lans-kitchen` | Home mobile Performance 97 (≥ 85, TRƯỚC 51 → +46), Accessibility 100 – khớp QC r2 |
| S4-AC1 | `node sites/lans-kitchen/audit/compare.mjs` | 6 PASS + MET LCP 2,48 s; số khớp bảng case study |
| C-07 | `bash qa/scripts/check-php-log.sh lans-kitchen` (trước và sau `eval-file` của Reviewer) | ✓ PASS, debug.log giữ 6 dòng |
| T25 PHPCS | `"$PHP" vendor/bin/phpcs` (LocalWP PHP 8.2.29) | 28/28, exit 0 |
| S4-AC12 / C-05 | curl 8 trang + sitemap/robots + `?s=pho` + 404 | 1 meta description/trang; canonical + og:url; JSON-LD Home 1 khối `Restaurant`, Menu 16 `MenuItem`; search và 404 `noindex, follow`; sitemap 8 trang (không user, không inquiry/dish); robots không chặn site |
| S4-AC13 / C-09 | curl + `wp user list`, `wp config get DISALLOW_FILE_EDIT` | xmlrpc 403, users REST 401 (3 biến thể), author 301 → `/`, `lk-owner`/`lan.nguyen`, không `admin`, DISALLOW_FILE_EDIT = 1 |
| S4-AC10 | `wp plugin list --skip-update-check` | 6 plugin bật (≤ 10) |
| S4-AC11 | `find runtime/.../uploads -name '*.webp' -size +150k`, `find seed/images ...` | 0 và 0 (24 WebP trong `seed/images/`) |
| C-10 / S4-AC15 (phần GET) | curl 9 URL | footer demo 1 lần, `/privacy-policy/` 200, 404 thiết kế riêng, 0 form bình luận, `default_comment_status` = closed, mọi trang `comment_status` = closed |

## Yêu cầu sửa
Không có mục Blocker/Major/Minor. Các nit dưới đây không chặn gate; Builder có thể sửa ở đợt bảo trì sau.

| Mã | Mức | File:dòng | Vấn đề | Gợi ý sửa |
| --- | --- | --- | --- | --- |
| RV-1 | Nit | `wp-content/themes/lk-child/footer.php:34` | Giờ mở cửa ở footer là chuỗi cứng "Tue–Sun 11 AM–9 PM / Closed Monday", trong khi `lk-core/includes/business.php:5` ghi đây là nguồn duy nhất cho footer; đổi filter `lk_core_opening_hours` thì footer lệch | Dựng chuỗi từ `lk_core_opening_hours()` + `lk_core_format_time()` (giữ fallback khi lk-core tắt) |
| RV-2 | Nit | `wp-content/plugins/lk-core/includes/performance.php:21-22` | Docblock trỏ tới `includes/wpsc-static-export.php`, tệp thật là `wpsc/static-export.php` | Sửa chú thích |
| RV-3 | Nit | `seed/state.sh:4` | Chú thích "7 plugins" ở trạng thái after; thực tế 6 | Sửa thành 6 |
| RV-4 | Nit | `wp-content/plugins/lk-core/includes/form-newsletter.php:84` | Tìm email trùng cả trong `trash`: nếu chủ site bỏ một subscriber vào thùng rác, người đó đăng ký lại sẽ được báo "on the list" nhưng không có bản ghi mới | Bỏ `trash` khỏi `post_status` (hoặc khôi phục bản ghi cũ) |
| RV-5 | Nit | `wp-content/plugins/lk-core/includes/hardening.php:152-156` | HSTS gửi ở `send_headers`, nên trang do WP Super Cache phục vụ từ cache không có header này | Trên hosting đặt HSTS và redirect HTTPS ở tầng web server (đã ghi vào RELEASE.md mục 5) |
| RV-6 | Nit | `docs/lans-kitchen-audit.md:116`, `handoff/PLAN.md`, `handoff/BUILD-LOG.md` | Tên đăng nhập quản trị local `lk-owner` xuất hiện trong tài liệu sẽ nằm trong repo công khai (không có trong bản tĩnh). Không phải lỗi với bản local, nhưng nếu dựng bản WP thật trên hosting thì không nên dùng lại login này | Trên hosting tạo admin với login khác (đã ghi vào RELEASE.md) |
| RV-7 | Nit | `sites/lans-kitchen/qa/qc-r1/`, `qa/qc-r2/` | 73 MB ảnh QC không nằm trong `.gitignore`, sẽ vào repo | Người dùng quyết định: thêm `sites/*/qa/qc-r*/` vào `.gitignore` hoặc giữ làm bằng chứng (ghi RELEASE.md) |

Ghi chú (không phải lỗi):
- `lk-legacy` không qua PHPCS và có hành vi xấu có chủ đích (output buffer, form giả thành công); đang tắt ở SAU, có nonce ở form cũ. Không được đưa lên hosting thật (ghi RELEASE.md).
- BUG-007 (Menu mobile LCP 2,93 s trên `php -S` không nén) giữ mức Minor đã chấp nhận; case study nêu rõ số thật và việc đo PSI sau deploy.
- Reviewer đã cập nhật README (mục Screenshots) và RELEASE.md (số đo cũ 96 / 2,63 s ở mục WP Super Cache) – chỉ tài liệu, không sửa code.

## Kết luận
Code tự viết đạt chuẩn bảo mật của dự án (RV-201/202/203, QC-LK-005), đúng quy ước prefix/text domain/enqueue, dữ liệu nằm trong plugin, không sửa theme cha/plugin bên thứ ba, đúng mục 7 về plugin, không lộ thông tin cá nhân hay login quản trị trên trang công khai. Các tiêu chí QC tự kiểm lại đều khớp. 0 Blocker, 0 Major, 0 Minor; 7 nit không chặn. Bước tiếp: orchestrator xuất bản tĩnh `bash scripts/static-export.sh lans-kitchen` và điền mục kiểm bản tĩnh trong RELEASE.md.

GATE: APPROVED
