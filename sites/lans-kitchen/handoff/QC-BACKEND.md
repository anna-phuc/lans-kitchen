# QC-BACKEND – lans-kitchen (khả năng quản trị nội dung trong wp-admin)

Vòng kiểm bổ sung theo yêu cầu chủ dự án, sau Reviewer APPROVED. Phạm vi: Hello Elementor + `lk-child` + plugin `lk-core`, site local cổng 8884, trạng thái "after". Phương pháp: grep code child theme + plugin, đọc dữ liệu thật bằng WP-CLI (`post meta get`, `option get`, `menu item list`, `eval`), thử sửa tạm trong backend rồi khôi phục. Không chạy `seed/state.sh`. Chưa mở trình duyệt vào wp-admin/Elementor editor (bằng chứng ở mức dữ liệu + render).

## Tóm tắt

1. Thực đơn là điểm mạnh: 16 món là CPT `lk_dish` (giá, tên tiếng Việt, nhãn ăn kiêng, nổi bật trong hộp "Dish details"), nhóm theo taxonomy `lk_course`; chứng minh đổi giá Phở bò 15 → 16.50 trong backend thì `/menu/` và Home đổi, khôi phục xong về `$15.00`.
2. Nội dung 6 trang chính nằm trong `_elementor_data` (sửa bằng Elementor); chứng minh đổi H1 Contact + meta description đổi ở front, md5 dữ liệu khôi phục trùng khớp. Privacy và About this project là HTML thường (không Elementor).
3. Thông tin quán (địa chỉ, điện thoại, email, giờ mở cửa, giờ nhận bàn cuối, giới hạn khách) và 3 gói catering (tên, giá, quyền lợi) là mảng PHP cứng, không có màn hình quản trị (BE-LK-01, 02). Footer in thêm dòng giờ "Tue–Sun 11 AM–9 PM" cứng, không đọc từ cùng nguồn giờ (BE-LK-03).
4. Header và footer là template PHP của child theme (không Theme Builder); chỉ menu sửa được ở Appearance → Menus. Đoạn giới thiệu footer, copyright "© 2026", nút "Reserve a table" là chuỗi cứng.
5. Gutenberg: site không có bài viết blog; không có pattern, `wp_block` hay Saved Template nào; shortcode `lk-core` (10 cái) chèn được vào Gutenberg và Elementor. Kết luận Câu 2: "Một phần" (shortcode có, template/pattern chưa).

## Câu 1 – Bảng khối nội dung

Ghi chú nguồn: EL = `_elementor_data`; META = post meta; CPT = custom post type; PHP = mảng/chuỗi cứng trong code; `__()` = chuỗi giao diện chung (chỉ sửa qua bản dịch hoặc code).

### Header, footer, menu, thành phần chung

| Khối | Nguồn dữ liệu | Vị trí sửa / file:line | Đánh giá |
| --- | --- | --- | --- |
| Header (logo, menu, nút Reserve a table, nút Explore mobile) | Template PHP `themes/lk-child/header.php` | Không có Theme Builder. Menu: Appearance → Menus → "Primary" (vị trí `menu-1`, 6 mục, chỉ cấp 1) | Menu OK |
| Logo / tên thương hiệu | PHP: SVG + `__("Lan's")`/`__('Kitchen')` `header.php:25-27`, `footer.php:24-27`; `custom_logo` trống, không được dùng | Chỉ sửa code | BE-LK-06 |
| Nút "Reserve a table" (chữ) | `__()` `header.php:30,38`; link tự tìm trang slug `reservations` `functions.php:480-483` | Link theo trang, chữ chỉ sửa code | Nit |
| Footer: đoạn giới thiệu "Family recipes from central Vietnam…" | `__()` cứng `footer.php:28` | Chỉ sửa code | BE-LK-03 |
| Footer: Visit us (địa chỉ, điện thoại) | PHP mảng `plugins/lk-core/includes/business.php:20-43` qua `lk_child_business()` | Chỉ filter `lk_core_business` hoặc sửa code | BE-LK-01 |
| Footer: giờ "Tue–Sun 11 AM–9 PM / Closed Monday" | `__()` cứng `footer.php:34`, KHÔNG đọc `lk_core_opening_hours()` | Chỉ sửa code; lệch nguồn so với bảng giờ ở Home/Contact | BE-LK-03 |
| Footer: Explore | Menu "Footer" (vị trí `footer`, 6 mục) | Appearance → Menus → Footer | OK |
| Footer: cột newsletter (tiêu đề, mô tả) | `__()` `template-parts/newsletter.php:17-18`; form shortcode lk-core | Chỉ sửa code | BE-LK-03 |
| Footer: dòng demo + "© 2026 Lan's Kitchen. Prices in US dollars." | `__()` cứng `footer.php:49-50` (năm cố định) | Chỉ sửa code; dòng demo bắt buộc theo CLAUDE.md nên chấp nhận được | Nit |
| Thanh hành động mobile (Call, Directions, Reserve) | PHP: điện thoại + link directions từ business.php | Chỉ sửa code | BE-LK-01 |
| Menu location thừa | Vị trí `menu-2` "Footer" của Hello có menu "Footer menu (old site)" nhưng theme không in | Nhầm lẫn khi quản trị | Nit |
| Tên site / tagline | OPT `blogname`, `blogdescription` | Settings → General | OK |
| Màu, font | Elementor Kit (post 7) | Elementor → Site Settings | OK |
| 404, kết quả tìm kiếm | `__()` `404.php:20-32`, `template-parts/search.php:17-41` | Chỉ sửa qua bản dịch/code | Chấp nhận (chuỗi UI) |

### Trang công khai

| Trang | Khối | Nguồn | Vị trí sửa / file:line |
| --- | --- | --- | --- |
| Home (20) | Ảnh hero (id 91, srcset mobile do theme tạo) | EL widget Image | Pages → Home → Elementor → Image |
| Home | Eyebrow, H1, lead, 2 nút + link, dòng "Open Tuesday to Sunday, 11:00 AM to 9:00 PM" | EL (heading, text-editor, button; eyebrow và dòng giờ là widget HTML) | Elementor; giờ gõ tay trong HTML (BE-LK-04) |
| Home | Dải đặc điểm "Slow broth…", review khách, khối Catering, khối Visit us (heading, text) | EL (HTML + heading/text-editor + button) | Elementor (nhiều phần là HTML Code, BE-LK-05) |
| Home | 6 món "What to order first" | Shortcode `[lk_featured_dishes slugs="pho-bo,…"]` → CPT `lk_dish` (giá, tên, ảnh, excerpt) | Dishes → món; danh sách món chọn theo slug nằm trong attr shortcode của widget Shortcode |
| Home | Giờ mở cửa, danh sách liên hệ, bản đồ | Shortcode `[lk_hours]`, `[lk_contact_list]`, `[lk_map]` → PHP business.php; tọa độ bản đồ `shortcodes.php:348-359` | Shortcode đặt trong Elementor; NỘI DUNG chỉ sửa code (BE-LK-01) |
| Home | Dải newsletter (heading, text) + form | EL + shortcode `[lk_newsletter_form context="band"]` | Elementor |
| Menu (24) | Ảnh nền, H1, mô tả, chú giải nhãn, ghi chú dị ứng, dải CTA | EL (heading, text-editor, HTML, button) | Elementor |
| Menu | Tên món, tên Việt, mô tả, giá, ảnh, nhãn ăn kiêng, "House favorite" | CPT `lk_dish`: title, content, excerpt, thumbnail; META `lk_price`, `lk_name_vi`, `lk_dietary`, `lk_featured` | Dishes → Add/Edit → hộp "Dish details" (`includes/meta-boxes.php:22-60`) |
| Menu | Nhóm món (Starters, Mains, Desserts, Drinks) + ghi chú nhóm | Taxonomy `lk_course` (tên, mô tả) | Dishes → Courses |
| Menu | Danh sách "Lan's picks" (3 món) + tiêu đề "Not sure what to order?" | Attr shortcode `[lk_menu picks="pho-bo,bun-cha,bo-luc-lac"]`; tiêu đề mặc định `__()` `shortcodes.php:175` | Sửa attr trong widget Shortcode |
| Menu | Nhãn ăn kiêng (Vegetarian, Gluten-free, Spicy, Peanuts) | PHP `lk_core_dietary_labels()` `includes/post-types.php:22` | Chỉ sửa code (đủ cho nhu cầu hiện tại); phần chú giải ở trang là HTML tay trùng lặp |
| Reservations (32) | H1, mô tả, giờ, "Last table is seated at 8:30 PM", "Good to know" (HTML), ảnh | EL | Elementor; giờ gõ tay trùng PHP (BE-LK-04) |
| Reservations | Form đặt bàn `[lk_reservation_form]`: ô giờ 30 phút từ giờ mở cửa đến giờ nhận cuối, số khách 1–12, đặt trước 90 ngày | PHP: `form-reservation.php:31-46` (slot theo `lk_core_opening_hours`), `:69-75` (1–12), `:82-84` (90 ngày) | Chỉ sửa code/filter (BE-LK-01) |
| Reservations | Nhãn form, gợi ý, thông báo | `__()` trong `form-reservation.php`, `forms.php` | Chuỗi UI |
| Catering (28) | H1, mô tả, 2 nút, ảnh, tiêu đề "Three packages…", các bước "How it works" | EL | Elementor |
| Catering | 3 gói: tên, giá/người, tóm tắt, quyền lợi, "Most popular" | PHP mảng `includes/form-catering.php:36-60` | KHÔNG sửa được trong admin (BE-LK-02) |
| Catering | Giới hạn khách 10–300, mặc định 40, công thức ước tính | PHP `form-catering.php:90-96` (trang cũng ghi "Minimum 10 guests" gõ tay trong Elementor) | Chỉ sửa code (BE-LK-02) |
| Catering | Form báo giá `[lk_catering_form]` | PHP + `__()` | Chỉ sửa code |
| About (36) | H1, câu chuyện, ảnh, "Fresh herbs…" (HTML), CTA | EL | Elementor |
| Contact (40) | H1, mô tả, form liên hệ `[lk_contact_form]`, "Find us" (tên, địa chỉ, điện thoại, email: widget HTML), giờ, bản đồ, câu "Open Tuesday to Sunday…" | EL + shortcode | Elementor; địa chỉ/điện thoại/giờ gõ tay trong HTML, trùng PHP (BE-LK-04) |
| Privacy Policy (3), About this project (120) | Toàn bộ văn bản | `post_content` HTML (`<div class="prose">`), không Elementor, không block markup | Pages → … → Edit (hiện thành một khối Classic/HTML trong Gutenberg) |
| Form | Người nhận email | OPT `admin_email` (filter `lk_core_form_recipient`) | Settings → General |
| Form | Lượt gửi của khách | CPT `lk_inquiry` (không public, show_ui=1) | Menu admin Inquiries |
| SEO title | Tự sinh từ tiêu đề trang + tên site (core) | Đổi tiêu đề trang; không có trường SEO title | Nit |
| SEO meta description | META `lk_meta_description` (8/8 trang đã có), mặc định lấy excerpt/nội dung | Không có hộp nhập; chỉ qua Custom Fields (block editor) hoặc REST; Elementor không có chỗ; không đăng ký cho `lk_dish` | BE-LK-07 |
| JSON-LD Restaurant/Menu | PHP từ business.php + CPT | Theo nguồn | Phụ thuộc BE-LK-01 |

### Bằng chứng sửa trong backend rồi front đổi (đã khôi phục)

Giá trị gốc: dish `pho-bo` (ID 78) `lk_price` = `15` (front `$15.00`); trang Contact (ID 40) `_elementor_data` md5 `5258ee1401ff03dc0f749dae65c0032d`, H1 "Say hello", `lk_meta_description` md5 `91a88942c43396bda7c7a2fe3a48ca1a` (`Contact Lan's Kitchen at 123 Demo Street…`).

- Sửa bằng `wp eval`: `update_post_meta(78,"lk_price","16.50")`; `update_post_meta(40,"lk_meta_description","QC TEMP description")`; thay `"title":"Say hello"` bằng `"title":"QC TEMP heading"` trong `_elementor_data` (replaced=1); `wp_cache_clear_cache()`; `wp elementor flush-css` (Success).
- curl sau sửa: `/contact/` H1 `QC TEMP heading`, meta `QC TEMP description`; `/menu/` giá Phở bò `$16.50`; Home thẻ Phở bò `$16.50`.
- Khôi phục: `lk_price` = `15`, meta description về giá trị gốc, heading về "Say hello" (restored=1), xóa cache, flush-css. Kiểm lại: md5 `_elementor_data` `5258ee14…2d` (trùng), md5 meta description `91a88942…` (trùng), `lk_price` = 15, curl: H1 "Say hello", meta description gốc, `/menu/` `$15.00`.
- Không chạy `seed/state.sh`, không sửa gì khác.

### Mức nhân bản dữ kiện (`wp eval`)

Số điện thoại `555-0142` gõ tay trong dữ liệu Elementor: Menu 1, Catering 1, Reservations 1, Contact 3 (cộng PHP business.php, meta description Contact và fallback `lk_child_business()` `functions.php:459-473`). Chữ giờ mở cửa ("Tuesday to Sunday", "11:00 AM", "8:30 PM"): Home 2, Reservations 2, Contact 2, thêm footer cứng. Sửa giờ hay số điện thoại phải đổi ~12 chỗ ở 3 loại nguồn khác nhau.

## Câu 2 – Gutenberg và tái sử dụng

| Hạng mục | Kết quả | Bằng chứng |
| --- | --- | --- |
| Bài viết (News/blog) | Site KHÔNG có bài viết công khai (chỉ "Hello world!" nháp); theme có sẵn `template-parts/single.php` cho bài viết. `post` vẫn dùng block editor | `post list`: không có `post` publish |
| Editor của trang | Elementor (6 trang, template mặc định); Privacy và About this project là HTML thường mở bằng block editor. `elementor_cpt_support` chưa đặt (mặc định page, post) | dump; `get_option` |
| Món ăn `lk_dish` | Block editor (supports `editor`, `show_in_rest` true); không Elementor | `use_block_editor_for_post_type('lk_dish')` = true |
| classic-editor / filter | Plugin classic-editor CÀI nhưng INACTIVE; không có filter `use_block_editor_for_post`; filter trên post type chỉ có `_disable_block_editor_for_navigation_post_type` (core). Block editor không bị tắt | `plugin list`; `$wp_filter` |
| CPT / taxonomy `show_in_rest` = false | `lk_inquiry` (nội bộ, đúng ý), `elementor_component`, `e_global_class`, `e_default_style`, `llar_digest_day`; taxonomy `elementor_library_type`, `elementor_library_category`. `lk_dish` và `lk_course` = true | `get_post_types`, `get_taxonomies` |
| Pattern / synced pattern / block tùy biến | Không: 0 `wp_block`, 0 pattern `lk*`, không `register_block_type`, không `patterns/`, không `theme.json` | `post list --post_type=wp_block`; registry; grep |
| Elementor Saved Templates | KHÔNG có (chỉ "Default Kit"). Không có section nào (CTA đặt bàn, hero, review) lưu để chèn lại | `post list elementor_library` |
| Shortcode tự viết chèn vào page/post bất kỳ | Có. 10 shortcode: `lk_menu`, `lk_featured_dishes`, `lk_hours`, `lk_contact_list`, `lk_map`, `lk_catering_packages`, `lk_catering_form`, `lk_reservation_form`, `lk_contact_form`, `lk_newsletter_form` | `do_shortcode()` mỗi cái ra HTML đúng (bảng giờ, thẻ món có giá, gói catering, các form) |
| Dùng được trong Gutenberg | Có: `apply_filters('the_content','<!-- wp:shortcode -->[lk_hours]…[lk_featured_dishes limit="2"]…[lk_catering_packages]…')` → có `<table>`, 9 thẻ `card`, `pkgs`. (`do_blocks()` đơn thuần không chạy shortcode, đó là hành vi core) | `wp eval` |
| Dùng được trong Elementor | Có, widget Shortcode (đã dùng ở Home, Menu, Contact, Catering, Reservations) | dump |

Kết luận Câu 2: **Một phần.** Shortcode đủ dùng ở cả hai editor và dữ liệu món là CPT tái sử dụng tốt. Nhưng chưa có Saved Template nào để chèn lại khối Elementor (CTA đặt bàn lặp ở Home, About, Menu; khối review; hero), và chưa có pattern cho Gutenberg. Site không có blog nên phần Gutenberg ít quan trọng.

Đề xuất:
1. Lưu 3 Saved Template Elementor từ trang hiện có: "CTA đặt bàn" (Home/About/Menu), "Khối review", "Hero trang con" (breadcrumb + H1 + lead). Làm trong admin, 1 giờ, không cần code.
2. Nếu sau này thêm blog: đăng ký 1–2 pattern ("Callout đặt bàn", "Bảng gói catering" dùng shortcode) bằng `register_block_pattern()` trong lk-core, 1–2 giờ.
3. Chuyển Privacy/About this project sang block markup (mở trong Gutenberg và lưu một lần) để sửa như khối thay vì khối Classic. 0,5 giờ.

## Danh sách lỗi

| Mã | Mức | Mô tả | Bằng chứng | Đề xuất sửa |
| --- | --- | --- | --- | --- |
| BE-LK-01 | Major | Thông tin quán (tên, địa chỉ, điện thoại, email, link chỉ đường, giờ mở cửa, giờ nhận bàn cuối, giới hạn khách và ngày đặt trước, tọa độ bản đồ) là hằng PHP, không có trang cài đặt. Đổi địa chỉ hoặc giờ phải sửa code hoặc viết filter | `plugins/lk-core/includes/business.php:20-43,50-57`; `form-reservation.php:69-84`; `shortcodes.php:348-359`; không có `register_setting`/`add_options_page`/`customize_register` | Trang Settings → Restaurant (Settings API) lưu option `lk_business`, `lk_core_business()` đọc option trước, mặc định sau. Công sức 3–4 giờ |
| BE-LK-02 | Major | 3 gói catering (tên, giá/người, tóm tắt, quyền lợi, "Most popular") và giới hạn khách 10–300 là mảng PHP cứng; giá ảnh hưởng ước tính trong form và nội dung hiển thị trên trang Catering. Chủ quán không đổi giá được | `plugins/lk-core/includes/form-catering.php:36-60,90-96` | Chuyển gói thành CPT `lk_package` (giống `lk_dish`) hoặc option + màn hình quản trị; shortcode đọc từ đó. Công sức 3–4 giờ |
| BE-LK-03 | Major | Văn bản kinh doanh hiển thị là chuỗi cứng trong footer: đoạn giới thiệu, giờ "Tue–Sun 11 AM–9 PM / Closed Monday" (không đọc từ `lk_core_opening_hours()`, nên đổi giờ trong filter thì footer vẫn sai), copyright "© 2026", tiêu đề/mô tả newsletter | `themes/lk-child/footer.php:28,34,49-50`; `template-parts/newsletter.php:17-18` | Footer: in giờ qua `lk_hours_summary()` từ cùng nguồn giờ; đoạn giới thiệu/newsletter lấy từ Customizer hoặc option; năm bằng `wp_date('Y')`. Công sức 2 giờ. Dòng demo giữ cứng (bắt buộc), ghi README |
| BE-LK-04 | Minor | Dữ kiện nhân bản gõ tay trong Elementor (điện thoại 6 chỗ, giờ 6 chỗ, địa chỉ ở "Find us", "Minimum 10 guests", "Parties of 1…") và trùng PHP; đổi một nơi sẽ lệch nơi khác | đo bằng `wp eval` ở trên; dump Elementor trang 40, 32, 28, 24, 20 | Dùng shortcode `[lk_phone]`, `[lk_address]` trong widget Shortcode; sau BE-LK-01 chỉ còn một nguồn. 1–2 giờ |
| BE-LK-05 | Minor | Nhiều khối có cấu trúc nằm trong widget HTML (breadcrumb, eyebrow, dải đặc điểm, review, bước "How it works", "Find us", "Good to know"), sửa phải vào HTML Code thay vì widget trực quan | dump Elementor: nhiều widget `html` ở Home, Contact, Reservations, Catering, Menu | Chuyển các khối văn bản sang Heading/Text Editor/Icon List; hoặc ghi hướng dẫn. 2 giờ |
| BE-LK-06 | Minor | Logo/tên thương hiệu (SVG + chữ) cứng trong PHP, bỏ qua Custom Logo (`custom_logo` trống) | `header.php:25-27`; `footer.php:24-27`; `get_theme_mod('custom_logo')` | Dùng `has_custom_logo()` rồi mới đến SVG mặc định. 0,5 giờ |
| BE-LK-07 | Minor | Meta description không có ô nhập trong admin (chỉ meta đăng ký cho `page`, REST/Custom Fields); không có cho `lk_dish`; Elementor không có chỗ nhập; SEO title không có trường riêng | `includes/seo.php:36-50` (chỉ `page`); `meta-boxes.php:22` chỉ cho `lk_dish` (không có description) | Thêm meta box "SEO description" cho `page` (và `lk_dish`). 1 giờ |
| BE-LK-08 | Minor | Privacy Policy và About this project lưu HTML thô (`<div class="prose">`), không block markup và không Elementor; trong Gutenberg hiện thành một khối Classic/HTML nên không sửa theo khối được | `post get 3`, `post get 120` | Mở và lưu lại trong block editor hoặc dựng bằng Elementor. 0,5 giờ |
| BE-LK-09 | Nit | Chưa có Saved Template/pattern nào để tái sử dụng khối (Câu 2) | Câu 2 | Xem đề xuất Câu 2 |
| BE-LK-10 | Nit | Vị trí menu `menu-2` của Hello chứa "Footer menu (old site)" nhưng theme không in; vị trí `footer` mới mới đúng. Dễ gây nhầm lẫn khi quản trị | `menu location list` | Gỡ menu cũ khỏi `menu-2` hoặc ghi chú trong README (QC không sửa) |

Không có lỗi PHP: `bash qa/scripts/check-php-log.sh lans-kitchen` → `C-07 PASS – không có PHP warning/notice/fatal`.

Kết luận vòng 1 (cũ): FAIL – 8 bug (3 Major, còn lại Minor/Nit). Xem vòng 2 bên dưới.

## Vòng 2 – kiểm lại sau sửa (2026-12-05)

Phạm vi: BE-LK-01…03 (Major) sau khi lk-core 0.3.0 thêm Settings (thông tin quán, gói catering, footer). Môi trường: http://localhost:8884. Không chạy `seed/state.sh`. Script QC: `qa/scripts/be-r2-lib.mjs`, `be-r2-lk-admin.mjs`, `be-r2-akd-elementor.mjs` (dùng cho cả LK qua biến BASE/POST), `be-r2-regress.mjs` (tài khoản nạp từ biến môi trường, không in).

### 1. Ba bug Major – ĐÃ ĐÓNG (WP-CLI + curl, có khôi phục)

| Bug | Sửa tạm | curl sau xóa cache (WP Super Cache) | Khôi phục |
| --- | --- | --- | --- |
| BE-LK-01 | `wp option patch update lk_site_settings phone "(714) 555-0199"`; `closes 22:00` | Home, Menu, Catering, Reservations 2×`555-0199`, Contact 5×, 0×`555-0142`; giờ "10 PM/10:00 PM" ở cả 5 trang | `option update … --format=json < bản sao lưu`: md5 `4cdb02df…` trùng; curl: `555-0142` trở lại (Home 2×, Contact 5×) |
| BE-LK-02 | `option patch update lk_site_settings packages 1 price 35` (Signature 32 → 35) | Catering: `data-price="35"` 1×, "$35" 4×; (form ước tính xem mục 2) | curl: `data-price="24"` có, 0×`data-price="35"` |
| BE-LK-03 | `option patch update lk_site_settings footer_about "QC2 footer intro"` | footer mới ở 5/5 trang; giờ footer đổi theo `closes` | curl 0 chuỗi "QC2" |
| Giá trị sai | `option patch update lk_site_settings email not-an-email` | email vẫn `hello@example.com` | – |

### 2. Kiểm trên giao diện wp-admin (Playwright, đã đăng nhập)

| Việc | Kết quả |
| --- | --- |
| Settings › Lan's Kitchen | PASS: H1 "Lan's Kitchen settings", 62 trường, 0 lỗi console |
| Lưu hợp lệ (điện thoại `(714) 555-0188`, đóng cửa 22:00, giới thiệu footer, giá Signature 35) | PASS: "Settings saved."; Home/Catering/Contact/Reservations: 0×số cũ, số mới đúng chỗ, giới thiệu footer mới, "10 PM" |
| Catering và form ước tính | PASS: sau khi lưu giá 35, Catering có `data-price="35"` (1), "$35" (4); chọn gói thứ 2 + 20 khách → form ước tính hiện "$700" |
| Giá trị sai (tắt validate phía trình duyệt để thử máy chủ: email "not-an-email"; guests_min 500; giá gói = 0) | PASS: 3 thông báo (`Please enter a valid email address. The previous one was kept.`; `The smallest number must not be larger than the preselected one… The previous limits were kept.`; `Package "Signature" needs a price per person between 1 and 10,000 whole dollars. Its previous price was kept.`); mở lại: email `hello@example.com`, guests_min `10`, giá `35` (giá hợp lệ ngay trước đó) giữ nguyên |
| Khôi phục bằng form | PASS: Home 2×`555-0142`, 0×số thử, 0 "QC2"; Catering `data-price="32"` có, 0×`35`; option md5 `4cdb02df…` trùng bản gốc |
| Elementor editor Home (ID 20) và Catering (ID 28), không lưu | PASS: 33 và 12 widget; 0 shortcode thô; điện thoại `(714) 555-0142`, giờ 11:00 AM–9:00 PM, giá `$15…$24` hiện đúng; 0 lỗi console, 0 request lỗi |
| Không bấm Update/Publish | Đúng |

Sự cố trong lượt QC (không phải lỗi site): lần chạy đầu của script `be-r2-lk-admin.mjs` bị lỗi selector (`noValidate`) sau bước lưu hợp lệ; QC đã khôi phục option bằng WP-CLI từ bản sao lưu (md5 trùng), sửa script, chạy lại toàn bộ.

### 3. Hồi quy front (375 và 1280)

`/`, `/contact/`, `/menu/`, `/catering/`: 8/8 lượt đều 200, đúng 1 H1, 0 px tràn ngang, 0 lỗi console, 0 request lỗi, dòng demo đúng 1 lần, 0 shortcode thô. Hero Home và Catering: `fetchpriority="high"`, không `loading`. `/menu/` là trang danh sách món (không có hero; ảnh thẻ lazy như trước). Ảnh chụp: `qa/artifacts/lans-kitchen/be-r2/`.

### 4. PHPCS, log

- PHPCS (ruleset của site): exit 0, 0 lỗi 0 cảnh báo.
- `bash qa/scripts/check-php-log.sh lans-kitchen` (chạy sau toàn bộ thao tác admin): PASS.

### 5. Dữ liệu tạo trong lượt này

Không tạo post/term mới, không gửi form (không có `lk_inquiry` mới). Option `lk_site_settings` đã khôi phục (md5 trùng).

### 6. Bug mới

Không có. Các Minor vòng 1 còn lại (BE-LK-05…08) và Nit (BE-LK-09, 10) giữ nguyên, không chặn.

Gate vòng 2: PASS

## Vòng 3 – kiểm Minor/Nit và editor (2026-12-05)

Đăng nhập admin bằng cookie tạm của user ID 1 (hết hạn 1 giờ, sinh bằng WP-CLI qua `qa/helpers/wp-cookie-login.mjs`; không dùng mật khẩu, không đọc `.env`, không ghi giá trị cookie). Chỉ mở và gõ thử, không bấm Update/Publish; mỗi tài liệu mở trong tab mới nên thay đổi không được lưu. Script: `qa/scripts/be-r3-lk-editor.mjs`, `be-r3-lk-editor2.mjs`, `be-r3-regress.mjs`. Ảnh: `qa/artifacts/lans-kitchen/be-r3/`.

| Mục | Kết quả | Bằng chứng |
| --- | --- | --- |
| Elementor Home (20), Catering (28), Contact (40) | PASS | 9 / 3 / 6 widget `lk-*`, 0 widget HTML, 0 shortcode thô `[lk_`, 0 lỗi console, 0 request lỗi |
| Category "Lan's Kitchen" | PASS | Có trong panel Elements, 12 widget (`elementor-home-panel.png`) |
| Sửa trực tiếp (inline) trên canvas | PASS | `lk-reviews` (tên khách), `lk-steps` (Catering), `lk-features`, `lk-eyebrow` (Home và Catering): bấm vào chữ, gõ " QCR3" → chữ đổi ngay (`elementor-reviews-inline.png`) |
| Repeater thêm/xóa | PASS | `lk-reviews`: "Add Item" làm canvas thêm mục (6 → 8 nút đếm theo figure/blockquote), xóa lại → 6 (`elementor-reviews-repeater-add.png`) |
| Widget dữ liệu `lk-business-field` | PASS | Contact: "Open Tuesday to Sunday, 11:00 AM to 9:00 PM. Closed Monday."; Home/Catering/Contact có số điện thoại `(714) 555-xxxx` thật |
| Saved Templates 289 / 291 / 293 | PASS | Mở được trong Elementor: 3 / 4 / 4 widget, 0 shortcode thô, 0 lỗi console (289 chỉ có heading, text, nút của lõi; 291 và 293 có 2 widget `lk-*`) (`saved-template-289.png`) |
| Block editor Privacy (3), About this project (120) | PASS | 15 và 22 khối, 0 invalid, 0 `[lk_` thô, 0 lỗi console (`block-editor-3.png`, `block-editor-120.png`) |
| Hộp SEO | PASS | Cả hai trang có 2 ô (`lk_seo_title`, `lk_meta_description`) |
| Customizer | PASS | Site Identity có control "Logo" |
| Hồi quy front 375/1280 (`/`, menu, catering, reservations, about, contact, privacy-policy) | PASS | 14/14 lượt: 200, 1 H1, 0 px tràn, 0 lỗi console, 0 request lỗi, dòng demo 1 lần, 0 mã thô; hero Home, Catering, About: `fetchpriority="high"` |
| PHPCS (`phpcs.xml.dist`) | PASS | 46 file, exit 0, 0 lỗi 0 cảnh báo |
| `bash qa/scripts/check-php-log.sh lans-kitchen` | PASS | `C-07 PASS` (chạy sau toàn bộ thao tác admin) |

Minor/Nit đã đóng: BE-LK-05 (12 widget, 0 HTML), 06 (logo), 07 (SEO), 08 (Privacy/About là khối thật), 09 (3 Saved Template), 10 (`menu-2` bỏ). BE-LK-04 giữ PASS. Chờ người dùng duyệt xóa (không tính): menu "Footer menu (old site)".

### Bug mới vòng 3

Không có bug Blocker/Major/Minor. Ghi nhận (không tính): Saved Template #289 (CTA Reserve a table) dùng widget lõi (heading, text, nút), không dùng widget `lk-*`; hợp lý vì chưa có widget CTA riêng.

### Dữ liệu và ghi chú

- Không tạo post/term, không gửi form, không lưu trang. `lk_site_settings` không bị đổi.
- Console của WP admin có cảnh báo "Permissions policy violation: unload" từ lõi/Elementor khi chạy trên Chrome (không phải mã site; không tính).

Gate cũ (vòng 2): PASS

GATE: PASS
