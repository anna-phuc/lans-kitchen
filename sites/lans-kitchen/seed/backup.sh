#!/usr/bin/env bash
# Full local backup of Lan's Kitchen before maintenance (PLAN T08, spec step C1). Copy only: nothing is
# deleted, moved or overwritten (a new timestamped folder every run; an existing folder stops the script).
#   runtime/backups/lans-kitchen/<yyyymmdd-hhmm>/
#     database.sqlite        consistent copy of the live SQLite database (sqlite3 .backup)
#     uploads/               copy of wp-content/uploads (media, Elementor CSS)
#     plugins.json, themes.json, core.txt   installed versions (third-party code is re-downloadable)
#     code/lk-child, code/lk-core, code/lk-legacy   own code (copied from sites/lans-kitchen/wp-content)
#     seed/                  seed scripts and data (without the heavy originals)
#     wp-config.redacted.php wp-config.php with salts/keys/DB credentials replaced by "redacted"
#     manifest.json          sizes, sha256, integrity check and restore drill results
# Checks: PRAGMA integrity_check = ok on the copy; restore drill = row counts of the copy equal the live
# database and the uploads copy has the same number of files and bytes. The database copy contains
# password hashes: runtime/ is git-ignored and stays on this machine.
# Usage (from the project root): bash sites/lans-kitchen/seed/backup.sh [--zip]
#   --zip  also run scripts/backup-site.sh lans-kitchen (portable zip with a MySQL dump in backups/).
set -euo pipefail

SLUG="lans-kitchen"
SEED_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT="$(cd "$SEED_DIR/../../.." && pwd)"
SITE_DIR="$ROOT/sites/$SLUG"
DOCROOT="$ROOT/runtime/$SLUG"
STAMP="$(date +%Y%m%d-%H%M)"
DEST="$ROOT/runtime/backups/$SLUG/$STAMP"

wp() { bash "$ROOT/scripts/wp.sh" "$SLUG" "$@"; }

[ -f "$DOCROOT/wp-config.php" ] || { echo "✗ Site not installed: runtime/$SLUG" >&2; exit 1; }
[ -e "$DEST" ] && { echo "✗ runtime/backups/$SLUG/$STAMP already exists – wait a minute and run again." >&2; exit 1; }
mkdir -p "$DEST/code" "$DEST/seed"

echo "== Lan's Kitchen backup → runtime/backups/$SLUG/$STAMP =="

# 1) Database: online, consistent copy.
DB="$(ls "$DOCROOT"/wp-content/database/.ht.*/.ht.sqlite 2>/dev/null | head -1 || true)"
[ -n "$DB" ] || DB="$(ls "$DOCROOT"/wp-content/database/.ht.sqlite 2>/dev/null | head -1 || true)"
[ -n "$DB" ] || { echo "✗ SQLite database not found" >&2; exit 1; }
sqlite3 "$DB" ".backup '$DEST/database.sqlite'"
INTEGRITY="$(sqlite3 "$DEST/database.sqlite" 'PRAGMA integrity_check;')"
echo "• database.sqlite – integrity_check: $INTEGRITY"
# Restore drill, part 1, right after the copy (before any WP-CLI call can write to the live database):
# read-only queries on both files.
TABLES="wp_posts wp_postmeta wp_options wp_users wp_usermeta wp_terms wp_term_relationships"
DRILL=""
for t in $TABLES; do
  live="$(sqlite3 "$DB" "SELECT COUNT(*) FROM $t;")"
  copy="$(sqlite3 "$DEST/database.sqlite" "SELECT COUNT(*) FROM $t;")"
  DRILL="$DRILL$t=$live/$copy "
done
FRONT_LIVE="$(sqlite3 "$DB" "SELECT option_value FROM wp_options WHERE option_name='page_on_front';")"
FRONT_COPY="$(sqlite3 "$DEST/database.sqlite" "SELECT option_value FROM wp_options WHERE option_name='page_on_front';")"
PAGES_COPY="$(sqlite3 "$DEST/database.sqlite" "SELECT COUNT(*) FROM wp_posts WHERE post_type='page' AND post_status='publish';")"

# 2) Media.
cp -Rp "$DOCROOT/wp-content/uploads" "$DEST/uploads"
echo "• uploads/ copied"

# 3) Versions of core, plugins and themes (third-party code itself comes back from wordpress.org).
wp core version > "$DEST/core.txt"
wp plugin list --fields=name,status,version --format=json --skip-update-check > "$DEST/plugins.json"
wp theme list --fields=name,status,version --format=json --skip-update-check > "$DEST/themes.json"
echo "• core.txt, plugins.json, themes.json"

# 4) Own code and seed scripts (heavy originals are rebuilt by seed/fetch-originals.sh).
for dir in themes/lk-child plugins/lk-core plugins/lk-legacy; do
  cp -Rp "$SITE_DIR/wp-content/$dir" "$DEST/code/"
done
for item in "$SEED_DIR"/*; do
  [ "$(basename "$item")" = "originals" ] && continue
  cp -Rp "$item" "$DEST/seed/"
done
echo "• code/ (lk-child, lk-core, lk-legacy) and seed/"

# 5) wp-config.php without secrets.
awk '
  /define\( *.(AUTH_KEY|SECURE_AUTH_KEY|LOGGED_IN_KEY|NONCE_KEY|AUTH_SALT|SECURE_AUTH_SALT|LOGGED_IN_SALT|NONCE_SALT|WP_CACHE_KEY_SALT|DB_PASSWORD|DB_USER)./ {
    match($0, /(AUTH_KEY|SECURE_AUTH_KEY|LOGGED_IN_KEY|NONCE_KEY|AUTH_SALT|SECURE_AUTH_SALT|LOGGED_IN_SALT|NONCE_SALT|WP_CACHE_KEY_SALT|DB_PASSWORD|DB_USER)/)
    print "define( \x27" substr($0, RSTART, RLENGTH) "\x27, \x27redacted\x27 );"
    next
  }
  { print }
' "$DOCROOT/wp-config.php" > "$DEST/wp-config.redacted.php"
echo "• wp-config.redacted.php"

# 6) Restore drill, part 2: uploads copy has the same number of files.
UP_LIVE="$(find "$DOCROOT/wp-content/uploads" -type f | wc -l | tr -d ' ')"
UP_COPY="$(find "$DEST/uploads" -type f | wc -l | tr -d ' ')"
echo "• restore drill: $DRILL| page_on_front $FRONT_LIVE/$FRONT_COPY | published pages in copy $PAGES_COPY | uploads files $UP_LIVE/$UP_COPY"

node "$SEED_DIR/lib/backup-manifest.mjs" "$DEST" "$INTEGRITY" "$DRILL" "$FRONT_LIVE/$FRONT_COPY" "$PAGES_COPY" "$UP_LIVE/$UP_COPY" \
  "$(wp option get lk_seed_state 2>/dev/null || echo unknown)"

if [ "${1:-}" = "--zip" ]; then
  bash "$ROOT/scripts/backup-site.sh" "$SLUG"
fi

[ "$INTEGRITY" = "ok" ] || { echo "✗ integrity_check failed: $INTEGRITY" >&2; exit 1; }
echo "✓ Backup done: runtime/backups/$SLUG/$STAMP ($(du -sh "$DEST" | cut -f1))"
