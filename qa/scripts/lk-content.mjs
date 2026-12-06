// SEO/schema/link/nội dung lans-kitchen. node scripts/lk-content.mjs
import { chromium } from '@playwright/test';
const B = 'http://localhost:8884';
const pages = ['/', '/menu/', '/catering/', '/reservations/', '/about/', '/contact/', '/about-this-project/', '/privacy-policy/', '/no-such-page-qc/', '/?s=pho'];
const b = await chromium.launch({ channel: 'chrome' });
const ctx = await b.newContext({ viewport: { width: 1280, height: 800 } });
const links = new Set();
for (const p of pages) {
  const page = await ctx.newPage();
  await page.goto(B + p, { waitUntil: 'networkidle' });
  const r = await page.evaluate(() => {
    const q = (s) => document.querySelector(s);
    const ld = [...document.querySelectorAll('script[type="application/ld+json"]')].map((s) => { try { const j = JSON.parse(s.textContent); return (j['@graph'] || [j]).map((x) => x['@type']).join(','); } catch (e) { return 'PARSE-ERROR'; } });
    return {
      title: document.title, desc: (q('meta[name=description]') || {}).content || '', canon: (q('link[rel=canonical]') || {}).href || '', og: !!q('meta[property="og:title"]'), icon: !!q('link[rel~=icon]'),
      robots: (q('meta[name=robots]') || {}).content || '', lang: document.documentElement.lang, ld,
      lorem: /lorem ipsum/i.test(document.body.innerText), viet: (document.body.innerText.match(/\b(Đặt bàn|Liên hệ|Trang chủ|Thực đơn|Gửi|Xin chào)\b/g) || []),
      noAlt: [...document.images].filter((i) => !i.hasAttribute('alt')).length, emptyAltInContent: [...document.images].filter((i) => i.getAttribute('alt') === '' && !i.closest('[aria-hidden=true]')).length,
      links: [...document.querySelectorAll('a[href]')].map((a) => a.href),
      extReq: performance.getEntriesByType('resource').map((e) => e.name).filter((n) => !n.startsWith('http://localhost:8884')).length,
    };
  });
  r.links.forEach((l) => l.startsWith(B) && links.add(l.split('#')[0]));
  console.log(p, JSON.stringify({ ...r, links: undefined, desc: r.desc.length + ' chars', title: r.title }));
  await page.close();
}
let dead = 0;
for (const l of links) { const res = await ctx.request.get(l, { maxRedirects: 5 }); if (res.status() >= 400) { dead++; console.log('DEAD', res.status(), l); } }
console.log('links checked', links.size, 'dead', dead);
const sm = await (await ctx.request.get(B + '/wp-sitemap.xml')).text(); console.log('sitemap', sm.length, (sm.match(/<loc>/g) || []).length, 'locs');
const posts = await (await ctx.request.get(B + '/wp-sitemap-posts-page-1.xml')).text(); console.log('pages in sitemap', (posts.match(/<loc>[^<]*/g) || []).join(' '));
const fav = await ctx.request.get(B + '/favicon.ico'); console.log('favicon.ico', fav.status());
await b.close();
