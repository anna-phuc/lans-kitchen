// QC form test cho lans-kitchen (mỗi form hợp lệ 1 lần). node scripts/lk-forms.mjs
import { chromium } from '@playwright/test';
import path from 'node:path';
import fs from 'node:fs';
const BASE = 'http://localhost:8884';
const OUT = path.resolve('..', 'sites', 'lans-kitchen', 'qa', 'qc-r2');
const W = Number(process.env.W || 375);
const b = await chromium.launch({ channel: 'chrome' });
const ctx = await b.newContext({ viewport: { width: W, height: 812 }, reducedMotion: 'reduce' });
const log = (...a) => console.log(...a);
const shot = (page, n) => page.screenshot({ path: path.join(OUT, `${n}-${W}.png`), fullPage: true });
const msgs = async (page) => (await page.locator('[role=alert], [role=status], .notice, .form-msg, .err, .error, .success, .lk-notice').allInnerTexts()).map((s) => s.replace(/\s+/g, ' ').trim()).filter(Boolean).slice(0, 8);
async function open(p) {
  const page = await ctx.newPage();
  const errs = [];
  page.on('console', (m) => m.type() === 'error' && errs.push(m.text().slice(0, 120)));
  await page.goto(BASE + p, { waitUntil: 'networkidle' });
  page.errs = errs;
  return page;
}
// ---------- Reservation
{
  const page = await open('/reservations/');
  await page.waitForTimeout(3500); // bẫy thời gian 3 s
  await page.locator('#lk-reservation-form button[type=submit]').click();
  await page.waitForLoadState('networkidle');
  log('RES empty submit url', page.url(), await msgs(page));
  await shot(page, 'res-errors');
  // honeypot
  const p2 = await open('/reservations/');
  await p2.waitForTimeout(3500);
  await p2.fill('#lk-res-date', '2026-12-08'); await p2.selectOption('#lk-res-time', { label: '6:30 PM' }); await p2.selectOption('#lk-res-party', '4');
  await p2.fill('#lk-res-name', 'Honey Pot'); await p2.fill('#lk-res-phone', '7145550100'); await p2.fill('#lk-res-email', 'honey@example.com');
  await p2.evaluate(() => { document.querySelector('#lk-res-website').value = 'http://spam.example'; });
  await p2.check('#lk-res-consent');
  await p2.locator('#lk-reservation-form button[type=submit]').click();
  await p2.waitForLoadState('networkidle');
  log('RES honeypot url', p2.url(), await msgs(p2));
  // valid
  const p3 = await open('/reservations/');
  await p3.waitForTimeout(3500);
  await p3.fill('#lk-res-date', '2026-12-08'); await p3.selectOption('#lk-res-time', { label: '6:30 PM' }); await p3.selectOption('#lk-res-party', '4');
  await p3.fill('#lk-res-name', 'QC Reservation Tester'); await p3.fill('#lk-res-phone', '7145550111'); await p3.fill('#lk-res-email', 'qc.res@example.com');
  await p3.check('#lk-res-consent');
  await p3.locator('#lk-reservation-form button[type=submit]').click();
  await p3.waitForLoadState('networkidle');
  log('RES valid url', p3.url(), await msgs(p3), (await p3.locator('body').innerText()).match(/LK-\d+/g));
  await shot(p3, 'res-success');
}
// ---------- Catering
{
  const page = await open('/catering/');
  await page.waitForTimeout(3500);
  log('CAT estimate default', (await page.locator('[role=status]').first().innerText()).replace(/\s+/g, ' '));
  await page.fill('#lk-cat-guests', '40');
  await page.check('input[name=package][value=signature]');
  await page.fill('#lk-cat-event-date', '2027-01-16');
  await page.fill('#lk-cat-name', 'QC Catering Tester'); await page.fill('#lk-cat-email', 'qc.cat@example.com'); await page.fill('#lk-cat-phone', '7145550122');
  await page.check('#lk-cat-consent');
  // invalid first: guests 5
  await page.fill('#lk-cat-guests', '5');
  await page.locator('form button[type=submit]:has-text("quote")').click();
  await page.waitForLoadState('networkidle');
  log('CAT guests=5 url', page.url(), await msgs(page));
  await shot(page, 'cat-errors');
  const p2 = await open('/catering/');
  await p2.waitForTimeout(3500);
  await p2.fill('#lk-cat-guests', '40');
  await p2.check('input[name=package][value=signature]');
  log('CAT estimate 40x32', (await p2.locator('[role=status]').first().innerText()).replace(/\s+/g, ' '));
  await p2.fill('#lk-cat-event-date', '2027-01-16');
  await p2.fill('#lk-cat-name', 'QC Catering Tester'); await p2.fill('#lk-cat-email', 'qc.cat@example.com'); await p2.fill('#lk-cat-phone', '7145550122');
  await p2.check('#lk-cat-consent');
  await p2.locator('form button[type=submit]:has-text("quote")').click();
  await p2.waitForLoadState('networkidle');
  log('CAT valid url', p2.url(), await msgs(p2), (await p2.locator('body').innerText()).match(/LK-\d+|\$[\d,]+/g));
  await shot(p2, 'cat-success');
}
// ---------- Contact
{
  const page = await open('/contact/');
  // time trap: gửi ngay
  await page.fill('#lk-con-name', 'QC Fast'); await page.fill('#lk-con-email', 'qc.fast@example.com'); await page.fill('#lk-con-message', 'This message is sent too fast on purpose.'); await page.check('#lk-con-consent');
  await page.locator('#lk-contact-form button[type=submit]').click();
  await page.waitForLoadState('networkidle');
  log('CON too-fast url', page.url(), await msgs(page));
  const p2 = await open('/contact/');
  await p2.waitForTimeout(3500);
  await p2.fill('#lk-con-name', 'QC Contact'); await p2.fill('#lk-con-email', 'not-an-email'); await p2.fill('#lk-con-message', 'short');
  await p2.locator('#lk-contact-form button[type=submit]').click();
  await p2.waitForLoadState('networkidle');
  log('CON invalid url', p2.url(), await msgs(p2));
  await shot(p2, 'contact-errors');
  const p3 = await open('/contact/');
  await p3.waitForTimeout(3500);
  await p3.fill('#lk-con-name', 'QC Contact Tester'); await p3.fill('#lk-con-email', 'qc.contact@example.com');
  await p3.fill('#lk-con-message', 'Hello, this is a QC test message to check that the contact form stores and notifies.'); await p3.check('#lk-con-consent');
  await p3.locator('#lk-contact-form button[type=submit]').click();
  await p3.waitForLoadState('networkidle');
  log('CON valid url', p3.url(), await msgs(p3));
  await shot(p3, 'contact-success');
}
// ---------- Newsletter
{
  const page = await open('/about/');
  await page.waitForTimeout(3500);
  await page.fill('#lk-nl-email', 'bad@@x'); await page.locator('#newsletter button[type=submit]').click();
  await page.waitForLoadState('networkidle');
  log('NL invalid url', page.url(), await msgs(page));
  await shot(page, 'nl-errors');
  const p2 = await open('/about/');
  await p2.waitForTimeout(3500);
  await p2.fill('#lk-nl-email', 'qc.newsletter@example.com'); await p2.locator('#newsletter button[type=submit]').click();
  await p2.waitForLoadState('networkidle');
  log('NL valid url', p2.url(), await msgs(p2));
  await shot(p2, 'nl-success');
}
await b.close();
