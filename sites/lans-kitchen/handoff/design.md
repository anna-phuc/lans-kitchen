# Design – Lan's Kitchen

Hướng bản SAU: nhà hàng gia đình Việt, ấm và ngon mắt. Nền kem, chữ nâu cà phê, nút đỏ ớt, mảng xanh lá thảo mộc và điểm vàng nghệ. Tiêu đề Lora, nội dung Nunito Sans 17 px. Tiếng Anh (en_US), giá USD. Mọi file thiết kế nằm trong `sites/lans-kitchen/design/`; wireframe HTML tĩnh dùng đúng tokens, mở bằng `file://`.

Case study có hai trạng thái trên một site (PLAN mục 1): **TRƯỚC** (phần A, "xấu có chủ đích", chỉ để dựng và đo) và **SAU** (phần B, redesign chính). URL giữ nguyên giữa hai trạng thái.

---

## A. Bản TRƯỚC (giao diện cũ có lỗi, để Builder dựng bằng seed-before + `lk-legacy`)

Wireframe duy nhất: `design/wireframes/home-before.html` (ảnh chụp `design/shots/home-before-375.png` và `-1280.png`). Đây là bản tham chiếu "trông như thế nào", không phải tiêu chuẩn thiết kế. Nội dung thật (không lorem), cố ý lộn xộn. Mỗi lỗi khớp một mã DEFECT trong PLAN T04 / T07.

| Lỗi nhìn thấy | Cách thể hiện ở TRƯỚC | Mã / nơi dựng |
| --- | --- | --- |
| 5 họ font hệ thống đặt cứng từng widget | Impact (banner, nút), Trebuchet MS (thân), Courier New (menu, đoạn văn), Georgia (tiêu đề phụ), Brush Script MT (H1, chú thích slider). Mỗi widget Elementor tự đặt `typography_font_family`, `typography_font_size` | T05 `elementor-before.php`; S4-AC6 (>= 4 họ) |
| Màu hex rải rác, không có hệ thống | Bảng "DIY cũ" hợp lý (DR-08): thanh trên `#C00000` chữ Impact `#FFD200`; menu `#003399` chữ trắng Courier New; tiêu đề `#CC0000` Brush Script MT; nhãn mục nền `#FFFF99` chữ `#008000`; chữ thân `#999999` trên trắng (2.85:1, cố ý trượt AA); viền cam `#FF9900`, chân trang `#8B4513`. Hex đặt trực tiếp ở từng widget | T05 |
| Cỡ chữ nhỏ | Thân 10 đến 13 px, menu 15 px, dòng giờ mở cửa 10 px | T05; axe |
| Hai slider trùng chức năng trên một trang | Slider 1 (ML Slider, `[metaslider]`) cố định cao 460 px, ảnh bị bóp méo (`object-fit: fill`), chữ Brush Script trắng đặt thẳng lên ảnh, mũi tên `<` `>`; slide đầu dùng ảnh flash cũ `catering-flash-before.jpg`. Slider 2 (Smart Slider, `[smartslider3]`) ngay dưới, cũng cao 460 px | T03, T05 |
| Ảnh nặng, không lazy-load, không srcset, alt rỗng | Dùng ảnh gốc import từ `seed/originals/` (3 đến 5 MB), hiển thị nguyên cỡ, `alt=""`, không `width/height` hợp lý; `lk-legacy` tắt lazy-load và srcset | T02, T04 DEFECT-1 |
| Menu mobile vỡ | Menu ngang cố định rộng 1100 px không xuống dòng, tràn ngang ở 375 px (scrollWidth khoảng 980 trong wireframe); nút hamburger `=` 11 px không có handler (JS bị gỡ, 1 lỗi console có chủ đích) | T04 DEFECT-3; S4-AC7 |
| Form đặt bàn "thành công giả" | Nút cam "BOOK NOW" dẫn tới form `[lk_legacy_reservation]`; submit luôn báo "Thanks, we will confirm shortly", không lưu, không gửi mail | T04 DEFECT-4 |
| 2 link chết | "Upcoming events" (menu và thân trang) → `/events/`; "Catering menu (PDF)" → `/catering-menu-2022/` | T05, T07 |
| Không có meta description, không OG | `lk-legacy` xóa khỏi `wp_head`; thẻ `<title>` chỉ là "Lans Kitchen" | T04 DEFECT-2 |
| Bố cục | Căn giữa mọi thứ, khung viền `ridge` cam rộng 960 px cố định, ảnh thức ăn float rộng 300 px, không lưới, nút giống ảnh, không khoảng thở | T05 |
| Menu = chữ tĩnh trong widget, không có dữ liệu, không nhãn dietary | Trang `/menu/` là Text Editor widget với Courier New; giá gõ tay | T05 |
| Footer | Chữ 10 px xám trên nâu, "Copyright 2019 ... All Rights Reserved"; vẫn có dòng "Portfolio demo website – not a real business" (luật chung) | T05 |

Trang TRƯỚC KHÔNG chứa chú thích của designer (danh sách lỗi nằm ở bảng này và `docs/lans-kitchen-audit.md`; Builder không đưa chú thích vào `seed-before`). Ghi chú dựng: ảnh dùng ở TRƯỚC là các ảnh trong `design/assets/` (xem phần B; ảnh flash `catering-flash-before.jpg` chỉ dành cho TRƯỚC) dựng lại ở dạng gốc nặng theo T02; có thể dùng chính chúng làm nguồn `fetch-originals.sh`. Không cần sao chép CSS của `home-before.html` vào site, chỉ cần tái tạo cùng loại lỗi bằng widget Elementor + plugin `lk-legacy`.

---

## B. Bản SAU (redesign chính)

### Tokens (màu, font, cỡ chữ, spacing, bo góc, breakpoint) – nguồn: design/tokens.json
**Tên biến CSS = tên khóa trong `tokens.json`** (`--primary`, `--primary-dark`, `--secondary`, `--accent` = vàng nghệ, `--accent-deep`); `accent` KHÔNG BAO GIỜ là màu chữ trên nền kem. Builder dùng `design/theme.json.partial` (gộp vào `lk-child/theme.json`), `design/elementor-globals.md` (Global Colors/Fonts của Kit) và khối `:root` trong wireframe làm biến CSS cho `lk-child/assets/css/main.css`.

| Nhóm | Giá trị |
| --- | --- |
| Nền / surface / surface-alt | `#FBF5EA` (kem) / `#FFFFFF` / `#F3E7D3` (cát) |
| Chữ / chữ phụ | `#2B1D16` (nâu cà phê) / `#65534A` |
| Primary (nút chính, link, eyebrow) / hover | `#B22D1B` (đỏ ớt) / `#8E2314` |
| Secondary (xanh thảo mộc) | `#2F5D3A` (dải điểm nổi bật, tag vegetarian, dấu check) |
| Accent (vàng nghệ) | `#F2B33D` (trên nền tối; huy hiệu "Most popular" chữ `#2B1D16`); sao đánh giá `#B7791F` |
| Viền trang trí / viền ô nhập | `#E6D8C0` / `#8C7B6B` |
| Footer nền / chữ / chữ phụ | `#223528` / `#F4EBDD` / `#C5CDBF` |
| Trạng thái | success `#2F6B3F` (chữ `#1D4A2B` trên `#EAF4EC`), error `#A32A2A` (chữ `#7A1E1E` trên `#FBECEC`), focus ring `#1F5FBF` (3 px, offset 2 px) |
| Elementor Kit (5 màu) | Chili red `#B22D1B`, Herb green `#2F5D3A`, Coffee brown `#2B1D16`, Turmeric gold `#F2B33D`, Cream `#FBF5EA`; còn lại là biến CSS |
| Font | Heading **Lora** 600/700; body + UI **Nunito Sans** 400/600/700. Đúng 2 họ (S4-AC11). Không italic |
| Cỡ chữ (mobile / 768 / 1280) | sm 16/16/16, base 17/17/17, lg 19/20/20, xl 22/24/24, 2xl 28/34/36, 3xl 34/42/44, 4xl 40/50/58 (px). Không chữ nào dưới 16 px (kể cả tag, badge, hint) |
| Line-height | body 1.65, lead 1.6, UI 1.3, heading 1.18, display 1.08 |
| Spacing | bước 8 px (8, 16, 24, 32, 40, 48, 64, 80, 96); gutter 20 / 32 / 40 px; padding section 64 / 80 px |
| Bo góc | 8 (nút, input), 12 (card, panel), 20 (hero, ảnh lớn), pill 999 (chip, tag, badge) |
| Đổ bóng | card `0 1px 2px / 0 2px 8px` rất nhẹ; hover `0 14px 30px rgba(43,29,22,.16)` |
| Breakpoint | 375 / 768 / 1280 / 1920; mobile-first, media query `min-width` 768, 1024 (menu ngang, hero 2 cột, thực đơn 2 cột, bố cục chia đôi), 1280; container tối đa 1200 px |
| Độ rộng | prose 680 px; lead 640 px; wide 1200 px |
| Chạm | tối thiểu 48 px; nút 52 px; hàng newsletter 56 px (input và nút cùng 52 px bên trong) |

### Font: tự host, giấy phép mở – cách lấy file
Lora (Cyreal) và Nunito Sans (Vernon Adams, Manvel Shmavonyan, Jacques Le Bailly) đều theo **SIL Open Font License 1.1**, lấy từ CDN chính thức của Google Fonts (`fonts.gstatic.com`). Cả hai có subset **vietnamese** (kiểm bằng CSS của Google Fonts), cần cho tên món như "Bún chả Hà Nội", "Cá kho tộ". Đã tải sẵn 4 file variable woff2 (latin + vietnamese, tổng khoảng 88 KB) cùng `fonts.css` có `@font-face` + `unicode-range` trong `design/assets/fonts/`. Builder chép vào `lk-child/assets/fonts/`, preload chỉ `lora-var-latin.woff2` và `nunito-sans-var-latin.woff2`, `font-display: swap`, KHÔNG tải font từ Google khi chạy. Nếu cần tải lại: mở `https://fonts.googleapis.com/css2?family=Lora:wght@400..700&family=Nunito+Sans:wght@400..700&display=swap` bằng User-Agent trình duyệt hiện đại, lấy các URL `fonts.gstatic.com/...woff2` trong khối `/* latin */` và `/* vietnamese */`. (Đã chọn bỏ Young Serif và Figtree vì không có subset vietnamese.)

### Độ tương phản đã kiểm (công thức WCAG 2.x, tính bằng script)
| Cặp màu | Tỷ lệ | Đạt AA? |
| --- | --- | --- |
| Chữ `#2B1D16` trên nền `#FBF5EA` | 15.00:1 | Có (AAA) |
| Chữ trên trắng `#FFFFFF` | 16.28:1 | Có |
| Chữ trên cát `#F3E7D3` | 13.32:1 | Có |
| Chữ phụ `#65534A` trên nền / trắng / cát | 6.70:1 / 7.27:1 / 5.95:1 | Có |
| Link, eyebrow `#B22D1B` trên nền / trắng / cát | 5.89:1 / 6.39:1 / 5.23:1 | Có |
| Chữ trắng trên nút `#B22D1B` | 6.39:1 | Có |
| Chữ trắng trên nút hover `#8E2314` | 8.75:1 | Có |
| Link hover `#8E2314` trên nền | 8.06:1 | Có |
| Xanh thảo mộc `#2F5D3A` trên nền / cát (tag vegetarian) | 7.04:1 / 6.25:1 | Có |
| Chữ trắng trên dải xanh `#2F5D3A`; chữ phụ `#E6EFE4` trên cùng nền | 7.64:1; 6.49:1 | Có |
| Chữ footer `#F4EBDD` trên `#223528` | 11.05:1 | Có |
| Chữ phụ footer `#C5CDBF` trên `#223528` | 8.00:1 | Có |
| Vàng `#F2B33D` trên `#223528` (tiêu đề cột, chữ "Kitchen" ở footer) | 7.02:1 | Có |
| Chữ `#2B1D16` trên vàng `#F2B33D` (huy hiệu, nút trên nền tối) | 8.75:1 | Có |
| Vàng trên khung ước tính `#2B1D16` (số tiền) | 8.75:1 | Có |
| Chữ `#F4EBDD` trên khung ước tính `#2B1D16` | 13.78:1 | Có |
| Thông báo thành công `#1D4A2B` trên `#EAF4EC` | 9.02:1 | Có |
| Thông báo lỗi `#7A1E1E` trên `#FBECEC` | 9.01:1 | Có |
| Lỗi `#A32A2A` / thành công `#2F6B3F` trên nền | 6.62:1 / 5.87:1 | Có |
| Viền ô nhập `#8C7B6B` trên trắng / nền (thành phần UI, cần 3:1) | 4.07:1 / 3.75:1 | Có |
| Focus ring `#1F5FBF` trên nền (cần 3:1) | 5.61:1 | Có |
| Sao đánh giá `#B7791F` trên thẻ trắng (đồ họa, cần 3:1) | 3.64:1 | Có (chỉ dùng trên nền trắng; trên cát chỉ 2.98:1 nên KHÔNG đặt sao lên nền cát) |
| Vàng `#F2B33D` trên xanh `#2F5D3A` (icon trang trí 36 px, cần 3:1) | 4.11:1 | Có, nhưng KHÔNG dùng vàng làm chữ trên xanh thảo mộc |
| Chữ trắng trên ảnh | không đo trực tiếp | Mọi chữ trên ảnh (band newsletter, đầu trang Menu) phải nằm trên lớp phủ `#223528` 78 đến 94% (đã có trong CSS); chữ nền hiệu dụng ≥ 11:1 như dòng footer |

Viền `#E6D8C0` chỉ trang trí. Không dùng màu làm tín hiệu duy nhất: tag dietary có icon + chữ, lỗi form có icon + chữ.

### Wireframe
HTML tĩnh, CSS nhúng trong từng file (cùng một khối nguồn), nội dung tiếng Anh thật, sprite SVG nhúng cho icon, ảnh và font tham chiếu `../assets/`. Có script minh họa nhỏ (menu mobile, reveal, parallax, back to top, ước tính catering): hành vi thật do Builder viết trong `lk-child/assets/js/nav.js` và `motion.js`. Chụp bằng Playwright (full page, `reducedMotion: reduce` để thấy hết nội dung) rồi kiểm bằng script: không tràn ngang (scrollWidth = viewport) và không có chữ dưới 16 px ở 375 và 1280 trên 7 trang SAU.

| File | Trang | Ảnh chụp 375 / 1280 | Ghi chú responsive |
| --- | --- | --- | --- |
| design/wireframes/home.html | Home `/` | shots/home-375.png / home-1280.png | Hero: dưới 768 ảnh trên chữ tỷ lệ 3:2, H1 34 px, đoạn dẫn rút gọn, nút full width (nút Reserve trong hero nằm ở y = 697 trong màn 375 x 812, cao hơn thanh hành động dính đáy); thanh Call / Directions / Reserve dính đáy dưới 1024; 768 đến 1023 ảnh 4:3; từ 1024 lưới `1.1fr 1fr`, gap 40 px, ảnh bên trái kéo cao bằng khối chữ (đo ở 1280: ảnh 566 x 707 px, khối chữ 514 x 707 px, tức ảnh cao 100% khối chữ; rộng 50% vùng nội dung, 47% wrap). Dải 3 điểm nổi bật 1 / 3 cột; 6 món: thẻ ngang gọn (ảnh 112 px, ẩn mô tả) dưới 768, 2 / 3 cột từ 768 (Home 375 dài 7 237 px, trước 9 004); đánh giá 1 / 3 cột; giờ + bản đồ 1 / 2 cột; catering teaser; band newsletter có parallax |
| design/wireframes/menu.html | Menu `/menu/` | shots/menu-375.png / menu-1280.png | Đầu trang ảnh parallax kèm dòng chú giải nhãn + link "Allergy info"; thanh chip nhóm dính (sticky); dải "Lan's picks" 3 thẻ (cuộn ngang snap dưới 1024, 3 cột từ 1024); danh sách 1 cột dưới 1024, 2 cột từ 1024; dấu chấm dẫn giá; ghi chú dị ứng; CTA đặt bàn |
| design/wireframes/reservations.html | Reservations `/reservations/` | shots/reservations-375.png / -1280.png | Form `#reserve` (nhóm "Your table" ngày/giờ/số người trước, "Your details" sau, Occasion + Notes trong `<details>`) + cột phụ (ảnh phòng ăn, giờ mở cửa, chính sách) xếp dọc dưới 1024, 2 cột từ 1024. Có khối "Design reference" minh họa thông báo thành công và lỗi trường |
| design/wireframes/catering.html | Catering `/catering/` | shots/catering-375.png / -1280.png | 3 gói (1 / 3 cột, huy hiệu không bị cắt), 3 bước; form `#quote` thứ tự Guests, Package, Event date, rồi thông tin liên hệ; khung ước tính ($1,280 = 40 x $32 mặc định) dính ở cột trái từ 1024, và nằm giữa hai nhóm trường trong form dưới 1024; radio gói 1 cột "$24 / person" |
| design/wireframes/about.html | About `/about/` | shots/about-375.png / about-1280.png | Câu chuyện (cột 680 px) + 3 giá trị 1 / 3 cột + CTA đặt bàn |
| design/wireframes/contact.html | Contact `/contact/` | shots/contact-375.png / contact-1280.png | Dưới 1024 khối "Find us" (kèm nút Call và Get directions) nằm trên form; cột phụ có giờ + bản đồ tĩnh có nút tải bản đồ |
| design/wireframes/404.html | 404 | shots/404-375.png / 404-1280.png | 1 cột, "Back to home", link Menu, form tìm kiếm 1 hàng |
| design/wireframes/home-before.html | Home TRƯỚC (cố ý xấu) | shots/home-before-375.png / -1280.png | Cố ý tràn ngang 982 px ở 375 (menu vỡ) |

Trang không có wireframe riêng (About this project, Privacy Policy) dùng khung `.page-head.plain` + cột `.prose` 680 px (mẫu "Our story" ở about.html) và bảng đơn giản (bảng trước/sau rút gọn cho About this project). Không có bài blog (PLAN: chỉ trang, bình luận tắt), nên không có wireframe blog.

### Component (nút, card, form, header, footer có dòng demo)
- **Header**: cao 72 px mobile / 80 px từ 768, nền kem, viền dưới 1 px `border`. Trái: dấu bát phở có hơi nước (SVG) + chữ "Lan's **Kitchen**" (Lora 700 24 px, "Kitchen" màu primary). Giữa: menu ngang từ 1024 (Home, Menu, Catering, Reservations, About, Contact), mục hiện tại gạch chân primary 3 px, `aria-current="page"`. Phải: nút "Reserve a table" (từ 1024). Dưới 1024: nút "Explore" 48 px có `aria-expanded`/`aria-controls="mpanel"`, panel xổ full width (mục Lora 22 px, nút "Reserve a table" ở cuối), Esc đóng và trả focus về nút. Có "Skip to content". Đây là phần của `lk-child/header.php` (Hello Elementor không có Theme Builder free).
- **Nút**: chính = nền primary, chữ trắng 16 px/700, cao 52 px, padding 0 28 px, bo 8 px, hover primary-dark, tùy chọn icon arrow-right 20 px. Phụ = viền 2 px nâu, trong suốt, hover đảo màu. Trên nền tối = vàng nghệ chữ nâu. Mỗi vùng chỉ 1 nút chính. CTA chuẩn: "Reserve a table", "View full menu", "Request catering", "Request a quote", "Send message", "Back to home".
- **Món nổi bật (card, Home)**: ảnh 3:2 bo 12 px trong khung `.zoom` (`overflow: hidden`), tên Việt (Lora 22 đến 24 px) + tên Anh (16 px/600 muted), mô tả 16 px muted, tag dietary, giá Lora 19 đến 20 px/700 ở đáy card. Hover/focus-within: thẻ nâng 4 px + bóng, ảnh zoom 1.05. Mô tả dài 1 đến 2 dòng. Dữ liệu từ `[lk_featured_dishes]`; 6 món: Phở bò, Bún chả Hà Nội, Bánh xèo, Bò lúc lắc, Chả giò, Cà phê sữa đá.
- **Thực đơn có giá (Menu)**: mỗi nhóm có tiêu đề H2 + đường kẻ; mỗi món: tên Việt (H3 Lora 22 đến 24 px) + dấu chấm dẫn + giá (Lora 700), dòng tên Anh 16 px/600 muted, mô tả 17 px muted, tag. Neo `#starters`, `#mains`, `#desserts`, `#drinks` (có `scroll-margin-top`). 2 cột từ 1024. Nhãn dietary = pill 16 px/700 có icon: Vegetarian (leaf, xanh), Gluten-free (wheat-off, muted), Spicy (flame, đỏ). Ghi chú dị ứng ngay dưới danh sách. Dữ liệu `[lk_menu]` xuất đúng cấu trúc này (mỗi món là `<li>`; giá `$14.00`, 2 số lẻ).
- **Giờ mở cửa**: bảng 2 dòng (Tuesday – Sunday 11:00 AM – 9:00 PM; Monday Closed màu đỏ đậm) + dòng "Last table is seated at 8:30 PM." Dữ liệu từ hằng giờ trong `lk-core`. Dùng ở Home (Visit), Reservations, Contact, footer (dạng rút gọn "Tue–Sun 11 AM–9 PM, Closed Monday").
- **Bản đồ (tải khi bấm)**: mặc định là ảnh SVG tĩnh `design/assets/map-static.svg` (đường phố hư cấu + ghim đỏ), không có request tới nhà cung cấp bản đồ. Dưới ảnh: dòng giải thích, nút phụ "Load interactive map" (`aria-controls="map-live"`) và link "Get directions" (mở tab mới, `rel="noopener"`). Phiên bản mặc định của PLAN = chỉ SVG + link chỉ đường; nút "Load interactive map" chỉ chèn `<iframe src="openstreetmap.org/export/embed.html?...">` SAU khi bấm (không Google Maps, không cookie trước khi bấm). URL chỉ đường duy nhất cho mọi nơi: `https://www.openstreetmap.org/search?query=123%20Demo%20Street%2C%20Westminster%2C%20CA%2092683` (`target="_blank" rel="noopener"`). Điểm cần người dùng duyệt số 3.
- **Form đặt bàn** (`#reserve`, `[lk_reservation_form]`): thẻ trắng bo 12 px, trường: Full name*, Phone*, Email*, Date* (`min` = hôm nay; ghi chú "We are closed on Mondays."), Time* (select 11:00 AM đến 8:30 PM mỗi 30 phút), Party size* (1 đến 12; gợi ý "More than 12 guests? Please use catering"), Occasion, Notes (1000 ký tự), Consent*. 2 cột từ 768 cho cặp trường ngắn. Nút "Reserve a table" full width. Ẩn: nonce, dấu thời gian ký, ô honeypot (`aria-hidden`, `tabindex=-1`, ra khỏi màn hình bằng CSS). Thành công: khung xanh `role="status"` "Thank you, we have received your reservation. Your reference is LK-2026…". Lỗi: chữ đỏ + icon dưới trường, `aria-describedby`, viền đỏ 2 px; không chỉ dựa vào màu.
- **Form báo giá catering** (`#quote`, `[lk_catering_form]`): Full name*, Email*, Phone, Event date*, Guests* (10 đến 300), Package* (3 radio dạng thẻ: Classic $24, Signature $32, Banquet $42), Notes, Consent*. **Khung ước tính** (nền nâu, số Lora 44 px vàng, `role="status" aria-live="polite"`): "Estimated from $1,280" + "40 guests x $32 per person (Signature). Our team confirms the final price." JS cập nhật khi đổi gói hoặc số khách; server tính lại; không JS vẫn gửi được. Ngoài khối form: 3 thẻ gói (gói giữa có viền primary + huy hiệu vàng "Most popular") và 3 bước (số tròn primary).
- **Form liên hệ** (`[lk_contact_form]`): Name*, Email*, Topic (select), Message* (20 đến 2000), Consent*. Cùng kiểu trường với form đặt bàn.
- **Form một hàng (newsletter, tìm kiếm 404)**: nhãn "Email address" nằm trên; hàng gồm input `flex: 1` + nút "Subscribe" `white-space: nowrap`, nằm trong một khung chung (viền 2 px `border-strong`, bo 8 px, cao 56 px, `overflow: hidden`), hai phần luôn cùng chiều cao (đo 52 / 52 px ở 375 và 1280), ≥ 48 px, hoạt động từ 360 px (input khoảng 205 px ở 360 px). Vòng focus (3 px) bao quanh cả cụm bằng `:focus-within`; input không có outline riêng. Dòng nhỏ 16 px "We'll only use your email to send the newsletter." Mỗi trang chỉ có một cụm newsletter: Home dùng band (nền ảnh + lớp phủ xanh + parallax), các trang khác dùng cột trong footer (Builder dùng chung `template-parts/newsletter.php`). Form tìm kiếm 404 dùng cùng cấu trúc (nút "Search").
- **Đánh giá (Home)**: 3 thẻ trắng `<figure>` trên nền cát: 5 sao (`role="img" aria-label="5 out of 5 stars"`), trích dẫn Lora 19 đến 20 px/500, tên + thành phố. Có dòng "Sample reviews written for this demo site." (đánh giá hư cấu; KHÔNG thêm `aggregateRating` vào schema vì số liệu giả).
- **Footer**: nền `#223528`, 4 cột (logo + một câu giới thiệu; Visit us: địa chỉ, điện thoại, giờ; Explore: Menu, Catering, Reservations, About this project, Privacy Policy, Contact; Newsletter trừ ở Home). Link `#F4EBDD`, hover vàng. Thanh đáy: **"Portfolio demo website – not a real business"** (đậm; `qa/sites.json` → `footerDemo` = "Portfolio demo website") + "© 2026 Lan's Kitchen. Prices in US dollars."
- **Khác**: breadcrumb 16 px; chip nhóm (pill viền 2 px, mục đang xem nền nâu); panel cát cho phụ chú; `cta-band` đỏ ớt với nút trắng; dấu "404" Lora cỡ lớn màu primary.

### Chuyển động (cross-site mục 3; tokens ở `tokens.json` → `motion`)
Chỉ CSS + một file `motion.js` ≤ 3 KB, `defer`, không thư viện (T20). Thêm class qua trường CSS Classes của Elementor.
| Hiệu ứng | Class / thuộc tính | Hành vi |
| --- | --- | --- |
| Hover ảnh | `.zoom` bao ảnh | `scale(1.05)` 500 ms trong khung `overflow: hidden`; áp cả `:focus-within` của card |
| Thẻ nâng | `.card` (`.lk-lift`) | `translateY(-4px)` + bóng, 200 ms |
| Scroll reveal | `.lk-reveal` (chỉ hoạt động khi JS đã thêm `lk-js` vào `<html>`) | Mờ + trượt lên 18 px → rõ, 600 ms, so le 60 ms theo thứ tự. KHÔNG áp dụng cho hero, ảnh LCP, header |
| Back to top | `<button class="to-top" aria-label="Back to top">` | Hiện khi cuộn > 600 px, tròn 52 px nâu, bấm → về đầu trang rồi focus `#main` |
| Parallax | `.band > .bg[data-parallax]` (band newsletter, đầu trang Menu) | Lớp ảnh cao 130% dịch `translate3d` theo cuộn qua `requestAnimationFrame`, biên độ ≤ 10% chiều cao, listener `passive`, không dùng `background-attachment: fixed` |
| Reduced motion | `@media (prefers-reduced-motion: reduce)` | Tắt reveal (opacity 1), nâng thẻ, zoom, parallax (không transform) và cuộn mượt; JS không gắn `lk-js` |

### Logo, icon, ảnh (nơi dùng, alt gợi ý, nguồn – xem design/assets/CREDITS.md)
- `design/logo.svg`: dấu bát phở (bát đỏ ớt, viền nâu, 3 làn hơi xanh lá) + chữ "Lan's Kitchen" (Lora 700; "Kitchen" đỏ ớt). Khi dựng, header dùng SVG dấu bát + chữ HTML (như wireframe) để chữ dùng font đã tải; `logo.svg` dùng cho nơi cần ảnh liền (schema `logo`, tài liệu). Alt "Lan's Kitchen".
- `design/favicon.svg`: ô vuông bo xanh thảo mộc, bát vàng nghệ, hơi nước kem. Dùng làm `link rel="icon"`; thêm PNG 180 nếu muốn (không bắt buộc).
- `design/icons/` (22 file, 24 x 24, stroke 1.75, `currentColor`, tự vẽ kiểu Lucide): menu, close, phone, mail, map-pin, clock, calendar, users, arrow-right, arrow-up, chevron-down, leaf (vegetarian, giá trị Fresh herbs), flame (spicy), wheat-off (gluten-free), bowl (Slow broth), utensils, check, alert-circle, star, search, external-link, heart (Family). Trang trí: `aria-hidden="true"`; nút chỉ có icon phải có `aria-label`. Khuyến nghị sprite `<symbol>` inline như wireframe (không phát sinh request).
- `design/assets/map-static.svg`: bản đồ tĩnh hư cấu (alt: "Simple map: Lan's Kitchen at 123 Demo Street, Westminster, CA").
- `design/assets/` có **13 ảnh Unsplash** (12 dùng cho SAU + `catering-flash-before.jpg` chỉ dùng cho TRƯỚC) (tải GET từ images.unsplash.com, nén `sips` ≤ 250 KB, ≤ 1400 px rộng; hero 1000 x 1250). Builder tạo bản WebP ≤ 150 KB (1600 px hero và 800 px cho thẻ) theo T15:

| Ảnh | Dùng cho | Alt gợi ý |
| --- | --- | --- |
| hero-family-table.jpg | Home hero (LCP: `fetchpriority="high"`, không lazy) | "A table filled with shared Vietnamese dishes, rice and fresh herbs" |
| pho-bo.jpg | Phở bò (thẻ nổi bật) | "A blue bowl of beef noodle soup with herbs" |
| bun-cha.jpg | Bún chả Hà Nội | "Grilled pork broth, rice vermicelli and a basket of fresh herbs" |
| banh-xeo.jpg | Bánh xèo | "Two golden crispy turmeric crepes on fresh lettuce" |
| bo-luc-lac.jpg | Bò lúc lắc | "Seared beef cubes with peppers on lettuce" |
| cha-gio.jpg | Chả giò | "Crispy imperial rolls on a white plate" |
| ca-phe-sua-da.jpg | Cà phê sữa đá | "A tall glass of iced milk coffee" |
| goi-cuon.jpg | Gỏi cuốn (dự phòng cho thẻ/đầu mục Starters) | "Fresh spring rolls with dipping sauce on a wooden board" |
| goi-du-du-salad.jpg | Nền parallax đầu trang Menu (trang trí, `alt=""`) | (rỗng) |
| kitchen-seasoning.jpg | About (ảnh bếp); nền band newsletter (`alt=""`) | "A cook seasoning a dish in the open kitchen" |
| dining-room.jpg | Reservations (cột phụ), Contact | "The warm, lantern-lit dining room with wooden tables" |
| catering-spread.jpg | Catering (đầu trang), Home catering teaser | "Overhead view of a woven table laid with shared Vietnamese dishes" |
| catering-flash-before.jpg | CHỈ bản TRƯỚC (ảnh flash cũ, slide 1) | (rỗng) |

  Ảnh hero/ảnh LCP: có `width`/`height`, không `loading="lazy"`, không `lk-reveal`; mọi ảnh khác `loading="lazy"` + `width`/`height`. Không có ảnh người rõ mặt. Ảnh là ảnh minh họa thay thế (món thật chụp sau).
- Giọng văn: tiếng Anh ấm, câu ngắn, gọi khách là "you"; tên món Việt có dấu giữ nguyên (font đã có subset vietnamese). Nội dung wireframe là nội dung thật của trang (mô tả 16 món khớp tên và giá của PLAN mục 7).

### Hiệu năng và hỗ trợ build
2 họ font, 4 file khoảng 88 KB, preload 2 file latin; CSS một file nhỏ (không framework), không JS nặng; ảnh hero cố định tỷ lệ để tránh CLS (`aspect-ratio` 4/3 mobile, khung kéo giãn desktop); không slider, không widget Elementor nặng. Mục tiêu Lighthouse mobile Home ≥ 85 (T23). Chưa chạy Lighthouse ở bước thiết kế (wireframe tĩnh). Nếu Elementor không đạt, Home/Menu dựng bằng template PHP trong `lk-child` với đúng các class của wireframe (PLAN mục 8, mục 7).

### Công cụ chụp ảnh
Playwright có sẵn trong `qa/node_modules`; chromium-headless-shell của bản đó chưa cài nên chạy bằng `channel: 'chrome'` (script đặt ngoài repo, thư mục scratch). Ảnh chụp full page 375 x 812 và 1280 x 800, `reducedMotion: reduce`. Kiểm bằng script: scrollWidth = 375 và 1280 trên 7 trang SAU; không chữ < 16 px; hero ở 1280 cao đúng bằng khối chữ; hàng newsletter input/nút cùng chiều cao 52 px.

### Điểm cần người dùng duyệt
1. Hướng thị giác: kem + nâu cà phê + đỏ ớt + xanh thảo mộc + vàng nghệ; font Lora (heading) + Nunito Sans (body 17 px). Đã bỏ Young Serif/Figtree vì thiếu dấu tiếng Việt; Fraunces/Inter dành cho site XDJ nên không dùng lại.
2. Hero: ảnh bên trái (bàn ăn gia đình, dọc 4:5), lưới `1.1fr 1fr`; mobile ảnh 4:3 trên chữ.
3. Bản đồ: mặc định ảnh SVG tĩnh + link "Get directions" đúng PLAN; nút "Load interactive map" (nhúng OpenStreetMap chỉ sau khi bấm, theo yêu cầu "bản đồ tải khi bấm") là phần thêm: duyệt dựng hay bỏ nút.
4. Ảnh Unsplash là ảnh minh họa thay thế, không phải món do nhà hàng nấu. Ảnh Bánh xèo là ảnh crop sát từ hộp mang đi (chưa có ảnh bánh xèo trên đĩa); ảnh Cà phê sữa đá là cà phê sữa đá kiểu hiện đại (chưa phải phin). Có thể thay khi có ảnh tốt hơn.
5. Đánh giá khách trên Home là nội dung hư cấu có ghi chú "Sample reviews…"; không đưa vào schema (không `aggregateRating`).
6. Đúng 5 màu Elementor Kit, phần còn lại là biến CSS; Builder đặt nền/viền qua CSS Classes (`lk-section-alt`, `lk-band`).
7. Newsletter hiển thị một lần mỗi trang (band ở Home, footer ở các trang khác); form 1 hàng có khung và focus chung cho cả cụm.
8. Mô tả món (nội dung do Designer viết thêm cho 16 món theo tên và giá của PLAN) cần người dùng đọc; chữ "simmered 12 hours" ở Phở bò, "local growers" ở dải điểm nổi bật là chi tiết hư cấu.
9. Trang About this project và Privacy Policy chưa có wireframe riêng (dùng khung prose của About).

### Sửa theo DESIGN-REVIEW (handoff/DESIGN-REVIEW.md, CHANGES_REQUESTED – 3)
| Mã | Đã làm gì / lý do nếu không |
| --- | --- |
| DR-01 Must | Thêm thanh hành động dính đáy `.m-actions` chỉ dưới 1024 px (Call `tel:`, Directions mở tab mới, Reserve; trang `/reservations/` và `/catering/` chỉ còn 2 cột Call/Directions), `body{padding-bottom:72px}`, nút back-to-top nâng lên `bottom:88px`. Hero Home dưới 768 px: ảnh 3:2, H1 34 px, đoạn dẫn rút gọn, eyebrow ngắn: nút Reserve trong hero kết thúc ở y = 697 (đo Playwright 375 x 812, nằm trên thanh dính 740). Nút điều hướng đổi nhãn thành "Explore" (DR-12a). Dựng trong `lk-child/footer.php`. Ảnh `shots/home-375-viewport.png` |
| DR-02 Must | `.pkg{overflow:visible}`, `.pkg.pop{padding-top:40px}`; đã chụp lại, huy hiệu "Most popular" hiện đủ ở 375 và 1280 |
| DR-03 Must | Đổi tên biến CSS trong mọi wireframe cho khớp tokens: `--primary`, `--primary-dark`, `--secondary`, `--accent` (= vàng), `--accent-deep`. `tokens.json`, `theme.json.partial`, `elementor-globals.md` vốn đã dùng `accent` = vàng nên giữ nguyên; thêm dòng quy tắc "tên biến CSS = tên khóa tokens.json" ở mục Tokens |
| DR-04 Should | Đặt bàn: nhóm "Your table" (Date, Time, Party size, 3 cột từ 768) rồi "Your details"; Occasion + Notes vào `<details class="more">`. Catering: Guests, Package, Event date, rồi Name/Email/Phone/Notes; khung ước tính dính (`position: sticky; top: 104px`) ở cột trái từ 1024 và bản thứ hai nằm trong form dưới 1024 (mỗi lúc chỉ một bản hiển thị, nên chỉ một vùng `aria-live`); radio gói 1 cột, giá "$24 / person". Server validate không đổi |
| DR-05 Should | Thay `catering-spread.jpg` bằng ảnh nhìn từ trên xuống, bàn đan ấm (tác giả 椿 雨林, ghi ở CREDITS.md). Ảnh flash cũ đổi tên `catering-flash-before.jpg`, dùng cho TRƯỚC. Bánh xèo: không tìm được ảnh bánh xèo trên đĩa trên Unsplash; crop sát vào phần bánh (bỏ hộp nhựa và bàn xanh), giữ nguyên món nổi bật theo PLAN, ghi vào điểm duyệt. Chưa đổi `bun-cha.jpg` (bàn inox) vì không có ảnh thay tốt hơn |
| DR-06 Should | Dải "Lan's picks" (Phở bò, Bún chả Hà Nội, Bò lúc lắc) dưới thanh chip, dùng cùng component thẻ món; pill "House favorite" (sao, nền vàng, chữ nâu) cho 6 món `lk_featured` trong danh sách |
| DR-07 Should | Thêm nhãn `peanuts` (icon alert-circle) cho Gỏi cuốn, Gỏi đu đủ, Cá nướng nguyên con; bỏ nhãn Vegetarian ở Drinks, thay bằng dòng "All drinks are vegetarian."; chú giải nhãn + link "Allergy info" ngay dưới H1, khối dị ứng cuối trang có `id="allergies"`. Cần thêm giá trị `peanuts` vào `lk_dietary` (PLAN mục 3) |
| DR-08 Should | TRƯỚC: bỏ mọi chú thích khỏi trang; bảng màu DIY hợp lý (xem mục A); slider cố định 460 px bóp méo, chữ không lớp phủ, slide đầu là ảnh flash; slider 2 dùng ảnh hero SAU ở dạng méo thay vì đẹp toàn màn |
| DR-09 Should | Contact dưới 1024: khối Find us lên trên form, có nút "Call (714) 555-0142" và "Get directions"; Home Visit có "Get directions" ngay sau địa chỉ; một URL OSM duy nhất (xem Component/Bản đồ); số điện thoại ở cta-band Menu là link `tel:` gạch chân; `.hours` không xuống dòng, dưới 480 px hiện "Tue – Sun" (`abbr`) |
| DR-10 Should | Link footer và link trong danh sách liên hệ `min-height:48px`, `.link-arrow{min-height:48px}`. Kiểm bằng script Playwright ở 375: mọi `a`, `button` ngoài đoạn văn ≥ 44 px (còn lại là link nội dòng trong chú thích form, được miễn) |
| DR-11 Should | Home dưới 768 px: thẻ món ngang (ảnh 112 x 112, ẩn mô tả, giữ tên, tag, giá). Home 375 từ 9 004 xuống 7 237 px |
| DR-12 Nit | (a) "Explore" thay "Menu"; (b) footer Home `no-nl` 3 cột; (c) lớp phủ band 0.94 đến 0.88, `object-position:30% 50%`, `.nl-row` `box-sizing:border-box; width:100%`; (d) script chụp đặt `.site-header` và chip nhóm `position:static` để ảnh full page không lặp header |

GATE: PASS
