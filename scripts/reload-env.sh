#!/usr/bin/env bash
# Apply a .env change on the production server without pulling code or
# building images (docs/DEPLOYMENT-EC2.md, "After changing .env").
# Run from the project folder:  bash scripts/reload-env.sh
#
# Not enough for VITE_* keys (baked into the front-end build) or APP_DOMAIN
# (read by Caddy): run scripts/deploy.sh for those.
set -euo pipefail

cd "$(dirname "$0")/.."

COMPOSE=(docker compose -f compose.prod.yaml)
artisan() { "${COMPOSE[@]}" exec -T app php artisan "$@"; }

[ -f .env ] || { echo "No .env here." >&2; exit 1; }
DOMAIN="$(grep -E '^APP_DOMAIN=' .env | cut -d= -f2- | tr -d '"')"

"${COMPOSE[@]}" ps --status running --services 2>/dev/null | grep -qx app \
    || { echo "The app isn't running. Use scripts/deploy.sh for a first deploy." >&2; exit 1; }

# A short maintenance page instead of errors while PHP restarts. It lives in
# the database cache, so it survives the containers being replaced.
echo "==> Maintenance mode on"
artisan down --retry=15 || true
trap 'echo; echo "Reload failed: check .env (logs: docker compose -f compose.prod.yaml logs app)." >&2; echo "The site may still be in maintenance mode. Bring it back with: docker compose -f compose.prod.yaml exec app php artisan up" >&2' ERR

# Recreated, not restarted: .env is mounted as a single file, and an editor
# that saves a new copy of it leaves a running container reading the old one.
echo "==> Recreating app, queue and scheduler with the current .env"
"${COMPOSE[@]}" up -d --wait --force-recreate app queue scheduler

echo "==> Caching config, routes, views and events"
# --except=cache keeps maintenance mode, rate limits and the sitemap cache.
artisan optimize:clear --except=cache
artisan optimize

echo "==> Restarting the queue worker"
artisan queue:restart

artisan up
trap - ERR

echo
echo "Reloaded .env: https://${DOMAIN}"
