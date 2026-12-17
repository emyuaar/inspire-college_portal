#!/bin/bash
# Demo partner portal (17 Dec 2026): rebuild the whole demo. Run once at setup and every night by cron.
#   1. portal demo:build          empty the demo databases, copy structure + courses/prices from live, demo partner login
#   2. CRM demo:assign-courses     the CRM's own "Assign courses" at the standard partner prices (+ demo group prices)
#   3. portal demo:seed            sample learners, enrolments, payment proofs and a ticket, through the portal's own actions
#   4. CRM demo:approve-proofs     approve the sample proofs (one stays waiting on purpose)
#   5. portal demo:seed --stage=2  a monthly payment for the instalment learner, then approve it, then answer the ticket
# The CRM steps run in the live CRM folder with --env=demo, which reads .env.demo there (demo databases only).
# Every demo:* command refuses to run unless DEMO_MODE=true and all its databases have "demo" in their names.
set -euo pipefail

DEMO_DIR="${DEMO_DIR:-$HOME/demo-portal}"
CRM_DIR="${CRM_DIR:-$HOME/public_html/crm.inspirecollegeoflearning.com}"
PHP="${PHP:-php}"
# Never let the CRM use its cached live config for the demo commands (a cached config would ignore .env.demo).
export APP_CONFIG_CACHE="$DEMO_DIR/storage/framework/cache/demo-no-config-cache.php"

cd "$DEMO_DIR" && $PHP artisan demo:build --force
cd "$CRM_DIR"  && $PHP artisan demo:assign-courses --env=demo
cd "$DEMO_DIR" && $PHP artisan demo:seed
cd "$CRM_DIR"  && $PHP artisan demo:approve-proofs --seed --env=demo
cd "$DEMO_DIR" && $PHP artisan demo:seed --stage=2
cd "$CRM_DIR"  && $PHP artisan demo:approve-proofs --seed --env=demo && $PHP artisan demo:reply-tickets --older=0 --env=demo
cd "$DEMO_DIR" && $PHP artisan optimize:clear >/dev/null
echo "Demo reset finished: $(date)"
