#!/usr/bin/env bash
# Security settings of the AFTER state of Lan's Kitchen (PLAN T22, spec phase C step 7). Called by seed-after.sh.
# - Two Factor + Limit Login Attempts Reloaded: folders installed by the owner; this script only ACTIVATES and
#   configures them (plan/cross-site-requirements.md section 7). Local mode, no cloud app, no account, no e-mail:
#   lockouts are written to the plugin log only, all digest e-mails off. Options are written BEFORE activation so the
#   activation hook does not switch the digest e-mails on.
#   Two Factor: nothing is configured; no user has a provider, so nobody is forced into 2FA (enabling TOTP for the
#   owner account = MANUAL, handoff/RELEASE.md).
# - lk_force_https = 0 on this local copy (lk-core/includes/hardening.php; switched on at the host, RELEASE.md).
# - DISALLOW_FILE_EDIT = true in wp-config.php (also set by setup.sh), no "admin" user (checked, never created).
# XML-RPC, REST users and the 301 redirects are code in lk-core (includes/hardening.php), active with the plugin.
# Idempotent: every step compares first and prints only what it changes. Nothing is deleted.
# Usage (from the project root): bash sites/lans-kitchen/seed/harden.sh
set -euo pipefail

SLUG="lans-kitchen"
SEED_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT="$(cd "$SEED_DIR/../../.." && pwd)"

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

echo "== Lan's Kitchen: hardening (T22) =="

# 1) Limit Login Attempts Reloaded: local app only, log lockouts, no e-mails (set before activation).
set_opt limit_login_active_app "local"
set_opt limit_login_lockout_notify "log"
set_opt limit_login_digest_daily "0"
set_opt limit_login_digest_weekly "0"
set_opt limit_login_digest_monthly "0"

# 2) Activate the two login plugins (never installed here; the owner installed the folders).
for p in limit-login-attempts-reloaded two-factor; do
  if ! wp plugin is-installed "$p"; then
    echo "✗ plugin $p is not installed (the owner installs it; see handoff/STATUS.md)" >&2
    exit 1
  fi
  if ! wp plugin is-active "$p"; then
    wp plugin activate "$p" --quiet
    echo "• plugin $p activated"
  fi
done
# The activation hook may write its own defaults: apply the local-only values again (no-op when unchanged).
set_opt limit_login_active_app "local"
set_opt limit_login_lockout_notify "log"
set_opt limit_login_digest_daily "0"
set_opt limit_login_digest_weekly "0"
set_opt limit_login_digest_monthly "0"

# 3) HTTPS redirect stays off on this local copy.
set_opt lk_force_https "0"

# 4) wp-config: no file editor in wp-admin.
if [ "$(wp config get DISALLOW_FILE_EDIT --type=constant 2>/dev/null || true)" != "1" ]; then
  wp config set DISALLOW_FILE_EDIT true --raw --type=constant --quiet
  echo "• wp-config DISALLOW_FILE_EDIT = true"
fi

# 5) No default "admin" account (check only).
if wp user get admin --field=ID >/dev/null 2>&1; then
  echo "✗ a user named 'admin' exists: rename it in wp-admin (owner, MANUAL)" >&2
  exit 1
fi

echo "✓ Hardening done: limit-login-attempts-reloaded + two-factor active, DISALLOW_FILE_EDIT = 1, no 'admin' user"
