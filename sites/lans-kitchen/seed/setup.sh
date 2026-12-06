#!/usr/bin/env bash
# Base configuration for Lan's Kitchen on the local site (both "before" and "after" states).
# Idempotent: each step checks the current value first and only changes what differs. Nothing is deleted.
# Usage (from the project root): bash sites/lans-kitchen/seed/setup.sh
set -euo pipefail

SLUG="lans-kitchen"
SEED_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT="$(cd "$SEED_DIR/../../.." && pwd)"

wp() { bash "$ROOT/scripts/wp.sh" "$SLUG" "$@"; }

# set_opt <name> <value> [stored form]: update an option only when the stored value differs.
# Some options (blogname, blogdescription) are stored HTML-escaped, so the stored form can be passed.
set_opt() {
  local current expected="${3:-$2}"
  current="$(wp option get "$1" 2>/dev/null || true)"
  if [ "$current" != "$expected" ]; then
    wp option update "$1" "$2" --quiet
    echo "• option $1 = '$2'"
  fi
}

# set_const <NAME> <raw value> <value printed by wp config get>
set_const() {
  local current
  current="$(wp config get "$1" --type=constant 2>/dev/null || true)"
  if [ "$current" != "$3" ]; then
    wp config set "$1" "$2" --raw --type=constant --quiet
    echo "• wp-config $1 = $2"
  fi
}

# draft_by_slug <post_type> <slug>: move a default sample item to draft (never delete).
draft_by_slug() {
  local id
  id="$(wp post list --post_type="$1" --name="$2" --post_status=publish --format=ids)"
  if [ -n "$id" ]; then
    wp post update "$id" --post_status=draft --comment_status=closed --ping_status=closed --quiet
    echo "• $1 '$2' (#$id) -> draft"
  fi
}

echo "== Lan's Kitchen base setup =="

# 1) Parent theme. The "before" state runs an older Hello Elementor (version pinned in plugins-before.txt);
#    the child theme lk-child needs the parent to be installed. Activation is done by install-before.sh / state.sh.
if ! wp theme is-installed hello-elementor; then
  HELLO_VER="$(awk '$1 == "theme" && $2 == "hello-elementor" { print $3 }' "$SEED_DIR/plugins-before.txt" 2>/dev/null || true)"
  if [ -n "$HELLO_VER" ]; then
    wp theme install hello-elementor --version="$HELLO_VER"
  else
    wp theme install hello-elementor
  fi
fi

# 2) Language, time, identity
if [ "$(wp option get WPLANG 2>/dev/null || true)" != "" ]; then
  wp site switch-language en_US
fi
set_opt timezone_string "America/Los_Angeles"
set_opt date_format "F j, Y"
set_opt time_format "g:i A"
set_opt start_of_week "0"
set_opt blogname "Lan's Kitchen" "Lan&#039;s Kitchen"
set_opt blogdescription "Vietnamese family kitchen in Westminster, California"
set_opt blog_public "1"

# 3) Registration off
set_opt users_can_register "0"
set_opt default_role "subscriber"

# 4) Discussion: comments and pings closed everywhere (cross-site requirement 6)
set_opt default_comment_status "closed"
set_opt default_ping_status "closed"
set_opt default_pingback_flag "0"

# 5) Permalinks /%postname%/
if [ "$(wp option get permalink_structure)" != "/%postname%/" ]; then
  wp rewrite structure '/%postname%/' --quiet
  echo "• permalink_structure = /%postname%/"
fi
wp rewrite flush --quiet

# 6) Default sample content -> draft (kept, not deleted)
draft_by_slug post hello-world
draft_by_slug page sample-page

# 7) Fictional author who owns every public page (never the admin account)
BIO="Lan Nguyen grew up in Hue, where she learned to cook beside her mother at a charcoal stove. She opened Lan's Kitchen in Westminster to share the slow broths, fresh herbs and family-style dishes of central Vietnam. She still tastes every pot of pho before the doors open."
if ! wp user get lan.nguyen --field=ID >/dev/null 2>&1; then
  wp user create lan.nguyen lan.nguyen@example.com --role=editor --display_name="Lan Nguyen" \
    --first_name=Lan --last_name=Nguyen --description="$BIO" --porcelain >/dev/null
  echo "• user lan.nguyen (editor) created"
fi
if [ "$(wp user get lan.nguyen --field=roles)" != "editor" ]; then
  wp user set-role lan.nguyen editor
fi
if [ "$(wp user meta get lan.nguyen description 2>/dev/null || true)" != "$BIO" ]; then
  wp user update lan.nguyen --description="$BIO" --display_name="Lan Nguyen" --quiet
  echo "• user lan.nguyen bio updated"
fi

# 8) wp-config flags (value as printed by `wp config get`)
set_const DISALLOW_FILE_EDIT true 1
set_const WP_DEBUG true 1
set_const WP_DEBUG_LOG true 1
set_const WP_DEBUG_DISPLAY false ""

echo "✓ Setup done: $(wp option get home)"
