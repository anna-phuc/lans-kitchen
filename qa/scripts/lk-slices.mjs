// Cắt ảnh toàn trang thành các lát để xem: node scripts/lk-slices.mjs <outdir> <path> <width> [sliceH]
import { chromium } from '@playwright/test';
import fs from 'node:fs';
const [outdir, p, w, sh] = process.argv.slice(2);
fs.mkdirSync(outdir, { recursive: true });
const W = Number(w), SH = Number(sh || 1300);
const b = await chromium.launch({ channel: 'chrome' });
const ctx = await b.newContext({ viewport: { width: W, height: 900 }, reducedMotion: 'reduce' });
const page = await ctx.newPage();
await page.goto('http://localhost:8884' + p, { waitUntil: 'load' });
await page.waitForLoadState('networkidle').catch(() => {});
await page.evaluate(async () => { const h = document.documentElement.scrollHeight; for (let y = 0; y < h; y += 500) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 50)); } window.scrollTo(0, 0); });
await page.waitForTimeout(300);
const H = await page.evaluate(() => document.documentElement.scrollHeight);
const name = (p.replace(/[^a-z0-9]+/gi, '_') || 'home') + '-' + W;
let i = 0;
for (let y = 0; y < H; y += SH) {
  await page.screenshot({ path: `${outdir}/${name}-${i}.png`, fullPage: true, clip: { x: 0, y, width: W, height: Math.min(SH, H - y) } });
  i++;
}
console.log(name, H, i);
await b.close();
