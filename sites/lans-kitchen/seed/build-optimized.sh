#!/usr/bin/env bash
# Build the optimized WebP images (PLAN T15, spec step C4) with PHP GD from LocalWP (no extra tools):
# seed/images/<name>-1600.webp (≤ 150 KB) and <name>-800.webp (≤ 60 KB) for every row of seed/data/images-after.tsv.
# Sources (seed/originals/*.jpg, design/assets/*.jpg) are only read. Existing files are kept. Nothing is deleted.
# Usage (from the project root): bash sites/lans-kitchen/seed/build-optimized.sh
set -euo pipefail

SEED_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT="$(cd "$SEED_DIR/../../.." && pwd)"
# shellcheck source=/dev/null
source "$ROOT/scripts/env.sh"

echo "== Lan's Kitchen: WebP build (GD) =="
"$WPP_PHP" "$SEED_DIR/lib/build-webp.php" "$SEED_DIR" "$SEED_DIR/../design/assets"

OVER="$(find "$SEED_DIR/images" -name '*.webp' -size +150k | wc -l | tr -d ' ')"
TOTAL="$(find "$SEED_DIR/images" -name '*.webp' | wc -l | tr -d ' ')"
[ "$OVER" = "0" ] || { echo "✗ $OVER WebP files over 150 KB" >&2; exit 1; }
echo "✓ seed/images: $TOTAL WebP files, none over 150 KB"
