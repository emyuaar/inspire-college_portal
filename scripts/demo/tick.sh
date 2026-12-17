#!/bin/bash
# Demo partner portal (17 Dec 2026): every minute by cron. Approves payment proofs the partner uploaded more than a
# minute ago and answers their support tickets, in the live CRM folder with --env=demo (demo databases only).
set -uo pipefail

DEMO_DIR="${DEMO_DIR:-$HOME/demo-portal}"
CRM_DIR="${CRM_DIR:-$HOME/public_html/crm.inspirecollegeoflearning.com}"
PHP="${PHP:-php}"
export APP_CONFIG_CACHE="$DEMO_DIR/storage/framework/cache/demo-no-config-cache.php"

cd "$CRM_DIR" || exit 1
$PHP artisan demo:approve-proofs --env=demo
$PHP artisan demo:reply-tickets --env=demo
