import { chromium } from '@playwright/test';
const b = await chromium.launch({ channel: 'chrome' }); 
for (const w of [375,1280]) {
const p = await (await b.newContext({ viewport: { width: w, height: 900 }, reducedMotion: 'reduce' })).newPage();
for (const u of ['/','/catering/','/reservations/','/contact/','/about/','/menu/']) {
  await p.goto('http://localhost:8884'+u, { waitUntil: 'load' });
  const r = await p.evaluate(() => {
    const q = (s) => [...document.querySelectorAll(s)].map(e => { const c = getComputedStyle(e); return `${c.paddingTop}/${c.paddingLeft}`; });
    const sec = [...document.querySelectorAll('main .section, main .hero, main .strip, main .band, main .cta-band, main .page-head')].map(e=>getComputedStyle(e).paddingTop);
    const zero = sec.filter(x=>x==='0px').length;
    const gap = [...document.querySelectorAll('.hero-grid,.split,.side')].map(e=>getComputedStyle(e).gap);
    const panel = [...document.querySelectorAll('.panel')].map(e=>getComputedStyle(e).padding);
    const cta = [...document.querySelectorAll('.cta-band')].map(e=>getComputedStyle(e).textAlign+'/'+getComputedStyle(e.querySelector('h2')||e).textAlign);
    return {n: sec.length, zero, gap, panel, cta, h: document.documentElement.scrollHeight};
  });
  console.log(w, u, JSON.stringify(r));
}}
await b.close();
