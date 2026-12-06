// Screenshots and visible-defect facts for the Lan's Kitchen case study (PLAN T06 before, T26 after).
// Usage (from the project root, server running):
//   node sites/lans-kitchen/audit/capture.mjs before [--force]
//   node sites/lans-kitchen/audit/capture.mjs after  [--force]
// Writes audit/<state>/{home,menu}-{desktop,mobile}.png (full page; desktop 1280 px, mobile 375 px) and
// audit/<state>/capture.json (console errors, font families in use, horizontal overflow, H1 count,
// meta descriptions, lazy images, mobile menu toggle result). Playwright with the installed Chrome.
import path from 'node:path';
import {
  BASE, assertSiteState, chromium, guardFrozen, relative, stateDir, writeJson,
} from './lib.mjs';

const args = process.argv.slice(2);
const state = args.find((a) => !a.startsWith('--')) || 'before';
const force = args.includes('--force');

const PAGES = [
  { key: 'home', path: '/' },
  { key: 'menu', path: '/menu/' },
];
const VIEWPORTS = {
  desktop: { viewport: { width: 1280, height: 800 }, deviceScaleFactor: 1 },
  mobile: { viewport: { width: 375, height: 812 }, deviceScaleFactor: 1, isMobile: true, hasTouch: true },
};

const outDir = stateDir(state);
const factsFile = path.join(outDir, 'capture.json');
guardFrozen(factsFile, force);
assertSiteState(state);

const browserType = await chromium();
// Larger GPU/raster budget: the 5000 px originals otherwise leave empty tiles in full-page shots.
const browser = await browserType.launch({ channel: 'chrome', args: ['--force-gpu-mem-available-mb=4096', '--disable-gpu-rasterization'] });
const facts = { state, site: BASE, captured_at: new Date().toISOString(), pages: {} };

try {
  for (const page of PAGES) {
    for (const [name, options] of Object.entries(VIEWPORTS)) {
      const context = await browser.newContext(options);
      const tab = await context.newPage();
      const consoleErrors = [];
      tab.on('console', (msg) => {
        if (msg.type() === 'error') consoleErrors.push(msg.text());
      });
      tab.on('pageerror', (err) => consoleErrors.push(String(err.message || err)));

      const response = await tab.goto(BASE + page.path, { waitUntil: 'load', timeout: 120000 });
      await tab.waitForLoadState('networkidle', { timeout: 60000 }).catch(() => {});

      // Scroll through the page so every image is requested and painted, then wait for decoding:
      // the BEFORE originals are 5000 px JPEGs and decode slowly.
      await tab.evaluate(async () => {
        const step = Math.max(300, Math.floor(window.innerHeight * 0.8));
        for (let y = 0; y < document.documentElement.scrollHeight; y += step) {
          window.scrollTo(0, y);
          await new Promise((r) => setTimeout(r, 150));
        }
        await Promise.all([...document.images].map((img) => (img.complete ? img.decode() : new Promise((r) => { img.onload = r; img.onerror = r; })).catch(() => {})));
        window.scrollTo(0, 0);
      });
      await tab.waitForTimeout(2500);

      const info = await tab.evaluate(() => {
        const families = new Set();
        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
        while (walker.nextNode()) {
          const el = walker.currentNode.parentElement;
          if (!el || !walker.currentNode.textContent.trim()) continue;
          const cs = getComputedStyle(el);
          if (cs.display === 'none' || cs.visibility === 'hidden') continue;
          families.add(cs.fontFamily.split(',')[0].replace(/["']/g, '').trim());
        }
        const imgs = [...document.images];
        return {
          title: document.title,
          h1: document.querySelectorAll('h1').length,
          meta_description: document.querySelectorAll('meta[name="description"]').length,
          font_families: [...families].sort(),
          images: imgs.length,
          images_lazy: imgs.filter((i) => i.getAttribute('loading') === 'lazy').length,
          images_without_alt: imgs.filter((i) => !(i.getAttribute('alt') || '').trim()).length,
          largest_image_px: imgs.reduce((m, i) => Math.max(m, i.naturalWidth), 0),
          scroll_width: document.documentElement.scrollWidth,
          inner_width: window.innerWidth,
          page_height: document.documentElement.scrollHeight,
        };
      });

      let menuToggle = null;
      if (name === 'mobile') {
        const toggle = tab.locator('.site-navigation-toggle, .lk-nav-toggle, button[aria-controls]').first();
        if (await toggle.count() && await toggle.isVisible()) {
          await toggle.click({ timeout: 5000 }).catch(() => {});
          await tab.waitForTimeout(400);
          menuToggle = await toggle.evaluate((el) => ({
            aria_expanded: el.getAttribute('aria-expanded'),
            aria_controls: el.getAttribute('aria-controls'),
          }));
          // The panel the toggle opens: its aria-controls target, else Hello Elementor's mobile dropdown.
          menuToggle.menu_visible_after_click = await tab.evaluate((controls) => {
            const nav = (controls && document.getElementById(controls)) || document.querySelector('.site-navigation-dropdown');
            if (!nav) return false;
            const r = nav.getBoundingClientRect();
            return r.height > 0 && getComputedStyle(nav).visibility !== 'hidden';
          }, menuToggle.aria_controls);
          // Close again so the screenshot shows the page as a visitor first sees it.
          await toggle.click({ timeout: 5000 }).catch(() => {});
          await tab.waitForTimeout(300);
        } else {
          menuToggle = { visible: false };
        }
      }

      const shot = path.join(outDir, `${page.key}-${name}.png`);
      if (state === 'after') {
        // Full-page shot: the fixed mobile action bar (DR-01) would be painted in the middle of the page at its
        // first-viewport position; pin it to the end of the page instead (QC r1, after images). Screenshot only.
        await tab.addStyleTag({ content: 'body{position:relative}.m-actions{position:absolute!important}' });
        await tab.waitForTimeout(200);
      }
      await tab.screenshot({ path: shot, fullPage: true });
      facts.pages[`${page.key}-${name}`] = {
        url: page.path,
        status: response ? response.status() : null,
        viewport: options.viewport.width,
        screenshot: path.basename(shot),
        console_errors: consoleErrors,
        ...info,
        horizontal_overflow: info.scroll_width > options.viewport.width,
        mobile_menu: menuToggle,
      };
      console.log(`• ${relative(shot)} – ${info.font_families.length} fonts, ${consoleErrors.length} console errors, scrollWidth ${info.scroll_width} vs viewport ${options.viewport.width}`);
      await context.close();
    }
  }
} finally {
  await browser.close();
}

writeJson(factsFile, facts);
console.log(`✓ ${relative(factsFile)}`);
