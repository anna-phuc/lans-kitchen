// axe cho lans-kitchen (reducedMotion). node scripts/lk-axe.mjs
import { chromium } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
const pages = ['/', '/menu/', '/catering/', '/reservations/', '/about/', '/contact/', '/about-this-project/', '/privacy-policy/', '/no-such-page-qc/', '/?s=pho'];
const b = await chromium.launch({ channel: 'chrome' });
for (const W of [375, 1280]) {
  const ctx = await b.newContext({ viewport: { width: W, height: 812 }, reducedMotion: 'reduce' });
  for (const p of pages) {
    const page = await ctx.newPage();
    await page.goto('http://localhost:8884' + p, { waitUntil: 'networkidle' });
    const r = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'best-practice']).analyze();
    const v = r.violations.map((x) => `${x.impact}:${x.id}(${x.nodes.length})`);
    console.log(W, p, v.length ? v.join(' ') : 'clean');
    await page.close();
  }
  await ctx.close();
}
await b.close();
