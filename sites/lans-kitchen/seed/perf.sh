#!/usr/bin/env bash
# Performance settings of the AFTER state of Lan's Kitchen (PLAN T23, spec phase C step 4). Called by seed-after.sh.
# - Elementor (free) options only, no plugin code edited: CSS of the Kit and of each page printed inline
#   (css_print_method = internal: 2 fewer render-blocking requests), no Google Fonts (fonts are self-hosted in lk-child),
#   font-display swap, Element Cache off (forms carry nonces), Elementor's own image loading attributes off
#   (lk-child sets lazy / fetchpriority itself).
# - WP Super Cache: folder installed by the owner; this script only ACTIVATES it and writes its settings with
#   seed/lib/wpsc-config.php (simple/PHP mode – php -S has no mod_rewrite –, pages live 1800 s, no cache for
#   logged-in users or URLs with a query, gzip copy, X-Static-Export requests bypass the cache).
# jQuery in the footer, hero preload and deferred scripts are code (lk-core/includes/performance.php, lk-child).
# Idempotent: every step compares first and prints only what it changes. Nothing is deleted.
# Usage (from the project root): bash sites/lans-kitchen/seed/perf.sh
set -euo pipefail

SLUG="lans-kitchen"
SEED_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT="$(cd "$SEED_DIR/../../.." && pwd)"
REL_SEED="${SEED_DIR#"$ROOT"/}"

wp() { bash "$ROOT/scripts/wp.sh" "$SLUG" "$@"; }

# set_opt <name> <value>: create or update an option only when the stored value differs.
set_opt() {
  local current
  if current="$(wp option get "$1" 2>/dev/null)"; then
    if [ "$current" != "$2" ]; then
      wp option update "$1" "$2" --quiet
      echo "• option $1 = '$2'"
    fi
  else
    wp option add "$1" "$2" --quiet
    echo "• option $1 added = '$2'"
  fi
}

echo "== Lan's Kitchen: performance (T23) =="
cd "$ROOT"

# 1) Elementor options.
set_opt elementor_css_print_method "internal"
set_opt elementor_google_font "0"
set_opt elementor_font_display "swap"
set_opt elementor_element_cache_ttl "disable"
set_opt elementor_optimized_image_loading "0"

# 2) Phone crops of the Home hero image (LCP), served by lk-child through <picture> (only missing files are made).
wp eval-file "$REL_SEED/lib/hero-mobile.php"

# 2b) WebP sub-sizes made by WordPress over the 150 KB budget are re-encoded in place (QC r1 BUG-008).
wp eval-file "$REL_SEED/lib/subsize-budget.php"

# 3) WP Super Cache: activate (never install) and configure.
if ! wp plugin is-installed wp-super-cache; then
  echo "✗ plugin wp-super-cache is not installed (the owner installs it; see handoff/STATUS.md)" >&2
  exit 1
fi
if ! wp plugin is-active wp-super-cache; then
  wp plugin activate wp-super-cache --quiet
  echo "• plugin wp-super-cache activated"
fi
wp eval-file "$REL_SEED/lib/wpsc-config.php"

echo "✓ Performance settings done"
