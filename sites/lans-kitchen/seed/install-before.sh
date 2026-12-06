#!/usr/bin/env bash
# Install and switch on the BEFORE plugin stack of the old Lan's Kitchen site (PLAN T03).
# Source of truth: seed/plugins-before.txt. Packages come from wordpress.org only (WP-CLI install = GET).
# Idempotent: installs only what is missing, activates/deactivates only what differs. Nothing is deleted.
# A plugin that is already installed in another version is left as is (no downgrade); the frozen BEFORE
# measurements of T06 stay the reference.
# Usage (from the project root): bash sites/lans-kitchen/seed/install-before.sh
set -euo pipefail

SLUG="lans-kitchen"
SEED_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT="$(cd "$SEED_DIR/../../.." && pwd)"
LIST="$SEED_DIR/plugins-before.txt"

wp() { bash "$ROOT/scripts/wp.sh" "$SLUG" "$@"; }

echo "== Lan's Kitchen: BEFORE plugin stack =="

# Current state, read once: name,status,version
STATE="$(wp plugin list --fields=name,status,version --format=csv --skip-update-check | tail -n +2)"
cur_version() { echo "$STATE" | awk -F, -v n="$1" '$1 == n { print $3 }'; }
cur_status()  { echo "$STATE" | awk -F, -v n="$1" '$1 == n { print $2 }'; }

TO_ACTIVATE=()
TO_DEACTIVATE=()
while read -r type slug version want _role; do
  case "$type" in ''|'#'*) continue ;; esac

  if [ "$type" = "theme" ]; then
    have="$(wp theme get "$slug" --field=version 2>/dev/null || true)"
    if [ -z "$have" ]; then
      wp theme install "$slug" --version="$version"
    elif [ "$have" != "$version" ]; then
      echo "  theme $slug is $have (pinned $version); kept, no downgrade"
    fi
    if [ "$want" = "active" ] && [ "$(wp theme list --status=active --field=name --skip-update-check)" != "$slug" ]; then
      wp theme activate "$slug"
    fi
    continue
  fi

  have="$(cur_version "$slug")"
  if [ -z "$have" ]; then
    case "$version" in
      bundled) echo "✗ $slug should ship with WordPress but is missing" >&2; exit 1 ;;
      latest)  wp plugin install "$slug" ;;
      *)       wp plugin install "$slug" --version="$version" ;;
    esac
  elif [ "$version" != "latest" ] && [ "$version" != "bundled" ] && [ "$have" != "$version" ]; then
    echo "  plugin $slug is $have (pinned $version); kept, no downgrade"
  fi

  status="$(cur_status "$slug")"
  if [ "$want" = "active" ] && [ "$status" != "active" ]; then TO_ACTIVATE+=("$slug"); fi
  if [ "$want" = "inactive" ] && [ "$status" = "active" ]; then TO_DEACTIVATE+=("$slug"); fi
done < "$LIST"

# Own plugins: the defect simulator runs only in BEFORE, lk-core only in AFTER.
[ "$(cur_status lk-legacy)" = "active" ] || TO_ACTIVATE+=("lk-legacy")
[ "$(cur_status lk-core)" = "active" ] && TO_DEACTIVATE+=("lk-core")

if [ ${#TO_DEACTIVATE[@]} -gt 0 ]; then wp plugin deactivate "${TO_DEACTIVATE[@]}"; fi
# One at a time so a plugin that fails on SQLite is easy to spot.
for p in ${TO_ACTIVATE[@]+"${TO_ACTIVATE[@]}"}; do wp plugin activate "$p"; done

if [ "$(wp option get lk_seed_state 2>/dev/null || true)" != "before" ]; then
  wp option update lk_seed_state before --quiet
  echo "• option lk_seed_state = before"
fi

ACTIVE="$(wp plugin list --status=active --field=name --skip-update-check | grep -v -x 'sqlite-database-integration' | wc -l | tr -d ' ')"
echo "✓ BEFORE stack ready: $ACTIVE active plugins (sqlite-database-integration not counted), theme $(wp theme list --status=active --field=name --skip-update-check)"
