// QC layout audit cho lans-kitchen: chụp toàn trang + đo bằng code. Chạy từ qa/: node scripts/lk-layout.mjs
import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const BASE = 'http://localhost:8884';
const OUT = path.resolve('..', 'sites', 'lans-kitchen', 'qa', 'qc-r2');
fs.mkdirSync(OUT, { recursive: true });
const PAGES = {
  home: '/', menu: '/menu/', catering: '/catering/', reservations: '/reservations/', about: '/about/',
  contact: '/contact/', project: '/about-this-project/', privacy: '/privacy-policy/', '404': '/no-such-page-qc/',
  search: '/?s=pho', 'search-empty': '/?s=zzzzqqq',
};
const WIDTHS = (process.env.WIDTHS || '360,375,768,1024,1280,1440').split(',').map(Number);
const only = process.env.ONLY ? process.env.ONLY.split(',') : Object.keys(PAGES);

const measure = () => {
  const vw = window.innerWidth;
  const res = { vw, scrollW: document.documentElement.scrollWidth, bodyScrollW: document.body.scrollWidth, issues: [] };
  const vis = (el) => {
    const r = el.getBoundingClientRect();
    const cs = getComputedStyle(el);
    return r.width > 0 && r.height > 0 && cs.visibility !== 'hidden' && cs.display !== 'none' && parseFloat(cs.opacity) > 0;
  };
  const desc = (el) => el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + (el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\s+/).slice(0, 3).join('.') : '') + ' "' + (el.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 30) + '"';
  const all = [...document.querySelectorAll('body *')].filter(vis);
  res.h1 = document.querySelectorAll('h1').length;
  res.footerDemo = (document.body.innerText.match(/Portfolio demo website/g) || []).length;
  res.comments = document.querySelectorAll('#respond, .comment-form, #comments').length;
  res.title = document.title;
  res.metaDesc = (document.querySelector('meta[name=description]') || {}).content || '';
  // horizontal overflow culprits
  all.forEach((el) => {
    const r = el.getBoundingClientRect();
    const cs = getComputedStyle(el);
    if (cs.position === 'fixed') return;
    if (r.right > vw + 1 || r.left < -1) {
      // ignore elements inside horizontally scrollable containers
      let p = el.parentElement, scroller = false;
      while (p && p !== document.body) { const o = getComputedStyle(p).overflowX; if (o === 'auto' || o === 'scroll' || o === 'hidden') { scroller = true; break; } p = p.parentElement; }
      if (!scroller) res.issues.push({ t: 'overflow-x', d: desc(el), l: Math.round(r.left), r: Math.round(r.right) });
    }
  });
  // font-size < 16 on text nodes
  const small = new Map();
  all.forEach((el) => {
    const own = [...el.childNodes].filter((n) => n.nodeType === 3 && n.textContent.trim().length).length;
    if (!own) return;
    const fs = parseFloat(getComputedStyle(el).fontSize);
    if (fs < 16) small.set(desc(el), fs);
  });
  small.forEach((fs, d) => res.issues.push({ t: 'font<16', d, fs }));
  // tap targets
  const tg = [...document.querySelectorAll('a, button, input:not([type=hidden]), select, textarea, summary, [role=button]')].filter(vis);
  tg.forEach((el) => {
    const r = el.getBoundingClientRect();
    if (el.type === 'checkbox' || el.type === 'radio') {
      const lab = el.closest('label') || (el.id && document.querySelector('label[for="' + el.id + '"]'));
      if (lab) { const lr = lab.getBoundingClientRect(); if (lr.height >= 44 || r.height >= 44) return; }
    }
    if (el.tagName === 'A' && el.closest('p, li.inline, .prose, small, .note, .hint, .form-note') && getComputedStyle(el).display === 'inline') return;
    if (el.tagName === 'A' && getComputedStyle(el).display === 'inline') { res.issues.push({ t: 'tap<44(inline-link)', d: desc(el), w: Math.round(r.width), h: Math.round(r.height) }); return; }
    if (r.height < 43.5 || r.width < 43.5) res.issues.push({ t: 'tap<44', d: desc(el), w: Math.round(r.width), h: Math.round(r.height) });
  });
  // img distortion + missing alt + broken
  document.querySelectorAll('img').forEach((img) => {
    if (!vis(img)) return;
    const r = img.getBoundingClientRect();
    if (!img.complete || img.naturalWidth === 0) { res.issues.push({ t: 'img-broken', d: img.src.slice(-50) }); return; }
    const of = getComputedStyle(img).objectFit;
    const nr = img.naturalWidth / img.naturalHeight, rr = r.width / r.height;
    if ((of === 'fill' || of === 'scale-down' || of === 'none') && Math.abs(nr - rr) / nr > 0.04 && of === 'fill') res.issues.push({ t: 'img-distorted', d: img.src.slice(-50), nat: nr.toFixed(2), ren: rr.toFixed(2) });
    if (!img.hasAttribute('alt')) res.issues.push({ t: 'img-no-alt', d: img.src.slice(-50) });
  });
  // overlap between siblings' leaf-ish blocks (text blocks, buttons, images) not nested, not fixed/sticky/absolute
  const cand = all.filter((el) => /^(H[1-6]|P|A|BUTTON|IMG|INPUT|SELECT|TEXTAREA|LABEL|LI|FIGURE|SPAN)$/.test(el.tagName) && !['fixed', 'sticky', 'absolute'].includes(getComputedStyle(el).position) && !el.closest('.site-header, .m-actions, .to-top, [data-parallax], .bg'));
  const cnt = {};
  for (let i = 0; i < cand.length; i++) {
    const a = cand[i], ra = a.getBoundingClientRect();
    for (let j = i + 1; j < Math.min(cand.length, i + 60); j++) {
      const b = cand[j];
      if (a.contains(b) || b.contains(a)) continue;
      const rb = b.getBoundingClientRect();
      const ix = Math.min(ra.right, rb.right) - Math.max(ra.left, rb.left);
      const iy = Math.min(ra.bottom, rb.bottom) - Math.max(ra.top, rb.top);
      if (ix > 3 && iy > 3) {
        // ignore label/input pairs and transform-induced (reveal) states
        if ((a.tagName === 'LABEL' || b.tagName === 'LABEL')) continue;
        const k = desc(a) + ' X ' + desc(b);
        if (!cnt[k]) { cnt[k] = 1; res.issues.push({ t: 'overlap', d: k, ix: Math.round(ix), iy: Math.round(iy) }); }
      }
    }
  }
  // same-row controls different height (input/select/button siblings in same form row)
  document.querySelectorAll('form, .nl-row, .search-form, .field-row, .row').forEach((f) => {
    const ctrls = [...f.querySelectorAll('input:not([type=hidden]):not([type=checkbox]):not([type=radio]), select, button, textarea')].filter(vis);
    for (let i = 0; i < ctrls.length; i++) for (let j = i + 1; j < ctrls.length; j++) {
      const a = ctrls[i].getBoundingClientRect(), b = ctrls[j].getBoundingClientRect();
      if (Math.abs(a.top - b.top) < 12 && a.left !== b.left && (a.right <= b.left + 1 || b.right <= a.left + 1) && ctrls[i].tagName !== 'TEXTAREA' && ctrls[j].tagName !== 'TEXTAREA') {
        if (Math.abs(a.height - b.height) > 2 || Math.abs(a.top - b.top) > 2) res.issues.push({ t: 'row-height-mismatch', d: desc(ctrls[i]) + ' | ' + desc(ctrls[j]), h1: Math.round(a.height), h2: Math.round(b.height), dy: Math.round(a.top - b.top) });
      }
    }
  });
  // checkbox/radio vs label text centre
  document.querySelectorAll('input[type=checkbox], input[type=radio]').forEach((inp) => {
    if (!vis(inp)) return;
    const lab = inp.closest('label') || (inp.id && document.querySelector('label[for="' + inp.id + '"]'));
    if (!lab) { res.issues.push({ t: 'cb-no-label', d: desc(inp) }); return; }
    const range = document.createRange();
    const tn = [...lab.querySelectorAll('*')].concat([lab]).flatMap((e) => [...e.childNodes]).find((n) => n.nodeType === 3 && n.textContent.trim());
    if (!tn) return;
    range.selectNodeContents(tn);
    const rects = range.getClientRects();
    if (!rects.length) return;
    const first = rects[0], ir = inp.getBoundingClientRect();
    const dy = (ir.top + ir.height / 2) - (first.top + first.height / 2);
    if (Math.abs(dy) > 4) res.issues.push({ t: 'cb-misaligned', d: desc(lab), dy: Math.round(dy) });
  });
  // fonts used
  const fam = new Set(all.map((e) => getComputedStyle(e).fontFamily.split(',')[0].replace(/["']/g, '').trim()));
  res.fonts = [...fam];
  return res;
};

const browser = await chromium.launch({ channel: 'chrome' });
const all = {};
for (const w of WIDTHS) {
  const mobile = w < 768;
  const ctx = await browser.newContext({ viewport: { width: w, height: mobile ? 812 : 900 }, reducedMotion: 'reduce', deviceScaleFactor: 1, hasTouch: mobile });
  for (const name of only) {
    const page = await ctx.newPage();
    const errors = [];
    page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text().slice(0, 150)); });
    page.on('pageerror', (e) => errors.push('pageerror ' + e.message.slice(0, 150)));
    await page.addInitScript(() => {
      window.__cls = 0;
      new PerformanceObserver((l) => { for (const e of l.getEntries()) if (!e.hadRecentInput) window.__cls += e.value; }).observe({ type: 'layout-shift', buffered: true });
    });
    const resp = await page.goto(BASE + PAGES[name], { waitUntil: 'load' });
    await page.waitForLoadState('networkidle').catch(() => {});
    // scroll to trigger lazy
    await page.evaluate(async () => { const h = document.documentElement.scrollHeight; for (let y = 0; y < h; y += 500) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 60)); } window.scrollTo(0, 0); });
    await page.waitForTimeout(400);
    const m = await page.evaluate(measure);
    m.status = resp.status(); m.errors = errors; m.cls = await page.evaluate(() => window.__cls);
    m.pageH = await page.evaluate(() => document.documentElement.scrollHeight);
    await page.screenshot({ path: path.join(OUT, `${name}-${w}.png`), fullPage: true });
    all[`${name}@${w}`] = m;
    await page.close();
  }
  await ctx.close();
}
await browser.close();
fs.writeFileSync(path.join(OUT, 'layout-results.json'), JSON.stringify(all, null, 1));
for (const [k, m] of Object.entries(all)) {
  const iss = m.issues.reduce((a, i) => { a[i.t] = (a[i.t] || 0) + 1; return a; }, {});
  console.log(k, 'st', m.status, 'sw', m.scrollW + '/' + m.vw, 'h1', m.h1, 'demo', m.footerDemo, 'cm', m.comments, 'cls', m.cls.toFixed(3), 'err', m.errors.length, JSON.stringify(iss));
}
