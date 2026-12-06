#!/usr/bin/env bash
# Update third-party plugins and the parent theme from wordpress.org (PLAN T09, spec step C2).
# Run seed/backup.sh first. WordPress core is NOT updated here (PLAN section 8 #5: core update is MANUAL on
# a staging server). Own code (lk-child, lk-core, lk-legacy) carries "Update URI: false" and is never touched.
# Each plugin is updated on its own so one failure (for example a release that needs a newer PHP) does not
# stop the others; the failure is recorded, the installed version stays in place.
# Writes sites/lans-kitchen/audit/update/ : plugins-before.json, themes-before.json (first run only, kept),
# plugins-after.json, themes-after.json, results.tsv (one line per item: type, name, from, to, result).
# Usage (from the project root): bash sites/lans-kitchen/seed/update.sh
set -euo pipefail

SLUG="lans-kitchen"
SEED_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT="$(cd "$SEED_DIR/../../.." && pwd)"
OUT="$SEED_DIR/../audit/update"
OWN="lk-core lk-legacy lk-child sqlite-database-integration"

wp() { bash "$ROOT/scripts/wp.sh" "$SLUG" "$@"; }
is_own() { case " $OWN " in *" $1 "*) return 0 ;; *) return 1 ;; esac; }

mkdir -p "$OUT"
echo "== Lan's Kitchen: plugin and theme updates =="

# 1) Inventory with a live update check (GET to api.wordpress.org).
PLUGINS_NOW="$(wp plugin list --fields=name,status,version,update,update_version --format=json)"
THEMES_NOW="$(wp theme list --fields=name,status,version,update,update_version --format=json)"
[ -f "$OUT/plugins-before.json" ] || echo "$PLUGINS_NOW" > "$OUT/plugins-before.json"
[ -f "$OUT/themes-before.json" ] || echo "$THEMES_NOW" > "$OUT/themes-before.json"

list_updates() { # $1 = json → "name version update_version" per line, only items with an update
  node -e 'for (const r of JSON.parse(process.argv[1])) if (r.update === "available") console.log(r.name, r.version, r.update_version);' "$1"
}

TODAY="$(date +%Y-%m-%d)"
[ -f "$OUT/results.tsv" ] || printf 'date\ttype\tname\tfrom\tto\tresult\n' > "$OUT/results.tsv"
# Messages are kept short and never contain local absolute paths.
clean() { echo "$1" | tr '\n\t' '  ' | sed "s#$HOME#~#g" | cut -c1-200; }
record() { printf '%s\t%s\t%s\t%s\t%s\t%s\n' "$TODAY" "$@" >> "$OUT/results.tsv"; }

# 2) Plugins, one by one.
while read -r name from to; do
  [ -z "$name" ] && continue
  if is_own "$name"; then record plugin "$name" "$from" "$to" "skipped (own code)"; continue; fi
  echo "• plugin $name $from → $to"
  if msg="$(wp plugin update "$name" 2>&1)"; then
    now="$(wp plugin get "$name" --field=version 2>/dev/null | tail -1)"
    if [ "$now" = "$to" ]; then record plugin "$name" "$from" "$now" "updated"; else record plugin "$name" "$from" "$now" "not updated: $(clean "$msg")"; fi
  else
    record plugin "$name" "$from" "$from" "failed: $(clean "$msg")"
  fi
done < <(list_updates "$PLUGINS_NOW")

# 3) Parent theme (and any other wordpress.org theme with an update).
while read -r name from to; do
  [ -z "$name" ] && continue
  if is_own "$name"; then record theme "$name" "$from" "$to" "skipped (own code)"; continue; fi
  echo "• theme $name $from → $to"
  if msg="$(wp theme update "$name" 2>&1)"; then
    now="$(wp theme get "$name" --field=version 2>/dev/null | tail -1)"
    record theme "$name" "$from" "$now" "$([ "$now" = "$to" ] && echo updated || echo "not updated")"
  else
    record theme "$name" "$from" "$from" "failed: $(clean "$msg")"
  fi
done < <(list_updates "$THEMES_NOW")

# 4) Elementor: database upgrade routine (if any) and regenerate the CSS files of every Elementor page by
#    overwriting them (no cache flush, nothing deleted).
if wp plugin is-active elementor; then
  wp elementor update db 2>&1 | tail -1 || true
  ADMIN_USER="$(wp user list --role=administrator --field=user_login | head -1)"
  ( cd "$ROOT" && wp eval-file "sites/$SLUG/seed/lib/elementor-regenerate-css.php" --user="$ADMIN_USER" )
fi

# 5) After state (results.tsv is appended, earlier runs stay).
wp plugin list --fields=name,status,version,update,update_version --format=json > "$OUT/plugins-after.json"
wp theme list --fields=name,status,version,update,update_version --format=json > "$OUT/themes-after.json"
echo "✓ Updates done. Remaining updates: plugins $(wp plugin list --update=available --format=count), themes $(wp theme list --update=available --format=count)"
