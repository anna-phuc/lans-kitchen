#!/usr/bin/env bash
# Plugin cleanup of Lan's Kitchen (PLAN T10, spec step C3): DEACTIVATE what is not needed, never delete.
# Source of truth: seed/plugins-after.txt. Plugins marked "inactive" are switched off (folders stay on disk; the
# owner deletes them later, see handoff/RELEASE.md). Plugins marked "active" that are installed are switched on;
# plugins not installed yet are reported as pending (they are installed in their own task, never here).
# lk-legacy (defect simulator) is left to the state switch (seed-after.sh / state.sh after).
# Sets lk_seed_state = "maintenance" when the site is no longer the frozen "before" state, so the before
# measurement scripts refuse to run on it. Idempotent.
# Usage (from the project root): bash sites/lans-kitchen/seed/cleanup-plugins.sh
set -euo pipefail

SLUG="lans-kitchen"
SEED_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT="$(cd "$SEED_DIR/../../.." && pwd)"
LIST="$SEED_DIR/plugins-after.txt"

wp() { bash "$ROOT/scripts/wp.sh" "$SLUG" "$@"; }

echo "== Lan's Kitchen: plugin cleanup (deactivate only) =="

STATE="$(wp plugin list --fields=name,status --format=csv --skip-update-check | tail -n +2)"
cur_status() { echo "$STATE" | awk -F, -v n="$1" '$1 == n { print $2 }'; }

OFF=()
ON=()
PENDING=()
while read -r slug want task _note; do
  case "$slug" in ''|'#'*) continue ;; esac
  status="$(cur_status "$slug")"
  if [ "$want" = "inactive" ]; then
    [ "$status" = "active" ] && OFF+=("$slug")
  elif [ "$want" = "active" ]; then
    if [ -z "$status" ]; then PENDING+=("$slug ($task)");
    elif [ "$status" != "active" ]; then ON+=("$slug"); fi
  fi
done < "$LIST"

if [ ${#OFF[@]} -gt 0 ]; then
  wp plugin deactivate "${OFF[@]}"
else
  echo "• nothing to deactivate"
fi
for p in ${ON[@]+"${ON[@]}"}; do wp plugin activate "$p"; done
for p in ${PENDING[@]+"${PENDING[@]}"}; do echo "• pending, not installed yet: $p"; done

if [ "$(wp option get lk_seed_state 2>/dev/null || true)" = "before" ]; then
  wp option update lk_seed_state maintenance --quiet
  echo "• option lk_seed_state = maintenance (frozen before measurements stay in audit/before/)"
fi

# Check: every active plugin is in the after list (active), the infrastructure drop-in or the simulator.
ALLOWED="$(awk '$1 !~ /^#/ && $2 == "active" { print $1 }' "$LIST") sqlite-database-integration lk-legacy"
ACTIVE="$(wp plugin list --status=active --field=name --skip-update-check)"
BAD=""
for p in $ACTIVE; do
  case " $(echo $ALLOWED) " in *" $p "*) ;; *) BAD="$BAD $p" ;; esac
done
COUNT="$(echo "$ACTIVE" | grep -v -x -e sqlite-database-integration -e lk-legacy | grep -c . || true)"
INACTIVE="$(wp plugin list --status=inactive --format=count --skip-update-check)"
[ -z "$BAD" ] || { echo "✗ active but not in plugins-after.txt:$BAD" >&2; exit 1; }
echo "✓ Active plugins (without sqlite-database-integration and lk-legacy): $COUNT; inactive plugins kept on disk: $INACTIVE"
