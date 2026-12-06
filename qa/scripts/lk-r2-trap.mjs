import { chromium } from '@playwright/test';
const b = await chromium.launch({ channel: 'chrome' });
const ctx = await b.newContext({ viewport: { width: 375, height: 812 }, reducedMotion: 'reduce' });
const msgs = async (p) => (await p.locator('[role=alert], [role=status], .lk-notice, .form-msg').allInnerTexts()).map(s=>s.replace(/\s+/g,' ').trim()).filter(Boolean);
async function go(wait) {
  const p = await ctx.newPage();
  const r = await p.goto('http://localhost:8884/contact/', { waitUntil: 'networkidle' });
  console.log('cache hdr', r.headers()['x-wp-super-cache'], 'lk_ts', (await p.locator('#lk-contact-form [name=lk_ts], form [name=lk_ts]').first().inputValue()).length > 10);
  await p.fill('#lk-con-name', 'QC Round2').catch(()=>{});
  await p.fill('#lk-con-email', 'qc.r2@example.com');
  await p.fill('#lk-con-message', 'Round two time trap check message for the kitchen team.');
  await p.check('#lk-con-consent');
  if (wait) await p.waitForTimeout(wait);
  await p.locator('#lk-contact-form button[type=submit], form button[type=submit]:has-text("Send")').first().click();
  await p.waitForLoadState('networkidle');
  console.log(wait ? 'DELAYED' : 'IMMEDIATE', p.url(), await msgs(p));
  await p.screenshot({ path: `../sites/lans-kitchen/qa/qc-r2/trap-${wait?'delayed':'immediate'}-375.png`, fullPage: true });
}
await go(0); await go(3500);
await b.close();
