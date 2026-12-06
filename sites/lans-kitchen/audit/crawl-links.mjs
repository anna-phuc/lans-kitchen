// Internal link crawler for Lan's Kitchen (replaces Broken Link Checker; PLAN T07 before, T22/T26 after).
// Usage (from the project root, server running):
//   node sites/lans-kitchen/audit/crawl-links.mjs before [--force]
//   node sites/lans-kitchen/audit/crawl-links.mjs after  [--force]
// Starts at Home, renders every internal HTML page in Chrome (Playwright), collects every <a href>,
// checks each internal URL with HEAD (no redirect following, then follows up to 5 hops) and writes
// audit/<state>/links.json. External links are listed but never requested.
import path from 'node:path';
import {
  BASE, assertSiteState, chromium, guardFrozen, relative, stateDir, writeJson,
} from './lib.mjs';

const args = process.argv.slice(2);
const state = args.find((a) => !a.startsWith('--')) || 'before';
const force = args.includes('--force');
const MAX_PAGES = 80;

const outDir = stateDir(state);
const outFile = path.join(outDir, 'links.json');
guardFrozen(outFile, force);
assertSiteState(state);

const origin = new URL(BASE).origin;
const skip = (u) => /\/wp-(admin|login\.php)|\/xmlrpc\.php|\/feed\/?$|[?&]replytocom=/.test(u.pathname + u.search);
const normalize = (href, from) => {
  try {
    const u = new URL(href, from);
    u.hash = '';
    return u;
  } catch {
    return null;
  }
};

const browserType = await chromium();
const browser = await browserType.launch({ channel: 'chrome' });
const context = await browser.newContext({ viewport: { width: 1280, height: 800 } });
const links = new Map(); // url -> { found_on:Set, texts:Set }
const external = new Map();
const queue = [BASE + '/'];
const crawled = new Set();
const checked = new Map();

async function check(url) {
  if (checked.has(url)) return checked.get(url);
  const hops = [];
  let current = url;
  let status = 0;
  for (let i = 0; i < 6; i++) {
    const res = await context.request.fetch(current, { method: 'HEAD', maxRedirects: 0, failOnStatusCode: false, timeout: 60000 });
    status = res.status();
    const location = res.headers().location;
    hops.push({ url: current.replace(origin, ''), status });
    if (status >= 300 && status < 400 && location) {
      current = new URL(location, current).href;
      continue;
    }
    break;
  }
  const result = {
    status: hops[0].status,
    final_status: status,
    redirects_to: hops.length > 1 ? hops[hops.length - 1].url : null,
    hops,

  };
  checked.set(url, result);
  return result;
}

try {
  const page = await context.newPage();
  while (queue.length && crawled.size < MAX_PAGES) {
    const url = queue.shift();
    if (crawled.has(url)) continue;
    crawled.add(url);
    const res = await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 120000 }).catch(() => null);
    if (!res || res.status() >= 400 || !(res.headers()['content-type'] || '').includes('text/html')) continue;
    const anchors = await page.$$eval('a[href]', (as) => as.map((a) => ({ href: a.getAttribute('href'), text: (a.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 80) })));
    for (const { href, text } of anchors) {
      if (!href || /^(mailto:|tel:|javascript:|#)/i.test(href)) continue;
      const u = normalize(href, url);
      if (!u || !/^https?:$/.test(u.protocol)) continue;
      if (u.origin !== origin) {
        const e = external.get(u.href) || { found_on: new Set() };
        e.found_on.add(new URL(url).pathname);
        external.set(u.href, e);
        continue;
      }
      if (skip(u)) continue;
      const entry = links.get(u.href) || { found_on: new Set(), texts: new Set() };
      entry.found_on.add(new URL(url).pathname);
      if (text) entry.texts.add(text);
      links.set(u.href, entry);
      if (!crawled.has(u.href) && !queue.includes(u.href) && !/\.(pdf|jpe?g|png|webp|svg|gif|zip)$/i.test(u.pathname)) {
        queue.push(u.href);
      }
    }
  }

  const rows = [];
  for (const [url, entry] of links) {
    const r = await check(url);
    rows.push({
      url: url.replace(origin, ''),
      status: r.status,
      final_status: r.final_status,
      redirects_to: r.redirects_to,
      dead: r.final_status >= 400 || r.final_status === 0,
      link_texts: [...entry.texts].sort(),
      found_on: [...entry.found_on].sort(),
    });
  }
  rows.sort((a, b) => a.url.localeCompare(b.url));
  const dead = rows.filter((r) => r.dead);
  writeJson(outFile, {
    state,
    site: BASE,
    crawled_at: new Date().toISOString(),
    pages_crawled: crawled.size,
    internal_links_checked: rows.length,
    dead_links: dead.length,
    dead: dead.map((r) => ({ url: r.url, status: r.final_status, link_texts: r.link_texts, found_on: r.found_on })),
    redirects: rows.filter((r) => r.redirects_to).map((r) => ({ url: r.url, status: r.status, to: r.redirects_to, final_status: r.final_status })),
    external_not_checked: [...external.keys()].sort(),
    links: rows,
  });
  console.log(`✓ ${relative(outFile)}: ${crawled.size} pages crawled, ${rows.length} internal links, ${dead.length} dead`);
  for (const d of dead) console.log(`  ✗ ${d.final_status} ${d.url} (on ${d.found_on.join(', ')})`);
} finally {
  await browser.close();
}
