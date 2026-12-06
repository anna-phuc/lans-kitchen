// Before/after comparison for the Lan's Kitchen case study (PLAN T26, S4-AC1, S4-AC2, S4-AC10).
// Usage (from the project root): node sites/lans-kitchen/audit/compare.mjs
// Reads audit/before/metrics.json (frozen, T06) and audit/after/metrics.json (T26), prints the headline table
// (Home, mobile, median of 3 Lighthouse runs), PASS/FAIL for the acceptance checks (exit code 1 on any FAIL) and
// MET/MISS for the extra LCP target.
import fs from 'node:fs';
import path from 'node:path';
import { AUDIT_DIR } from './lib.mjs';

const read = (state) => JSON.parse(fs.readFileSync(path.join(AUDIT_DIR, state, 'metrics.json'), 'utf8'));
const before = read('before');
const after = read('after');

const rows = [
  ['Performance (Home, mobile)', 'performance'],
  ['Accessibility', 'accessibility'],
  ['SEO', 'seo'],
  ['Best practices', 'best_practices'],
  ['LCP (s)', 'lcp'],
  ['CLS', 'cls'],
  ['Total page weight (bytes)', 'bytes'],
  ['Requests', 'requests'],
  ['Active plugins (counted)', 'plugins'],
];
console.log('| Measure | Before | After |');
console.log('| --- | --- | --- |');
for (const [label, key] of rows) console.log(`| ${label} | ${before[key]} | ${after[key]} |`);

const checks = [
  ['Home mobile Performance >= 85', after.performance >= 85],
  ['Home mobile Performance gain >= 30', after.performance - before.performance >= 30],
  ['Home mobile Accessibility >= 90', after.accessibility >= 90],
  ['Home mobile CLS < 0.1', after.cls < 0.1],
  ['Menu mobile Performance >= 85', after.pages['menu-mobile'].performance >= 85],
  ['Active plugins <= 10', after.plugins <= 10],
];
// PLAN T23 / C-3 also aim at LCP < 2.5 s. Reported separately (MISS, not FAIL) so the acceptance checks above stay
// exactly S4-AC2/S4-AC10; the case study states the LCP result and its cause.
const targets = [['Home mobile LCP < 2.5 s (PLAN T23 / C-3 target)', after.lcp < 2.5]];
let failed = 0;
for (const [label, ok] of checks) {
  if (!ok) failed += 1;
  console.log(`${ok ? 'PASS' : 'FAIL'}  ${label}`);
}
for (const [label, ok] of targets) console.log(`${ok ? 'MET ' : 'MISS'}  ${label} (measured ${after.lcp} s)`);
console.log(`Home mobile: ${before.performance} -> ${after.performance} (+${after.performance - before.performance}); LCP ${before.lcp} s -> ${after.lcp} s`);
process.exit(failed ? 1 : 0);
