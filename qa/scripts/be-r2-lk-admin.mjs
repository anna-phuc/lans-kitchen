// QC-BACKEND vòng 2 – LK: Settings (hợp lệ / sai / khôi phục), đổi giá gói catering → Catering + form ước tính (KHÔNG lưu trang nào).
import { launch, watch, login } from './be-r2-lib.mjs';
const BASE = 'http://localhost:8884';
const out = {};
const browser = await launch();
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await ctx.newPage();
const sink = { console: [], failed: [] };
watch(page, sink);
out.login = await login(page, BASE);
const S = (f) => `[name="lk_site_settings[${f}]"]`;
const PRICE1 = '[name="lk_site_settings[packages][1][price]"]';
const front = async (u) => (await (await ctx.request.get(BASE + u)).text());
const SETTINGS = BASE + '/wp-admin/options-general.php?page=lk-settings';
const save = async () => { await Promise.all([page.waitForURL(/settings-updated/), page.click('#submit')]); };
const msgs = async () => (await page.locator('.wrap .settings-error, .wrap .notice').allInnerTexts()).map((m) => m.replace(/\s+/g, ' ').trim().slice(0, 170)).filter((m) => !/PHP 8\.2/.test(m));

await page.goto(SETTINGS);
out.h1 = (await page.locator('.wrap h1').first().innerText()).trim();
out.inputCount = await page.locator('[name^="lk_site_settings["]').count();
const orig = { phone: await page.inputValue(S('phone')), closes: await page.inputValue(S('closes')), about: await page.inputValue(S('footer_about')), price1: await page.inputValue(PRICE1), email: await page.inputValue(S('email')) };

// 1) hợp lệ
await page.fill(S('phone'), '(714) 555-0188');
await page.fill(S('closes'), '22:00');
await page.fill(S('footer_about'), 'QC2 admin saved footer intro');
await page.fill(PRICE1, '35');
await save();
out.validMsgs = await msgs();
const pages = {};
for (const u of ['/', '/catering/', '/contact/', '/reservations/']) {
  const h = await front(u);
  pages[u] = { newPhone: (h.match(/555-0188/g) || []).length, oldPhone: (h.match(/555-0142/g) || []).length, intro: h.includes('QC2 admin saved footer intro'), pm10: /10(:00)? PM/.test(h), dataPrice35: (h.match(/data-price="35"/g) || []).length, per35: (h.match(/\$35/g) || []).length };
}
out.validFront = pages;
// form ước tính trên Catering (trình duyệt): gói Signature, 20 khách → $700
await page.goto(BASE + '/catering/');
const sel = page.locator('select[name*="package"], input[name*="package"]').first();
out.estimateControls = { pkg: await page.locator('[name*="package"]').count(), guests: await page.locator('input[type=number]').count() };
const radios = page.locator('input[type=radio][name*="package"]');
if (await radios.count()) { await radios.nth(1).check({ force: true }); } else if (await page.locator('select[name*="package"]').count()) { await page.selectOption('select[name*="package"]', { index: 1 }); }
await page.locator('input[type=number]').first().fill('20');
await page.waitForTimeout(600); // bắt buộc: ước tính tính lại sau debounce JS
out.estimateText = ((await page.locator('[data-lk-estimate], .lk-estimate, [id*="estimate"]').first().innerText().catch(() => '')) || '').replace(/\s+/g, ' ').slice(0, 120);
out.estimateBody700 = (await page.locator('main').innerText()).includes('$700');

// 2) sai: email sai + guests_min 500 (tắt validate phía trình duyệt để thử server)
await page.goto(SETTINGS);
await page.evaluate(() => { document.querySelectorAll('form').forEach((f) => { f.noValidate = true; }); });
await page.fill(S('email'), 'not-an-email');
await page.fill(S('guests_min'), '500');
await page.fill(PRICE1, '0');
await save();
out.invalidMsgs = await msgs();
await page.goto(SETTINGS);
out.invalidKept = { email: await page.inputValue(S('email')), guests_min: await page.inputValue(S('guests_min')), price1: await page.inputValue(PRICE1) };

// 3) khôi phục
await page.fill(S('phone'), orig.phone);
await page.fill(S('closes'), orig.closes);
await page.fill(S('footer_about'), orig.about);
await page.fill(PRICE1, orig.price1);
await save();
const h = await front('/catering/'); const hh = await front('/');
out.restored = { oldPhone: (hh.match(/555-0142/g) || []).length, newPhone: (hh.match(/555-0188/g) || []).length, qc2: hh.includes('QC2'), dataPrice32: (h.match(/data-price="32"/g) || []).length, dataPrice35: (h.match(/data-price="35"/g) || []).length };
out.orig = { price1: orig.price1, closes: orig.closes };
out.settingsConsole = [...sink.console];
console.log(JSON.stringify(out, null, 1));
await browser.close();
