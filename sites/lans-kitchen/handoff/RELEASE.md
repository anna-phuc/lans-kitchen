# Release – Lan's Kitchen (lans-kitchen)

Cập nhật bởi Reviewer 2026-12-05 sau `REVIEW.md` = `GATE: APPROVED` (0 Blocker/Major/Minor, 7 nit không chặn).
Mọi số liệu dưới đây kiểm trên bản WordPress đầy đủ ở local (http://localhost:8884), trạng thái SAU (`lk_seed_state` = after).

## Definition of Done (chỉ tick mục có bằng chứng)
- [x] QC checklist chung + tiêu chí riêng S4-AC1…19 có bằng chứng trong `QC-REPORT.md` (vòng 2 `GATE: PASS`; BUG-007 Minor mở có lý do: Menu mobile LCP 2,93 s trên `php -S` không nén, Home 2,48 s đạt).
- [x] Reviewer duyệt (`REVIEW.md` `GATE: APPROVED`); Reviewer tự chạy lại: Lighthouse Home mobile 97 / A11y 100, `compare.mjs` 6 PASS, `check-php-log` PASS, PHPCS 28/28 exit 0, curl 9 URL + bảo mật.
- [x] Bản WordPress đầy đủ chạy local, cài lại được bằng lệnh trong README (đã chạy chu kỳ `state.sh after → before → after` ở QC; cài trên máy sạch = MANUAL, mục 13).
- [x] README (cài lại từ đầu, phần tự code, nguồn ảnh, ảnh chụp trước/sau), case study 1 trang tiếng Anh, audit, checklist bảo trì.
- [x] Ảnh chụp trước/sau Home + Menu × desktop 1280 + mobile 375 (8 PNG trong `sites/lans-kitchen/audit/{before,after}/`).
- [x] Bản tĩnh `static/lans-kitchen/` (0 link localhost, có `404.html`) – orchestrator xuất 2026-12-05, xem mục "Kiểm tra bản tĩnh".
- [ ] Merge/commit vào `main`, push, link Vercel – người dùng (mục 9).
- [ ] PageSpeed Insights thật, Rich Results Test – người dùng sau deploy (mục 10).
- [ ] Video demo bản đầy đủ (khuyến nghị cho site này, không bắt buộc) – người dùng (mục 11).
- [ ] Case study đặt trên site hub – khi có hub (mục 12).

## Hai bản
| Bản | Vị trí | Cách chạy / deploy | Ghi chú |
| --- | --- | --- | --- |
| WordPress đầy đủ | `runtime/lans-kitchen/` + code trong `sites/lans-kitchen/` | `bash scripts/setup-site.sh lans-kitchen` → `bash scripts/serve.sh lans-kitchen` (tab riêng) → `bash sites/lans-kitchen/seed/setup.sh` → `bash sites/lans-kitchen/seed/fetch-originals.sh` → `bash sites/lans-kitchen/seed/state.sh before` → `bash sites/lans-kitchen/seed/state.sh after` (README) | Mọi tính năng chạy thật: 4 form lưu `lk_inquiry` + email vào `runtime/mail/lans-kitchen/`, chuyển TRƯỚC/SAU, cache trang |
| Tĩnh (Vercel) | `static/lans-kitchen/` (xuất ở trạng thái SAU) | Vercel → Root Directory `static/lans-kitchen`, Framework Other, Build Command trống | 9 trang HTML (gồm 404). Không chạy: form đặt bàn, báo giá catering (ước tính vẫn tính bằng JS nhưng không gửi được), liên hệ, newsletter, tìm kiếm, token bẫy thời gian (REST). Bản đồ OSM vẫn tải khi bấm. WP Super Cache tự bỏ qua request xuất tĩnh (`X-Static-Export: 1`) |

## Kiểm tra bản tĩnh (số trang, 0 link localhost, 3 trang mở được, dải thông báo, 404.html, không login quản trị)
Orchestrator chạy `bash scripts/static-export.sh lans-kitchen` ngày 2026-12-05 (trình mirror Node, không cần wget):
- 9 trang HTML (Home, Menu, Catering, Reservations, About, Contact, About this project, Privacy policy, `404.html`), 60 tài nguyên, ~2,8 MB; 0 link nội bộ lỗi; khớp đủ 8 URL trong sitemap trang.
- 0 link `localhost`, 0 đường dẫn tuyệt đối, 0 lần xuất hiện login quản trị; không có trang `/author/`.
- Dải thông báo "Static preview…" có trên mọi trang (kể cả 404).
- Playwright (Chrome) qua server tĩnh tạm: 9 trang × 375/1280 = 18/18 OK: HTTP 200, đúng 1 H1, không tràn ngang, 0 request lỗi, 0 lỗi console.
- Sửa nhỏ của orchestrator trước khi xuất (sau Reviewer): bản tĩnh không có REST API nên JS bẫy thời gian gọi `wp-json/lk/v1/form-token` → 404 + lỗi console trên mọi trang. `lk-core/includes/forms.php` (`lk_core_form_hidden_fields`) không in thuộc tính `data-lk-ts` khi `wpp_is_static_export()` – giống cách của akd-core. Bản WordPress đầy đủ không đổi (đã kiểm: trang thường vẫn có `data-lk-ts`, cache không bị lẫn). PHPCS file này exit 0, check-php-log PASS.
- `.mirror-map.json` trong thư mục tĩnh chỉ chứa bảng ánh xạ đường dẫn (không có host hay thông tin nhạy cảm).
- Backup sau sửa: `backups/lans-kitchen-20261205-0157.zip` (143 MB: source không kèm `.env`, `database-mysql.sql`, `database.sqlite`, uploads).

## Gói bàn giao
- `sites/lans-kitchen/README.md` – giới thiệu, Demo (chỗ điền link Vercel + video), Screenshots trước/sau, cài lại từ đầu, `state.sh`, đo, PHPCS, phần tự code, nguồn ảnh.
- `docs/lans-kitchen-case-study.md` – English, 1 trang: Problem → Approach → Results (bảng số đo + ảnh) → Maintenance checklist.
- `docs/lans-kitchen-audit.md` (plugin inventory, findings, update log, backup, trước/sau), `docs/lans-kitchen-maintenance-checklist.md`.
- Bằng chứng số đo: `sites/lans-kitchen/audit/before/` (đóng băng) và `audit/after/` (`metrics.json`, Lighthouse JSON, axe, links, 4 PNG).

## Việc của bạn (người dùng) – Agent KHÔNG chạy các lệnh này
Làm theo thứ tự. Lệnh chạy từ thư mục gốc dự án; cần `bash scripts/serve.sh lans-kitchen` đang chạy ở tab riêng cho các
bước trong wp-admin. Tài khoản quản trị nằm trong `sites/lans-kitchen/.env`.

### 1. Dọn bản ghi thử của form (wp-admin, sau khi xem xong)
Builder/QC để lại 17 bản ghi `lk_inquiry` riêng tư (không công khai) và email trong `runtime/mail/lans-kitchen/`:
- T18/T19: #136 đặt bàn LK-2026136, #137 catering LK-2026137, #138 liên hệ, #139 newsletter `subscriber.demo@example.com`;
- T23 (trên trang đã cache): #153 đặt bàn, #154 catering, #155 liên hệ, #156 newsletter `cache.subscriber@example.com`;
- QC vòng 1: #195 đặt bàn LK-2026195, #196 catering LK-2026196, #197 liên hệ "QC Fast", #198 liên hệ, #199 newsletter;
- Builder sửa QC r1: #248 liên hệ "Builder Wait", #249 đặt bàn LK-2026249, #250 liên hệ "Builder No JS" (`no_js` = yes);
- QC vòng 2: #253 liên hệ "QC Round2" (`qc.r2@example.com`).

Trước khi xóa, mở 1 bản ghi để tự xem giao diện admin: wp-admin → Inquiries có cột Type/Name/Email/Date/Ref, bộ lọc Type,
meta box chỉ đọc, không có nút "Add New". Sau đó chọn tất cả → Bulk actions → Move to Trash → Empty Trash.
Email thử trong `runtime/mail/lans-kitchen/` là tệp local, xóa hay giữ tùy bạn.

### 2. UpdraftPlus: bản sao lưu đầu tiên (Backup Now)
Agent đã bật và cấu hình (`seed/updraftplus-local.sh`): chỉ lưu cục bộ (`updraft_service` = none, thư mục
`runtime/lans-kitchen/wp-content/updraft/`), lịch thủ công, giữ 2 bản, không email, không remote, không tài khoản.
1. wp-admin → Settings → UpdraftPlus Backups → **Backup Now** (Include database + Include files; KHÔNG bật "Send to remote storage").
2. Tab "Existing backups" có 1 bộ; thư mục `wp-content/updraft/` có tệp `backup_*`.
3. Nếu phần database báo lỗi trên SQLite: ghi vào `handoff/STATUS.md`; bản sao lưu chính thức vẫn là `seed/backup.sh`
   (`runtime/backups/lans-kitchen/20261204-2138/`). Không kết nối UpdraftCentral/UpdraftVault, không nhập email.
   Thử restore trên staging thật = khi có hosting.

### 3. Two Factor: bật 2FA cho tài khoản quản trị
Plugin `two-factor` đã bật, chưa user nào có phương thức 2FA (để QC đăng nhập được). Khi xong việc kiểm ở local (và bắt buộc
trên hosting): Users → Profile → "Two-Factor Options" → bật "Authenticator App (TOTP)", quét mã bằng app của bạn, nhập mã
xác nhận, tạo và cất "Recovery Codes". Làm cho mọi tài khoản administrator.

### 4. Limit Login Attempts Reloaded trên hosting
Đang chạy chế độ local (không cloud app), không email. Trên hosting có thể bật Notify on lockout: Email sau khi SMTP thật chạy.
Không đăng ký dịch vụ cloud.

### 5. WP Super Cache: chế độ Expert trên hosting
Local chạy Simple/PHP vì `php -S` không có mod_rewrite. Trên hosting Apache/LiteSpeed: Settings → WP Super Cache → Advanced →
"Expert" → "Update Mod_Rewrite Rules". Giữ: không cache user đăng nhập, không cache URL có query (trang kết quả form), thời
gian sống ≤ 3600 s (hiện 1800 s, để nonce form còn hạn), "Cache rebuild" bật. Số local hiện tại: Home mobile 97, LCP 2,48 s;
Menu mobile 94, LCP 2,93 s (local không nén CSS/JS/font) – đo lại bằng PageSpeed Insights sau khi lên hosting.

### 6. HTTPS, WP_DEBUG, SMTP, tài khoản quản trị trên hosting
- HTTPS: cài chứng chỉ, đặt redirect http → https và header HSTS ở tầng web server (trang do WP Super Cache phục vụ từ cache
  không đi qua PHP của WordPress nên không nhận HSTS từ lk-core – REVIEW RV-5), rồi `wp option update lk_force_https 1`
  (lớp dự phòng trong `lk_core_maybe_force_https()`). Đặt `WP_ENVIRONMENT_TYPE` = `production` (mặc định nếu không khai báo).
- `wp-config.php` trên hosting: `WP_DEBUG` = false, **`WP_DEBUG_LOG` = false**, `WP_DEBUG_DISPLAY` = false. Nếu cần log tạm,
  đặt `WP_DEBUG_LOG` là đường dẫn NGOÀI thư mục web, không để `wp-content/debug.log`.
- SMTP thật cho email form: bạn tự cấu hình (Agent không cấu hình SMTP, không gửi email).
- Tài khoản quản trị: login `lk-owner` có trong tài liệu repo công khai (REVIEW RV-6) – trên hosting tạo admin với login khác,
  mật khẩu mạnh, rồi bật 2FA (mục 3).
- Chỉ đưa lên hosting 6 plugin đang bật (elementor, lk-core, updraftplus, two-factor, limit-login-attempts-reloaded,
  wp-super-cache) + theme `hello-elementor` + `lk-child`. KHÔNG upload `lk-legacy` (bộ mô phỏng lỗi) và các plugin bản cũ đã
  tắt (mã của plugin tắt vẫn truy cập trực tiếp được trên web).

### 7. Chặn file nhạy cảm trên hosting (QC BUG-009)
Ở local `scripts/router.php` trả 403 cho dotfile (`.ht.sqlite`, `.env`), `*.log`, `*.sql`, `*.zip`, `wp-config.php`
(Reviewer kiểm 2026-12-05: `/wp-content/debug.log`, `/.ht.sqlite`, `/wp-config.php` = 403). Router KHÔNG đi theo lên hosting:
1. Luật deny (Apache/LiteSpeed, `.htaccess` gốc):
   ```apache
   <FilesMatch "(^\.|\.(log|sql|zip|sqlite)$|^wp-config\.php$|^readme\.html$|^license\.txt$)">
     Require all denied
   </FilesMatch>
   ```
   Nginx: `location ~* (/\.|\.(log|sql|zip|sqlite)$|/wp-config\.php$|/readme\.html$|/license\.txt$) { deny all; }`
2. `readme.html` và `license.txt` của core vẫn 200 ở local: trên hosting chặn bằng luật trên (bền hơn xóa, vì cập nhật core chép lại).
3. Dùng SQLite trên hosting thì đặt CSDL ngoài thư mục web hoặc giữ luật deny dotfile.
4. Kiểm sau deploy: `curl -I https://<domain>/wp-content/debug.log` và `/readme.html`, `/license.txt` → 403/404.

### 8. Dọn plugin đã TẮT (tùy chọn, sau khi xong case study)
Agent chỉ tắt; thư mục vẫn ở `runtime/lans-kitchen/wp-content/plugins/`. Wrapper `scripts/wp.sh` từ chối lệnh xóa; nếu muốn
xóa thật, bạn tự chạy hoặc xóa trong wp-admin → Plugins:
```bash
source scripts/env.sh
"$WPP_PHP" "$WPP_WPCLI" --path=runtime/lans-kitchen plugin delete \
  autodescription ml-slider smart-slider-3 contact-form-7 wpforms-lite akismet hello classic-editor \
  classic-widgets duplicate-post regenerate-thumbnails tablepress easy-fancybox wp-fastest-cache wordpress-seo
```
Lưu ý: `seed/state.sh before` cần các plugin này để dựng lại TRƯỚC (`install-before.sh` tải lại từ wordpress.org, không hạ
cấp được); `plugin delete` chạy hook gỡ cài đặt (xóa bảng/tùy chọn riêng). Backup: `runtime/backups/lans-kitchen/20261204-2138/`.
Không xóa `lk-legacy` nếu còn cần chuyển về TRƯỚC; không xóa `sqlite-database-integration` (hạ tầng).

### 9. Git: commit, push, Vercel (chỉ bạn chạy)
Dự án không có branch `site/lans-kitchen` (Agent không dùng Git), nên commit thẳng lên `main`. Trước đó quyết định có đưa
73 MB ảnh QC (`sites/lans-kitchen/qa/qc-r1/`, `qa/qc-r2/`) vào repo không (REVIEW RV-7); nếu không, thêm dòng
`sites/*/qa/qc-r*/` vào `.gitignore` gốc trước khi `git add`.
```bash
git config user.name  "<tên hiển thị cá nhân>"
git config user.email "<email cá nhân>"          # không dùng email công việc
git status                                       # kiểm: không có .env, runtime/, vendor/, .claude/settings.local.json
git check-ignore -v sites/lans-kitchen/.env runtime sites/lans-kitchen/vendor sites/lans-kitchen/seed/originals/hero-family-table.jpg
U="$(grep '^WP_ADMIN_USER=' sites/lans-kitchen/.env | cut -d= -f2)"; grep -rIl -- "$U" static/lans-kitchen && echo "✗ CÓ login quản trị trong bản tĩnh" || echo "✓ không có login quản trị"
git add sites/lans-kitchen docs/lans-kitchen-audit.md docs/lans-kitchen-case-study.md docs/lans-kitchen-maintenance-checklist.md static/lans-kitchen
git commit -m "feat(lk): Lan's Kitchen – maintenance and redesign case study, docs and static export"
git remote -v                                    # nếu chưa có remote: git remote add origin <URL repo GitHub của bạn>
git push -u origin main
```
- Vercel → Add New → Project → Import repo → **Root Directory = `static/lans-kitchen`** → Framework Preset = **Other** →
  Build Command trống → Deploy.
- Sau lần deploy đầu, xuất lại với domain thật (cần `serve.sh` đang chạy) rồi push lần 2:
```bash
STATIC_BASE_URL=https://<project>.vercel.app bash scripts/static-export.sh lans-kitchen
git add static/lans-kitchen
git commit -m "chore(lk): static export with Vercel base URL"
git push
```
- Điền link Vercel vào mục "Demo" của `sites/lans-kitchen/README.md`.

### 10. Đo thật trên link Vercel
- PageSpeed Insights (mobile + desktop) cho `/` và `/menu/` của link Vercel; ghi số vào `docs/lans-kitchen-audit.md` và
  `docs/lans-kitchen-case-study.md` cạnh số local (Lighthouse local: Home 97 / LCP 2,48 s, Menu 94 / LCP 2,93 s).
  Lưu ý: Vercel phục vụ HTML tĩnh có nén, nên đây là số của bản tĩnh; số của bản WordPress thật cần đo lại khi có hosting.
- Rich Results Test cho `/` (Restaurant) và `/menu/` (Menu → MenuSection → MenuItem).

### 11. Video demo bản đầy đủ (khuyến nghị)
2–3 phút trên local: `state.sh before` (menu mobile vỡ, form giả thành công, ảnh nặng) → `state.sh after` (Home, Menu, đặt bàn
có mã LK-…, báo giá catering ước tính, wp-admin → Inquiries, bật "reduce motion"). Đăng unlisted, thêm link vào README mục "Demo".

### 12. Case study lên site hub
Khi có hub (site 6): chuyển `docs/lans-kitchen-case-study.md` (ảnh trỏ tới `sites/lans-kitchen/audit/...`).

### 13. Cài lại trên máy sạch (kiểm C-11)
Làm theo README mục "Install from scratch" trên máy khác (cần LocalWP + 4 plugin UpdraftPlus, Two Factor, Limit Login Attempts
Reloaded, WP Super Cache trong `runtime/lans-kitchen/wp-content/plugins/`). Ghi kết quả vào `handoff/STATUS.md`.

GATE: PASS
