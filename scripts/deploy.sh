#!/usr/bin/env bash
# Deploy the latest code on the production server (docs/DEPLOYMENT-EC2.md).
# Run from the project folder:  ./scripts/deploy.sh
set -euo pipefail

cd "$(dirname "$0")/.."

COMPOSE=(docker compose -f compose.prod.yaml)
artisan() { "${COMPOSE[@]}" exec -T app php artisan "$@"; }

[ -f .env ] || { echo "No .env here. Copy .env.production.example to .env and fill it in first." >&2; exit 1; }
DOMAIN="$(grep -E '^APP_DOMAIN=' .env | cut -d= -f2- | tr -d '"')"

echo "==> Getting the latest code"
git pull --ff-only

echo "==> Building the images (a few minutes)"
"${COMPOSE[@]}" build

# Maintenance mode only if the app is already running (not on the first deploy).
WAS_RUNNING=false
if "${COMPOSE[@]}" ps --status running --services 2>/dev/null | grep -qx app; then
    WAS_RUNNING=true
    SECRET="$(openssl rand -hex 16)"
    echo "==> Maintenance mode on. To look around meanwhile: https://${DOMAIN}/${SECRET}"
    artisan down --retry=30 --secret="${SECRET}" || true
    trap 'echo; echo "Deploy failed. The site may still be in maintenance mode." >&2; echo "Bring it back with: docker compose -f compose.prod.yaml exec app php artisan up" >&2' ERR
fi

# The PHP containers are recreated, not just restarted: .env is mounted as a
# single file, and an editor that saves a new copy of it leaves a running
# container reading the old one. A fresh container reads the current .env.
# The database and the app first: the workers need the migrated tables to start.
echo "==> Starting the database, and the app with the current .env"
"${COMPOSE[@]}" up -d --wait mysql
"${COMPOSE[@]}" up -d --wait --force-recreate app

echo "==> Database migrations"
artisan migrate --force

echo "==> Recreating the queue worker and scheduler with the current .env"
"${COMPOSE[@]}" up -d --wait --force-recreate queue scheduler

echo "==> Caching config, routes, views and events"
# --except=cache: the application cache holds maintenance mode, rate limits
# and the sitemap, so it is left alone. Each PHP container also caches on
# start (docker/prod/php-entrypoint.sh); this rebuilds the app's from scratch.
artisan optimize:clear --except=cache
artisan optimize
artisan storage:link --force > /dev/null 2>&1 || true

echo "==> Starting everything else"
"${COMPOSE[@]}" up -d --wait --remove-orphans

echo "==> Restarting the queue worker"
artisan queue:restart

artisan up || true
trap - ERR

docker image prune -f > /dev/null 2>&1 || true

echo
echo "Deployed: https://${DOMAIN}"
