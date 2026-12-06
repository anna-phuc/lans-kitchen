#!/usr/bin/env bash
# Heavy original photos (3–4 MiB JPEG each) for the BEFORE state of Lan's Kitchen (PLAN T02).
# List: seed/data/originals.tsv. For every row:
#   1) file already in seed/originals/ with a size in range  -> kept, nothing downloaded again;
#   2) download_url set (GET only, images.unsplash.com or images.pexels.com) -> downloaded, then rebuilt if the
#      size is outside the range;
#   3) otherwise the credited Unsplash photo in design/assets/ is upscaled to a 5000 px "camera original" with a
#      fine grain layer (seed/lib/gen-heavy-image.php, GD); with no source at all a gradient is generated.
# Output folder seed/originals/ is git-ignored. Nothing is deleted.
# Usage (from the project root): bash sites/lans-kitchen/seed/fetch-originals.sh
set -euo pipefail

SEED_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SITE_DIR="$(cd "$SEED_DIR/.." && pwd)"
ROOT="$(cd "$SITE_DIR/../.." && pwd)"
source "$ROOT/scripts/env.sh"

OUT="$SEED_DIR/originals"
LIST="$SEED_DIR/data/originals.tsv"
GEN="$SEED_DIR/lib/gen-heavy-image.php"
MIN=3300000   # > 3 MiB
MAX=4150000   # <= 4 MiB, so `find -size +3M -size -5M` (whole-MiB rounding) matches
mkdir -p "$OUT"

in_range() { local s; s=$(wc -c < "$1" | tr -d ' '); [ "$s" -ge "$MIN" ] && [ "$s" -le "$MAX" ]; }

N=0
SEEDN=0
while IFS=$'\t' read -r file asset url _alt _credit; do
  case "$file" in ''|'#'*) continue ;; esac
  SEEDN=$((SEEDN + 1))
  dest="$OUT/$file"
  if [ -f "$dest" ] && in_range "$dest"; then
    echo "• $file: already present ($(wc -c < "$dest" | tr -d ' ') bytes), skipped"
    N=$((N + 1)); continue
  fi
  src=""
  [ "$url" = "-" ] && url=""
  if [ -n "$url" ]; then
    case "$url" in
      https://images.unsplash.com/*|https://images.pexels.com/*)
        tmp="$OUT/.download-$file.part"
        if curl -sfL --max-time 120 -o "$tmp" "$url"; then
          if in_range "$tmp"; then mv "$tmp" "$dest"; echo "• $file: downloaded"; N=$((N + 1)); continue; fi
          src="$tmp"
        else
          echo "  $file: download failed, building from the design asset instead"
        fi ;;
      *) echo "  $file: URL host not allowed (only images.unsplash.com / images.pexels.com), ignored" ;;
    esac
  fi
  if [ -z "$src" ] && [ -n "$asset" ] && [ -f "$SITE_DIR/design/assets/$asset" ]; then
    src="$SITE_DIR/design/assets/$asset"
  fi
  if [ -n "$src" ]; then
    "$WPP_PHP" -d memory_limit=1024M "$GEN" "$dest" --from="$src" --min=$MIN --max=$MAX --seed=$SEEDN
  else
    "$WPP_PHP" -d memory_limit=1024M "$GEN" "$dest" --min=$MIN --max=$MAX --seed=$SEEDN
  fi
  N=$((N + 1))
done < "$LIST"

echo "✓ $N originals in seed/originals/"
find "$OUT" -name '*.jpg' -size +3M -size -5M | wc -l | xargs echo "  files between 3 and 5 MB (find -size +3M -size -5M):"
