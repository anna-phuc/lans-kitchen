// lans-kitchen – inline editing cho lk-features / lk-eyebrow / lk-note... (Home 20, About 36?). KHÔNG lưu.
import { createRequire } from 'node:module';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { cookieLogin } from '../helpers/wp-cookie-login.mjs';
const require = createRequire(import.meta.url);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const { chromium } = require(path.join(__dirname, '..', 'node_modules', 'playwright-core'));
const BASE = 'http://localhost:8884';
const browser = await chromium.launch({ channel: 'chrome' });
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
await cookieLogin(ctx, 'lans-kitchen');
const out = {};
const targets = [[20, ['lk-features', 'lk-eyebrow']], [28, ['lk-eyebrow']]];
for (const [id, types] of targets) {
  const page = await ctx.newPage();
  page.on('dialog', (d) => d.dismiss());
  await page.goto(`${BASE}/wp-admin/post.php?post=${id}&action=elementor`, { waitUntil: 'load' });
  const frame = page.frameLocator('#elementor-preview-iframe');
  await frame.locator('.elementor-widget').first().waitFor({ timeout: 90000 });
  await page.waitForTimeout(3000);
  for (const wt of types) {
    const w = frame.locator(`[data-widget_type="${wt}.default"]`).first();
    try {
      await w.scrollIntoViewIfNeeded();
      const t = w.locator('h2, h3, p, span, strong, li').filter({ hasText: /\S/ }).first();
      const before = await t.innerText();
      await t.click(); await page.waitForTimeout(800);
      await page.keyboard.press('End'); await page.keyboard.type(' QCR3');
      await page.waitForTimeout(400);
      const after = await t.innerText();
      out[`${id}/${wt}`] = { before: before.slice(0, 40), editable: await t.getAttribute('contenteditable'), changed: after.includes('QCR3') };
    } catch (e) { out[`${id}/${wt}`] = 'ERR ' + e.message.split('\n')[0].slice(0, 160); }
  }
  await page.close();
}
console.log(JSON.stringify(out, null, 1));
await browser.close();
