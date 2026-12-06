// lans-kitchen – kiểm editor sau đợt sửa Minor (BE-LK-05, 08, 09). CHỈ MỞ, KHÔNG bấm Update/Publish/Save.
// Cần WP_ADMIN_USER / WP_ADMIN_PASSWORD do người chạy đặt trong shell (helper không đọc .env, không in giá trị).
//   node qa/scripts/lk-minor-editor.mjs
// Kiểm:
//  1. Elementor editor Home (20), Catering (28), Contact (40): 0 lỗi console, 0 shortcode thô "[lk_" trong khung xem
//     trước, có widget lk-* ; category "Lan's Kitchen" trong panel; bấm vào tên khách ở widget Guest reviews (Home) và
//     gõ thử → chữ đổi ngay trên canvas (inline editing); không lưu.
//  2. Saved Templates: 3 template "Lan’s Kitchen – …" trong Templates › Saved Templates.
//  3. Block editor Privacy Policy (3) và About this project (120): 0 khối invalid, 0 lỗi console, token
//     "Restaurant detail" hiện giá trị (không có "[lk_"), hộp SEO có 2 ô.
import { createRequire } from 'node:module';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { hasAdminEnv, wpLogin } from '../helpers/wp-login.mjs';

const require = createRequire(import.meta.url);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const { chromium } = require(path.join(__dirname, '..', 'node_modules', 'playwright-core'));
const BASE = process.env.BASE || 'http://localhost:8884';

if (!hasAdminEnv()) {
  console.log('Không có WP_ADMIN_USER / WP_ADMIN_PASSWORD → bỏ qua, cần QC kiểm giao diện.');
  process.exit(0);
}
let browser;
try { browser = await chromium.launch({ channel: 'chrome' }); } catch { browser = await chromium.launch(); }
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await ctx.newPage();
const errors = [];
page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text().slice(0, 200)); });
page.on('pageerror', (e) => errors.push('pageerror ' + e.message.slice(0, 200)));
page.on('dialog', (d) => d.dismiss());
const out = { elementor: {}, templates: null, blocks: {} };

if (!(await wpLogin(page, BASE))) throw new Error('Đăng nhập không vào được wp-admin (2FA?)');

for (const id of [20, 28, 40]) {
  errors.length = 0;
  await page.goto(`${BASE}/wp-admin/post.php?post=${id}&action=elementor`, { waitUntil: 'load' });
  const frame = page.frameLocator('#elementor-preview-iframe');
  await frame.locator('.elementor-widget').first().waitFor({ timeout: 60000 });
  await page.waitForTimeout(1500);
  const info = await page.frame({ url: /elementor-preview/ })?.evaluate(() => ({
    lkWidgets: document.querySelectorAll('[data-widget_type^="lk-"]').length,
    htmlWidgets: document.querySelectorAll('[data-widget_type^="html."]').length,
    raw: (document.body.innerText.match(/\[lk_[a-z_]+/g) || []).length,
  }));
  const category = await page.locator('#elementor-panel-category-lans-kitchen').count();
  let inline = null;
  if (id === 20) {
    const name = frame.locator('[data-widget_type="lk-reviews.default"] figcaption strong').first();
    await name.click();
    await page.waitForTimeout(500);
    await page.keyboard.press('End');
    await page.keyboard.type(' QC');
    await page.waitForTimeout(500);
    inline = await name.innerText();
  }
  out.elementor[id] = { ...info, categoryInPanel: category > 0, inlineAfterTyping: inline, consoleErrors: [...errors] };
}

await page.goto(`${BASE}/wp-admin/edit.php?post_type=elementor_library&tabs_group=library`, { waitUntil: 'load' });
out.templates = await page.locator('a.row-title').allInnerTexts();

for (const id of [3, 120]) {
  errors.length = 0;
  await page.goto(`${BASE}/wp-admin/post.php?post=${id}&action=edit`, { waitUntil: 'load' });
  await page.waitForFunction(() => window.wp?.data?.select('core/block-editor')?.getBlocks().length > 0, null, { timeout: 60000 });
  await page.waitForTimeout(1000);
  out.blocks[id] = await page.evaluate(() => {
    const all = [];
    const walk = (list) => list.forEach((b) => { all.push(b); walk(b.innerBlocks); });
    walk(wp.data.select('core/block-editor').getBlocks());
    const html = JSON.stringify(all.map((b) => b.attributes));
    return {
      blocks: all.length,
      invalid: all.filter((b) => !b.isValid).map((b) => b.name),
      rawShortcodes: (html.match(/\[lk_/g) || []).length,
      tokens: (html.match(/lk-field/g) || []).length,
      seoBox: document.querySelectorAll('#lk-seo input[name="lk_seo_title"], #lk-seo textarea[name="lk_meta_description"]').length,
    };
  });
  out.blocks[id].consoleErrors = [...errors];
}
console.log(JSON.stringify(out, null, 1));
await browser.close();
