#!/usr/bin/env bash
# BEFORE state content of Lan's Kitchen (PLAN T05): heavy originals in the Media Library, MetaSlider +
# Smart Slider on Home, six messy Elementor pages authored by lan.nguyen, old menus with two dead links,
# static front page. Requires seed/setup.sh and seed/install-before.sh.
# Idempotent (lk_seed_key / lk_seed_hash), nothing is deleted.
# Usage (from the project root): bash sites/lans-kitchen/seed/seed-before.sh
set -euo pipefail

SLUG="lans-kitchen"
SEED_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT="$(cd "$SEED_DIR/../../.." && pwd)"
REL_SEED="${SEED_DIR#"$ROOT"/}"

wp() { bash "$ROOT/scripts/wp.sh" "$SLUG" "$@"; }

echo "== Lan's Kitchen: BEFORE content =="

# 1) Heavy originals on disk (builds only the missing ones).
COUNT=$(find "$SEED_DIR/originals" -name '*.jpg' -size +3M -size -5M | wc -l | tr -d ' ')
if [ "$COUNT" -lt 8 ]; then
  bash "$SEED_DIR/fetch-originals.sh"
fi

# 2) Media, sliders, Elementor pages, front page, menus. The admin account is only the acting user
#    (Elementor capability checks); every page is authored by lan.nguyen.
ADMIN_USER="$(wp user list --role=administrator --field=user_login | head -1)"
cd "$ROOT"
wp eval-file "$REL_SEED/lib/elementor-before.php" --user="$ADMIN_USER"

# 3) Permalinks for the new pages.
wp rewrite flush --quiet
echo "✓ BEFORE content done"
