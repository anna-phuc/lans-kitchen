// Lighthouse measurements for the Lan's Kitchen case study (PLAN T06 before, T26 after).
// Usage (from the project root, server running on the site URL):
//   node sites/lans-kitchen/audit/measure.mjs before [--runs=3] [--force]
//   node sites/lans-kitchen/audit/measure.mjs after  [--runs=3] [--force]
// For Home and Menu, mobile and desktop, Lighthouse runs N times (default 3, headless Chrome, default
// Lighthouse throttling); the run with the median Performance score is saved as
// audit/<state>/lh-<page>-<form>.json. audit/<state>/metrics.json collects the numbers of every run.
// The "before" files are frozen: they are never overwritten without --force.
import fs from 'node:fs';
import path from 'node:path';
import {
  BASE, activePlugins, assertSiteState, guardFrozen, qaImport, relative, sanitize, stateDir, wp, writeJson,
} from './lib.mjs';

const args = process.argv.slice(2);
const state = args.find((a) => !a.startsWith('--')) || 'before';
const force = args.includes('--force');
const runs = Number((args.find((a) => a.startsWith('--runs=')) || '--runs=3').split('=')[1]) || 3;

const PAGES = [
  { key: 'home', path: '/' },
  { key: 'menu', path: '/menu/' },
];
const FORMS = ['mobile', 'desktop'];
const CATEGORIES = ['performance', 'accessibility', 'seo', 'best-practices'];

const outDir = stateDir(state);
const metricsFile = path.join(outDir, 'metrics.json');
guardFrozen(metricsFile, force);
assertSiteState(state);

const { default: lighthouse } = await qaImport('lighthouse/core/index.js');
const { default: desktopConfig } = await qaImport('lighthouse/core/config/desktop-config.js');
const chromeLauncher = await qaImport('chrome-launcher/dist/index.js');

function summarize(lhr) {
  const score = (k) => Math.round((lhr.categories[k]?.score ?? 0) * 100);
  const num = (k) => lhr.audits[k]?.numericValue ?? null;
  const resources = lhr.audits['resource-summary']?.details?.items ?? [];
  const byType = Object.fromEntries(resources.map((r) => [r.resourceType, { requests: r.requestCount, bytes: r.transferSize }]));
  return {
    performance: score('performance'),
    accessibility: score('accessibility'),
    seo: score('seo'),
    best_practices: score('best-practices'),
    lcp: +(num('largest-contentful-paint') / 1000).toFixed(2),
    cls: +(num('cumulative-layout-shift') ?? 0).toFixed(3),
    fcp: +(num('first-contentful-paint') / 1000).toFixed(2),
    tbt_ms: Math.round(num('total-blocking-time') ?? 0),
    speed_index: +(num('speed-index') / 1000).toFixed(2),
    bytes: Math.round(num('total-byte-weight') ?? 0),
    requests: lhr.audits['network-requests']?.details?.items?.length ?? null,
    by_type: byType,
  };
}

async function runOnce(url, form) {
  const chrome = await chromeLauncher.launch({ chromeFlags: ['--headless=new', '--no-first-run', '--no-default-browser-check'] });
  try {
    const flags = { port: chrome.port, output: 'json', logLevel: 'error', onlyCategories: CATEGORIES };
    const result = await lighthouse(url, flags, form === 'desktop' ? desktopConfig : undefined);
    return result.lhr;
  } finally {
    await chrome.kill();
  }
}

const plugins = activePlugins();
const metrics = {
  state,
  site: BASE,
  measured_at: new Date().toISOString(),
  tool: '',
  runs_per_page: runs,
  method: 'Lighthouse (Node API) in headless Chrome, default throttling (mobile = simulated Moto G Power + slow 4G, desktop = desktop preset). The saved JSON is the run with the median Performance score; every run is listed under "runs". Local numbers, not PageSpeed Insights.',
  // Headline numbers = Home, mobile (median run), PLAN T06 / S4-AC1.
  performance: null,
  accessibility: null,
  seo: null,
  best_practices: null,
  lcp: null,
  cls: null,
  bytes: null,
  requests: null,
  plugins: plugins.counted.length,
  plugins_detail: {
    counted: plugins.counted.map((p) => `${p.name} ${p.version}`),
    defect_simulator: plugins.simulator.map((p) => `${p.name} ${p.version}`),
    not_counted: 'sqlite-database-integration (infrastructure, loaded by the db.php drop-in) and must-use plugins',
  },
  theme: wp('theme', 'list', '--status=active', '--field=name', '--skip-update-check'),
  pages: {},
};

for (const page of PAGES) {
  for (const form of FORMS) {
    const url = BASE + page.path;
    const list = [];
    for (let i = 0; i < runs; i++) {
      process.stdout.write(`• ${page.key} ${form} run ${i + 1}/${runs} … `);
      const lhr = await runOnce(url, form);
      if (lhr.runtimeError) {
        throw new Error(`Lighthouse error on ${url}: ${lhr.runtimeError.code} ${lhr.runtimeError.message}`);
      }
      metrics.tool = `Lighthouse ${lhr.lighthouseVersion}`;
      const s = summarize(lhr);
      console.log(`perf ${s.performance}, LCP ${s.lcp} s, ${s.bytes} B, ${s.requests} requests`);
      list.push({ lhr, s });
    }
    const sorted = [...list].sort((a, b) => a.s.performance - b.s.performance);
    const median = sorted[Math.floor(sorted.length / 2)];
    const file = path.join(outDir, `lh-${page.key}-${form}.json`);
    fs.writeFileSync(file, sanitize(JSON.stringify(median.lhr)) + '\n');
    metrics.pages[`${page.key}-${form}`] = {
      url: page.path,
      form_factor: form,
      report: path.basename(file),
      ...median.s,
      runs: list.map((r) => {
        const { by_type: _ignored, ...rest } = r.s;
        return rest;
      }),
    };
    console.log(`  → ${relative(file)} (median perf ${median.s.performance})`);
  }
}

const head = metrics.pages['home-mobile'];
for (const k of ['performance', 'accessibility', 'seo', 'best_practices', 'lcp', 'cls', 'bytes', 'requests']) {
  metrics[k] = head[k];
}
writeJson(metricsFile, metrics);
console.log(`✓ ${relative(metricsFile)}: Home mobile perf ${metrics.performance}, a11y ${metrics.accessibility}, SEO ${metrics.seo}, LCP ${metrics.lcp} s, CLS ${metrics.cls}, ${metrics.bytes} B, ${metrics.requests} requests, ${metrics.plugins} plugins`);
