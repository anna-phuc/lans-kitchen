#!/usr/bin/env bash
# Import the WebP images of seed/images/ into the Media Library (PLAN T15), idempotent (lk_seed_key), English alt.
# The heavy BEFORE originals are not touched (they stay in seed/originals/ and in the Media Library).
# Needs lk-legacy OFF (it disables sub-sizes); seed/seed-after.sh switches it off first.
# Usage (from the project root): bash sites/lans-kitchen/seed/import-optimized.sh
set -euo pipefail

SLUG="lans-kitchen"
SEED_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT="$(cd "$SEED_DIR/../../.." && pwd)"
REL_SEED="${SEED_DIR#"$ROOT"/}"

cd "$ROOT"
bash "$ROOT/scripts/wp.sh" "$SLUG" eval-file "$REL_SEED/lib/import-webp.php"
