// lans-kitchen – QC-BACKEND vòng 3: Elementor editor + block editor + SEO + Saved Templates. KHÔNG lưu.
import { createRequire } from 'node:module';
import path from 'node:path';
import fs from 'node:fs';
import { fileURLToPath } from 'node:url';
import { cookieLogin } from '../helpers/wp-cookie-login.mjs';

const require = createRequire(import.meta.url);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const { chromium } = require(path.join(__dirname, '..', 'node_modules', 'playwright-core'));
const BASE = 'http://localhost:8884';
const OUT = path.join(__dirname, '..', 'artifacts', 'lans-kitchen', 'be-r3');
fs.mkdirSync(OUT, { recursive: true });
const browser = await chromium.launch({ channel: 'chrome' });
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
await cookieLogin(ctx, 'lans-kitchen');
let page;
const errors = [];
const bad = [];
const fresh = async () => {
  if (page) await page.close();
  page = await ctx.newPage();
  page.on('console', (m) => { if (m.type() === 'error' && !/Permissions policy/.test(m.text())) errors.push(m.text().slice(0, 200)); });
  page.on('pageerror', (e) => errors.push('pageerror ' + e.message.slice(0, 200)));
  page.on('requestfailed', (r) => bad.push(r.url().slice(0, 100)));
  page.on('dialog', (d) => d.dismiss());
};
await fresh();
const out = { elementor: {}, templates: {}, blocks: {} };
const step = async (o, name, fn) => { try { o[name] = await fn(); } catch (e) { o[name] = 'ERR ' + e.message.split('\n')[0].slice(0, 250); } };

const openEl = async (id) => {
  await fresh(); errors.length = 0; bad.length = 0;
  await page.goto(`${BASE}/wp-admin/post.php?post=${id}&action=elementor`, { waitUntil: 'load' });
  const frame = page.frameLocator('#elementor-preview-iframe');
  await frame.locator('.elementor-widget').first().waitFor({ timeout: 90000 });
  await page.waitForTimeout(3000);
  return frame;
};

for (const id of [20, 28, 40]) {
  const frame = await openEl(id);
  const o = {};
  out.elementor[id] = o;
  await step(o, 'canvas', () => page.frame({ url: /elementor-preview/ }).evaluate(() => ({
    lkWidgets: document.querySelectorAll('[data-widget_type^="lk-"]').length,
    htmlWidgets: document.querySelectorAll('[data-widget_type^="html."]').length,
    rawShortcodes: (document.body.innerText.match(/\[lk_[a-z_]+/g) || []).length,
  })));
  await step(o, 'phone', () => frame.locator('body').innerText().then((t) => ({ hasPhone: /\(714\) 555-\d{4}/.test(t) })));
  if (id === 20) {
    // category trong panel
    await step(o, 'category', async () => {
      await page.locator('#elementor-panel-header-add-button, .elementor-panel-footer-tool, #elementor-panel-elements-wrapper').first().waitFor({ timeout: 20000 }).catch(() => {});
      await page.evaluate(() => { try { $e.run('panel/elements/open'); } catch (e) {} });
      await page.waitForTimeout(1500);
      const cats = await page.locator('.elementor-panel-category-title').allInnerTexts();
      return { cats, lk: cats.some((c) => /Lan.s Kitchen/i.test(c)), lkWidgetsInPanel: await page.locator('#elementor-panel-category-lans-kitchen .elementor-element').count() };
    });
    await page.screenshot({ path: path.join(OUT, 'elementor-home-panel.png') });
    // inline editing: lk-reviews
    await step(o, 'inlineReviews', async () => {
      const w = frame.locator('[data-widget_type="lk-reviews.default"]').first();
      await w.scrollIntoViewIfNeeded();
      const q = w.locator('blockquote, p').first();
      const name = w.locator('figcaption strong, .review-name, cite').first();
      const t = (await name.count()) ? name : q;
      await t.click();
      await page.waitForTimeout(700);
      await page.keyboard.press('End');
      await page.keyboard.type(' QCR3');
      await page.waitForTimeout(500);
      const txt = await t.innerText();
      await page.screenshot({ path: path.join(OUT, 'elementor-reviews-inline.png') });
      return { editable: await t.getAttribute('contenteditable'), changed: txt.includes('QCR3') };
    });
    // repeater: thêm mục
    await step(o, 'repeaterReviews', async () => {
      const w = frame.locator('[data-widget_type="lk-reviews.default"]').first();
      const cnt = () => w.locator('figure, article, .review, blockquote').count();
      const before = await cnt();
      await w.click({ position: { x: 4, y: 4 } });
      await page.locator('.elementor-repeater-add').first().waitFor({ timeout: 15000 });
      await page.locator('.elementor-repeater-add').first().click();
      await page.waitForTimeout(1500);
      const added = await cnt();
      const countRows = await page.locator('.elementor-repeater-fields').count();
      await page.screenshot({ path: path.join(OUT, 'elementor-reviews-repeater-add.png') });
      await page.locator('.elementor-repeater-tool-remove').last().click();
      await page.waitForTimeout(800);
      const confirm = page.locator('.dialog-widget button.dialog-ok, .dialog-buttons-action.dialog-ok').first();
      if (await confirm.count()) { await confirm.click(); await page.waitForTimeout(800); }
      return { before, added, rows: countRows, afterRemove: await cnt() };
    });
    await step(o, 'inlineOtherWidgets', async () => {
      const res = {};
      for (const wt of ['lk-features', 'lk-eyebrow', 'lk-title']) {
        const w = frame.locator(`[data-widget_type="${wt}.default"]`).first();
        if (!(await w.count())) { res[wt] = 'absent-on-home'; continue; }
        await w.scrollIntoViewIfNeeded();
        const t = w.locator('[contenteditable="true"], .elementor-inline-editing').first();
        await w.click({ position: { x: 4, y: 4 } }).catch(() => {});
        res[wt] = { editables: await w.locator('[contenteditable="true"]').count() };
      }
      return res;
    });
  }
  if (id === 28) {
    await step(o, 'inlineSteps', async () => {
      const w = frame.locator('[data-widget_type="lk-steps.default"]').first();
      await w.scrollIntoViewIfNeeded();
      const t = w.locator('h3, h4, strong').first();
      await t.click(); await page.waitForTimeout(700);
      await page.keyboard.press('End'); await page.keyboard.type(' QCR3');
      await page.waitForTimeout(400);
      return { editable: await t.getAttribute('contenteditable'), changed: (await t.innerText()).includes('QCR3') };
    });
    await page.screenshot({ path: path.join(OUT, 'elementor-catering.png') });
  }
  if (id === 40) {
    await step(o, 'businessField', () => page.frame({ url: /elementor-preview/ }).evaluate(() => [...document.querySelectorAll('[data-widget_type="lk-business-field.default"]')].map((e) => e.innerText.trim().slice(0, 60))));
    await page.screenshot({ path: path.join(OUT, 'elementor-contact.png') });
  }
  o.consoleErrors = [...errors]; o.failedRequests = [...bad];
}

// Saved Templates
for (const id of [289, 291, 293]) {
  errors.length = 0;
  await fresh();
  const o = {}; out.templates[id] = o;
  await step(o, 'open', async () => {
    await page.goto(`${BASE}/wp-admin/post.php?post=${id}&action=elementor`, { waitUntil: 'load' });
    const frame = page.frameLocator('#elementor-preview-iframe');
    await frame.locator('.elementor-widget').first().waitFor({ timeout: 90000 });
    await page.waitForTimeout(1500);
    const info = await page.frame({ url: /elementor-preview/ }).evaluate(() => ({ widgets: document.querySelectorAll('.elementor-widget').length, lk: document.querySelectorAll('[data-widget_type^="lk-"]').length, raw: (document.body.innerText.match(/\[lk_/g) || []).length }));
    if (id === 289) await page.screenshot({ path: path.join(OUT, 'saved-template-289.png') });
    return info;
  });
  o.consoleErrors = [...errors];
}

// Block editor: Privacy (3), About this project (120)
for (const id of [3, 120]) {
  errors.length = 0;
  await fresh();
  const o = {}; out.blocks[id] = o;
  await step(o, 'open', async () => {
    await page.goto(`${BASE}/wp-admin/post.php?post=${id}&action=edit`, { waitUntil: 'load' });
    await page.waitForFunction(() => window.wp?.data?.select('core/block-editor')?.getBlocks().length > 0, null, { timeout: 60000 });
    await page.evaluate(() => { try { wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false); } catch (e) {} });
    await page.waitForTimeout(2000);
    await page.screenshot({ path: path.join(OUT, `block-editor-${id}.png`) });
    return await page.evaluate(() => {
      const all = []; const walk = (l) => l.forEach((b) => { all.push(b); walk(b.innerBlocks); }); walk(wp.data.select('core/block-editor').getBlocks());
      const html = JSON.stringify(all.map((b) => b.attributes));
      return { blocks: all.length, invalid: all.filter((b) => !b.isValid).map((b) => b.name), rawShortcodes: (html.match(/\[lk_/g) || []).length, seoBox: document.querySelectorAll('#lk-seo input[name="lk_seo_title"], #lk-seo textarea[name="lk_meta_description"]').length };
    });
  });
  o.consoleErrors = [...errors];
}

// Customizer
await fresh();
await step(out, 'customizer', async () => {
  await page.goto(`${BASE}/wp-admin/customize.php`, { waitUntil: 'load' });
  await page.waitForFunction(() => window.wp?.customize?.section, null, { timeout: 60000 });
  await page.waitForTimeout(2500);
  return await page.evaluate(() => { const c = wp.customize.control('custom_logo'); return { logoControl: !!c, label: c ? c.params.label : null }; });
});
console.log(JSON.stringify(out, null, 1));
await browser.close();
