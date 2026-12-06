// axe-core accessibility scan for Lan's Kitchen: Home and Menu before (PLAN T07), every public page after (T26, QC r1).
// Usage (from the project root, server running):
//   node sites/lans-kitchen/audit/axe.mjs before [--force]
//   node sites/lans-kitchen/audit/axe.mjs after  [--force]
// Runs @axe-core/playwright (from qa/node_modules, WCAG 2.0/2.1 A + AA tags) at 1280 px and 375 px and
// writes audit/<state>/axe.json (violations with impact, rule, help text, node count, first targets).
// Browser context uses reducedMotion: 'reduce' (T26; see the note at newContext).
import path from 'node:path';
import {
  BASE, assertSiteState, chromium, guardFrozen, qaImport, relative, stateDir, writeJson,
} from './lib.mjs';

const args = process.argv.slice(2);
const state = args.find((a) => !a.startsWith('--')) || 'before';
const force = args.includes('--force');

// BEFORE (frozen, T07): Home and Menu. AFTER (T26, QC r1 BUG-006): every public page, so a rule failing on an inner
// page (e.g. link-in-text-block on /catering/) cannot hide behind a clean Home/Menu result.
const PAGES = state === 'before'
  ? [
    { key: 'home', path: '/' },
    { key: 'menu', path: '/menu/' },
  ]
  : [
    { key: 'home', path: '/' },
    { key: 'menu', path: '/menu/' },
    { key: 'catering', path: '/catering/' },
    { key: 'reservations', path: '/reservations/' },
    { key: 'about', path: '/about/' },
    { key: 'contact', path: '/contact/' },
    { key: 'about-this-project', path: '/about-this-project/' },
    { key: 'privacy-policy', path: '/privacy-policy/' },
    { key: '404', path: '/no-such-page/' },
    { key: 'search', path: '/?s=pho' },
  ];
const VIEWPORTS = { desktop: { width: 1280, height: 800 }, mobile: { width: 375, height: 812 } };

const outDir = stateDir(state);
const outFile = path.join(outDir, 'axe.json');
guardFrozen(outFile, force);
assertSiteState(state);

const { AxeBuilder } = await qaImport('@axe-core/playwright/dist/index.mjs');
const browserType = await chromium();
const browser = await browserType.launch({ channel: 'chrome' });
const report = { state, site: BASE, scanned_at: new Date().toISOString(), tags: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'], pages: {}, totals: {} };

try {
  for (const page of PAGES) {
    for (const [name, viewport] of Object.entries(VIEWPORTS)) {
      // reducedMotion: 'reduce' – the after state reveals sections while scrolling; axe would otherwise read colours
      // in the middle of a fade (false color-contrast). The before state has no motion, so the setting changes nothing there.
      const context = await browser.newContext({ viewport, reducedMotion: 'reduce' });
      const tab = await context.newPage();
      await tab.goto(BASE + page.path, { waitUntil: 'load', timeout: 120000 });
      const result = await new AxeBuilder({ page: tab }).withTags(report.tags).analyze();
      report.tool = `axe-core ${result.testEngine.version}`;
      const violations = result.violations.map((v) => ({
        id: v.id,
        impact: v.impact,
        help: v.help,
        nodes: v.nodes.length,
        targets: v.nodes.slice(0, 5).map((n) => n.target.join(' ')),
      }));
      const count = (impact) => violations.filter((v) => v.impact === impact).length;
      report.pages[`${page.key}-${name}`] = {
        url: page.path,
        viewport: viewport.width,
        violations: violations.length,
        critical: count('critical'),
        serious: count('serious'),
        moderate: count('moderate'),
        minor: count('minor'),
        passes: result.passes.length,
        details: violations,
      };
      console.log(`• ${page.key} ${name}: ${violations.length} rules violated (critical ${count('critical')}, serious ${count('serious')})`);
      await context.close();
    }
  }
} finally {
  await browser.close();
}

const all = Object.values(report.pages);
report.totals = {
  rules_violated_home_mobile: report.pages['home-mobile'].violations,
  rules_violated_home_menu: ['home-mobile', 'home-desktop', 'menu-mobile', 'menu-desktop'].reduce((n, k) => n + report.pages[k].violations, 0),
  rules_violated_all_pages: all.reduce((n, p) => n + p.violations, 0),
  pages_scanned: all.length,
  serious_or_critical_rules_all_pages: all.reduce((n, p) => n + p.critical + p.serious, 0),
};
writeJson(outFile, report);
console.log(`✓ ${relative(outFile)}`);
