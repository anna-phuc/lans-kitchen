// Shared helpers for the Lan's Kitchen audit scripts (measure, capture, crawl-links, axe).
// Modules (Playwright, Lighthouse, axe) are loaded from qa/node_modules; nothing is installed here.
// Output never contains absolute local paths: sanitize() rewrites them before a file is written.
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath, pathToFileURL } from 'node:url';

export const SLUG = 'lans-kitchen';
export const AUDIT_DIR = path.dirname(fileURLToPath(import.meta.url));
export const ROOT = path.resolve(AUDIT_DIR, '..', '..', '..');
const QA_MODULES = path.join(ROOT, 'qa', 'node_modules');

const sites = JSON.parse(fs.readFileSync(path.join(ROOT, 'qa', 'sites.json'), 'utf8'));
export const BASE = (process.env.LK_BASE_URL || sites[SLUG].url).replace(/\/$/, '');

/** Import a package (or a file inside it) from qa/node_modules. */
export async function qaImport(spec) {
  return import(pathToFileURL(path.join(QA_MODULES, spec)).href);
}

/** Load Playwright's chromium from qa/node_modules. */
export async function chromium() {
  const mod = await qaImport('playwright/index.mjs');
  return mod.chromium;
}

/** Run WP-CLI through the guarded wrapper; returns trimmed stdout. */
export function wp(...args) {
  return execFileSync('bash', [path.join(ROOT, 'scripts', 'wp.sh'), SLUG, ...args], {
    cwd: ROOT,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe'],
  }).trim();
}

/** Output folder for a state ("before" or "after"). */
export function stateDir(state) {
  if (!['before', 'after'].includes(state)) {
    throw new Error(`Unknown state "${state}" (use before or after)`);
  }
  const dir = path.join(AUDIT_DIR, state);
  fs.mkdirSync(dir, { recursive: true });
  return dir;
}

/** The site must be in the state that is being measured (option lk_seed_state). */
export function assertSiteState(state) {
  let current = '';
  try {
    current = wp('option', 'get', 'lk_seed_state');
  } catch {
    current = '';
  }
  if (current !== state) {
    throw new Error(`Site is in state "${current || 'unknown'}", not "${state}". Switch first (seed/state.sh).`);
  }
}

/** A frozen file is never overwritten unless --force is given. */
export function guardFrozen(file, force) {
  if (fs.existsSync(file) && !force) {
    throw new Error(`${path.relative(ROOT, file)} already exists (frozen). Use --force to measure again.`);
  }
}

/** Replace absolute local paths (project root, home folder) by relative/neutral ones. */
export function sanitize(text) {
  const home = os.homedir();
  return text.split(ROOT).join('.').split(home).join('~');
}

export function writeJson(file, data) {
  fs.writeFileSync(file, sanitize(JSON.stringify(data, null, 2)) + '\n');
}

/** Active plugins split into counted plugins, the defect simulator and infrastructure. */
export function activePlugins() {
  const rows = JSON.parse(wp('plugin', 'list', '--fields=name,status,version', '--format=json', '--skip-update-check'));
  const active = rows.filter((r) => r.status === 'active');
  const infra = ['sqlite-database-integration'];
  const simulator = ['lk-legacy'];
  return {
    counted: active.filter((r) => !infra.includes(r.name) && !simulator.includes(r.name)),
    simulator: active.filter((r) => simulator.includes(r.name)),
    infrastructure: rows.filter((r) => infra.includes(r.name)).map((r) => r.name),
    all: rows,
  };
}

export function relative(file) {
  return path.relative(ROOT, file);
}
