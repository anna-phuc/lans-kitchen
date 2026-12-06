#!/usr/bin/env bash
# AFTER state of Lan's Kitchen (redesign), built task by task:
#   T11 dishes (lk_dish + lk_course) · T12 meta descriptions · T13 child theme + menus · T14 Elementor Kit + Home
#   T15 WebP images · T16 Menu page · T18 form pages (Reservations, Catering, Contact) · T21 About, About this project,
#   Privacy Policy · T22 hardening (seed/harden.sh) · T23 performance (seed/perf.sh) · T08 UpdraftPlus (updraftplus-local.sh).
# State switch part (also used by seed/state.sh after, T24): lk-legacy (defect simulator) and the SEO plugin
# wordpress-seo are DEACTIVATED (never deleted), lk-core is activated, theme lk-child is activated,
# option lk_seed_state = after. The BEFORE content of each page is kept in post meta lk_before_content /
# lk_before_elementor before it is replaced (seed/lib/elementor-after.php).
# Idempotent: running it again changes nothing. Nothing is deleted.
# Usage (from the project root): bash sites/lans-kitchen/seed/seed-after.sh
set -euo pipefail

SLUG="lans-kitchen"
SEED_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT="$(cd "$SEED_DIR/../../.." && pwd)"
REL_SEED="${SEED_DIR#"$ROOT"/}"

wp() { bash "$ROOT/scripts/wp.sh" "$SLUG" "$@"; }

echo "== Lan's Kitchen: AFTER state =="
cd "$ROOT"

# 1) Plugins: own plugin on, simulator and second SEO plugin off (deactivate only).
wp plugin is-active lk-core || wp plugin activate lk-core
for p in lk-legacy wordpress-seo; do
  if wp plugin is-active "$p"; then
    wp plugin deactivate "$p"
  fi
done

# 2) Child theme (T13).
if [ "$(wp theme list --status=active --field=name --skip-update-check)" != "lk-child" ]; then
  wp theme activate lk-child
fi

# 2b) Settings → Lan's Kitchen (QC-BACKEND BE-LK-01…03): add option lk_site_settings once, never overwrite it.
wp eval-file "$REL_SEED/lib/site-settings.php"

# 3) Optimized WebP images (T15): build only the missing files, import only the missing attachments.
bash "$SEED_DIR/build-optimized.sh"
bash "$SEED_DIR/import-optimized.sh"

# 4) Dishes (T11).
wp eval-file "$REL_SEED/lib/seed-dishes.php"

# 5) Plain pages (T21): About this project, Privacy Policy (before the menus, which link to them).
wp eval-file "$REL_SEED/lib/pages-after.php"

# 5b) Menus (T13): Primary (menu-1) and Footer, pages by slug.
wp eval-file "$REL_SEED/lib/menus-after.php"

# 6) Elementor Kit; Home, Menu, Catering, Reservations, About, Contact layouts; meta descriptions (T12–T21). The admin account is only the
#    acting user for Elementor's capability checks; pages stay authored by lan.nguyen.
ADMIN_USER="$(wp user list --role=administrator --field=user_login | head -1)"
wp eval-file "$REL_SEED/lib/elementor-after.php" --user="$ADMIN_USER"

# 6b) Backups (T08), security (T22) and performance (T23): activate/configure the kept plugins, never install.
bash "$SEED_DIR/updraftplus-local.sh"
bash "$SEED_DIR/harden.sh"
bash "$SEED_DIR/perf.sh"

# 7) State flag + permalinks.
if [ "$(wp option get lk_seed_state 2>/dev/null || true)" != "after" ]; then
  wp option update lk_seed_state after --quiet
  echo "• option lk_seed_state = after"
fi
wp rewrite flush --quiet
echo "✓ AFTER state done"
