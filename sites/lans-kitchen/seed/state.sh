#!/usr/bin/env bash
# Switch Lan's Kitchen between the two states of the case study (PLAN T24, section 1 "TRƯỚC và SAU").
#
#   bash sites/lans-kitchen/seed/state.sh after    # redesign: lk-core + lk-child, 7 plugins, new pages
#   bash sites/lans-kitchen/seed/state.sh before   # old site rebuilt: 15 old plugins + lk-legacy, Hello Elementor
#
# Nothing is deleted. The switch only activates/deactivates plugins, switches the theme, writes options and moves
# pages between draft and publish; page layouts are overwritten with wp_update_post / Elementor (revisions kept,
# the "before" layout is also kept in post meta lk_before_*). Running a state twice changes nothing the second time.
# Plugin versions are never downgraded, so the official BEFORE numbers stay the frozen files in audit/before/ (T06).
#
# before = deactivate the after-only plugins (lk-core, updraftplus, two-factor, limit-login-attempts-reloaded);
#          WP Super Cache stays active with caching OFF (its deactivation hook would delete wp-content/cache);
#          seed/install-before.sh (plugins-before.txt + lk-legacy, theme hello-elementor, lk_seed_state = before);
#          seed/seed-before.sh (old Elementor layouts, sliders, old menus with the two dead links);
#          pages that only exist in the redesign (About this project, Privacy Policy) -> draft;
#          Elementor CSS back to external files (default of the old site).
# after  = seed/cleanup-plugins.sh (plugins-after.txt: deactivate the old stack, activate the kept plugins);
#          seed/seed-after.sh (lk-legacy off, lk-child, content, menus, layouts, then harden.sh, perf.sh,
#          updraftplus-local.sh; lk_seed_state = after).
set -euo pipefail

SLUG="lans-kitchen"
SEED_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT="$(cd "$SEED_DIR/../../.." && pwd)"
REL_SEED="${SEED_DIR#"$ROOT"/}"
STATE="${1:-}"

wp() { bash "$ROOT/scripts/wp.sh" "$SLUG" "$@"; }

cd "$ROOT"

case "$STATE" in
  before)
    echo "== Lan's Kitchen: switching to BEFORE =="
    # 1) Page cache off first, so no redesigned page is ever served in the before state.
    if wp plugin is-active wp-super-cache; then
      wp eval-file "$REL_SEED/lib/wpsc-off.php"
    fi
    # 2) Plugins that the old site did not have (deactivate only).
    OFF=()
    for p in two-factor limit-login-attempts-reloaded updraftplus; do
      if wp plugin is-active "$p"; then OFF+=("$p"); fi
    done
    if [ ${#OFF[@]} -gt 0 ]; then wp plugin deactivate "${OFF[@]}"; fi
    # 3) Old plugin stack, lk-legacy on, lk-core off, Hello Elementor, lk_seed_state = before.
    bash "$SEED_DIR/install-before.sh"
    # 4) Old content (idempotent; re-saves a layout only when it differs).
    bash "$SEED_DIR/seed-before.sh"
    # 5) Pages added by the redesign are not on the old site: draft (never deleted).
    for slug in about-this-project privacy-policy; do
      id="$(wp post list --post_type=page --name="$slug" --post_status=publish --format=ids)"
      if [ -n "$id" ]; then
        wp post update "$id" --post_status=draft --quiet
        echo "• page /$slug/ (#$id) -> draft"
      fi
    done
    # 6) Elementor CSS as separate files, as on the old site.
    if [ "$(wp option get elementor_css_print_method 2>/dev/null || true)" != "external" ]; then
      wp option update elementor_css_print_method external --quiet
      echo "• option elementor_css_print_method = external"
    fi
    ;;
  after)
    echo "== Lan's Kitchen: switching to AFTER =="
    bash "$SEED_DIR/cleanup-plugins.sh"
    bash "$SEED_DIR/seed-after.sh"
    ;;
  *)
    echo "Usage: bash sites/lans-kitchen/seed/state.sh before|after" >&2
    exit 2
    ;;
esac

PAGES="$(wp post list --post_type=page --post_status=publish --format=count)"
DISHES="$(wp post list --post_type=lk_dish --post_status=publish --format=count 2>/dev/null || echo 0)"
ACTIVE="$(wp plugin list --status=active --field=name --skip-update-check | grep -v -x -e sqlite-database-integration -e lk-legacy | grep -c . || true)"
echo "✓ state = $(wp option get lk_seed_state) · theme $(wp theme list --status=active --field=name --skip-update-check) · published pages $PAGES · dishes $DISHES · active plugins $ACTIVE (without SQLite and lk-legacy)"
