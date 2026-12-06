// Trạng thái tương tác lans-kitchen: menu mobile, chip dính, back to top, tab focus. node scripts/lk-interact.mjs
import { chromium } from '@playwright/test';
import path from 'node:path';
const OUT = path.resolve('..', 'sites', 'lans-kitchen', 'qa', 'qc-r1');
const b = await chromium.launch({ channel: 'chrome' });
for (const W of [360, 375, 768]) {
  const ctx = await b.newContext({ viewport: { width: W, height: 812 }, hasTouch: true });
  const page = await ctx.newPage();
  const errs = []; page.on('console', (m) => m.type() === 'error' && errs.push(m.text()));
  await page.goto('http://localhost:8884/', { waitUntil: 'networkidle' });
  await page.click('[data-menu-btn]');
  await page.waitForTimeout(500);
  const exp = await page.getAttribute('[data-menu-btn]', 'aria-expanded');
  const panel = await page.evaluate(() => { const p = document.querySelector('#mpanel'); const r = p.getBoundingClientRect(); const links = [...p.querySelectorAll('a')].map((a) => { const x = a.getBoundingClientRect(); return [a.textContent.trim(), Math.round(x.height), Math.round(x.width)]; }); return { vis: getComputedStyle(p).display + '/' + getComputedStyle(p).visibility, top: r.top, h: r.height, w: r.width, links, sw: document.documentElement.scrollWidth, bodyOverflow: getComputedStyle(document.body).overflow }; });
  console.log(W, 'menu expanded', exp, JSON.stringify(panel));
  await page.screenshot({ path: path.join(OUT, `menu-open-${W}.png`) });
  await page.keyboard.press('Escape'); await page.waitForTimeout(300);
  console.log(W, 'after Esc expanded', await page.getAttribute('[data-menu-btn]', 'aria-expanded'));
  // Menu page chips
  await page.goto('http://localhost:8884/menu/', { waitUntil: 'networkidle' });
  await page.evaluate(() => window.scrollTo(0, 1500)); await page.waitForTimeout(400);
  const chip = await page.evaluate(() => { const c = document.querySelector('.chips, .chip-bar, .course-nav, nav[aria-label*="course" i], nav[aria-label*="menu" i]'); if (!c) return null; const r = c.getBoundingClientRect(); const h = document.querySelector('.site-header').getBoundingClientRect(); return { cls: c.className, top: Math.round(r.top), headerBottom: Math.round(h.bottom), pos: getComputedStyle(c).position }; });
  console.log(W, 'chips', JSON.stringify(chip));
  await page.screenshot({ path: path.join(OUT, `menu-chips-sticky-${W}.png`) });
  // click Desserts chip and check heading not hidden under sticky
  await page.click('a[href="#desserts"]'); await page.waitForTimeout(800);
  const dh = await page.evaluate(() => { const h = document.querySelector('#desserts'); const r = h.getBoundingClientRect(); const bars = [...document.querySelectorAll('.site-header, .chips, .chip-bar, .course-nav')].map((e) => Math.round(e.getBoundingClientRect().bottom)); return { top: Math.round(r.top), bars }; });
  console.log(W, 'desserts anchor', JSON.stringify(dh));
  await page.screenshot({ path: path.join(OUT, `menu-anchor-desserts-${W}.png`) });
  // Back to top
  await page.evaluate(() => window.scrollTo(0, 2500)); await page.waitForTimeout(600);
  const tt = await page.evaluate(() => { const t = document.querySelector('.to-top'); const r = t.getBoundingClientRect(); const m = document.querySelector('.m-actions'); const mr = m && getComputedStyle(m).display !== 'none' ? m.getBoundingClientRect() : null; return { vis: getComputedStyle(t).opacity + '/' + getComputedStyle(t).visibility, w: Math.round(r.width), h: Math.round(r.height), bottom: Math.round(window.innerHeight - r.bottom), mActionsTop: mr ? Math.round(window.innerHeight - mr.top) : null, mH: mr ? Math.round(mr.height) : null }; });
  console.log(W, 'to-top', JSON.stringify(tt));
  await page.screenshot({ path: path.join(OUT, `back-to-top-${W}.png`) });
  await page.click('.to-top'); await page.waitForTimeout(1200);
  console.log(W, 'after to-top scrollY', await page.evaluate(() => Math.round(scrollY)), 'focus', await page.evaluate(() => document.activeElement && (document.activeElement.id || document.activeElement.tagName)));
  console.log(W, 'console errors', errs);
  await ctx.close();
}
// Keyboard tab order desktop
const ctx = await b.newContext({ viewport: { width: 1280, height: 800 } });
const page = await ctx.newPage();
await page.goto('http://localhost:8884/', { waitUntil: 'networkidle' });
const seq = [];
for (let i = 0; i < 10; i++) { await page.keyboard.press('Tab'); seq.push(await page.evaluate(() => { const a = document.activeElement; const cs = getComputedStyle(a); return (a.textContent || a.tagName).trim().slice(0, 20) + ' [outline ' + cs.outlineStyle + ' ' + cs.outlineWidth + ' ' + cs.outlineColor + ']'; })); }
console.log('TAB', seq.join(' > '));
await page.screenshot({ path: path.join(OUT, 'focus-visible-1280.png'), clip: { x: 0, y: 0, width: 1280, height: 100 } });
await b.close();
