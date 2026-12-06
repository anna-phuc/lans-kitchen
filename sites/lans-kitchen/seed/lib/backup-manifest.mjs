// Writes manifest.json for a Lan's Kitchen backup folder (called by seed/backup.sh, PLAN T08).
// Args: <backup dir> <integrity> <row counts "table=live/copy ..."> <page_on_front live/copy>
//       <published pages in copy> <uploads files live/copy> <lk_seed_state>
// Paths in the manifest are relative to the backup folder; no absolute local path is written.
import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';

const [dir, integrity, rows, front, pages, uploads, state] = process.argv.slice(2);
if (!dir || !fs.existsSync(dir)) {
  console.error('backup-manifest: missing backup folder');
  process.exit(1);
}

function walk(p) {
  const st = fs.statSync(p);
  if (!st.isDirectory()) return { files: 1, bytes: st.size };
  let files = 0;
  let bytes = 0;
  for (const name of fs.readdirSync(p)) {
    const r = walk(path.join(p, name));
    files += r.files;
    bytes += r.bytes;
  }
  return { files, bytes };
}

const sha256 = (file) => crypto.createHash('sha256').update(fs.readFileSync(file)).digest('hex');

const entries = {};
for (const name of fs.readdirSync(dir).sort()) {
  if (name === 'manifest.json') continue;
  const full = path.join(dir, name);
  const st = fs.statSync(full);
  entries[name] = st.isDirectory()
    ? { type: 'dir', ...walk(full) }
    : { type: 'file', bytes: st.size, sha256: sha256(full) };
}

const rowChecks = Object.fromEntries(
  (rows || '').trim().split(/\s+/).filter(Boolean).map((pair) => {
    const [table, counts] = pair.split('=');
    const [live, copy] = counts.split('/').map(Number);
    return [table, { live, copy, match: live === copy }];
  }),
);
const [frontLive, frontCopy] = (front || '/').split('/');
const [upLive, upCopy] = (uploads || '/').split('/').map(Number);
const drillOk = Object.values(rowChecks).every((r) => r.match) && frontLive === frontCopy && upLive === upCopy;

const manifest = {
  site: 'lans-kitchen',
  backup: path.basename(dir),
  location: `runtime/backups/lans-kitchen/${path.basename(dir)}/`,
  created_at: new Date().toISOString(),
  site_state: state,
  method: 'Copy only: sqlite3 .backup for the database, cp -Rp for uploads, own code and seed; versions for third-party code; wp-config.php with secrets redacted. Nothing deleted.',
  integrity_check: integrity,
  restore_drill: {
    description: 'Read-only queries on the copied database compared with the live database, and file count of the uploads copy. A full restore on a staging server is MANUAL (no staging in this local setup).',
    row_counts: rowChecks,
    page_on_front: { live: frontLive, copy: frontCopy },
    published_pages_in_copy: Number(pages),
    uploads_files: { live: upLive, copy: upCopy },
    result: drillOk ? 'ok' : 'mismatch',
  },
  total: walk(dir),
  entries,
  notes: 'database.sqlite contains password hashes and form entries; keep it local (runtime/ is git-ignored).',
};

fs.writeFileSync(path.join(dir, 'manifest.json'), JSON.stringify(manifest, null, 2) + '\n');
console.log(`• manifest.json – integrity ${integrity}, restore drill ${manifest.restore_drill.result}, ${manifest.total.files} files, ${(manifest.total.bytes / 1048576).toFixed(1)} MiB`);
if (!drillOk) process.exitCode = 1;
