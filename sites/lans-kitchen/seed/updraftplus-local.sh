#!/usr/bin/env bash
# UpdraftPlus (free) for Lan's Kitchen, PLAN T08: LOCAL storage only.
# The plugin folder was installed by the owner; this script never installs, it only activates and sets options:
#   - no remote storage (updraft_service = none), no account, no UpdraftCentral, no e-mail report;
#   - manual schedule (files and database), keep 2 sets, backups in wp-content/updraft/ (local disk).
# The free version has no WP-CLI command, so the first backup is started by the owner in wp-admin
# (Settings > UpdraftPlus Backups > Backup Now), see handoff/RELEASE.md. seed/backup.sh stays the scripted backup.
# Idempotent. Usage (from the project root): bash sites/lans-kitchen/seed/updraftplus-local.sh
set -euo pipefail

SLUG="lans-kitchen"
SEED_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT="$(cd "$SEED_DIR/../../.." && pwd)"

wp() { bash "$ROOT/scripts/wp.sh" "$SLUG" "$@"; }

echo "== Lan's Kitchen: UpdraftPlus, local storage only =="

if ! wp plugin is-installed updraftplus; then
  echo "• updraftplus is not installed (the owner installs it; this script does not)" >&2
  exit 1
fi
if ! wp plugin is-active updraftplus; then
  wp plugin activate updraftplus
fi

set_opt() {
  local current
  current="$(wp option get "$1" 2>/dev/null || true)"
  if [ "$current" != "$2" ]; then
    wp option update "$1" "$2" --quiet
    echo "• option $1 = '$2'"
  fi
}

set_opt updraft_service none
set_opt updraft_interval manual
set_opt updraft_interval_database manual
set_opt updraft_retain 2
set_opt updraft_retain_db 2
set_opt updraft_dir updraft
set_opt updraft_email ''
set_opt updraft_report_warningsonly ''
set_opt updraft_report_wholebackup ''

echo "✓ UpdraftPlus active, local storage only, no schedule, no e-mail"
