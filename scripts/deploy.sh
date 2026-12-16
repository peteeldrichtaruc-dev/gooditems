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

# The database and the app first: the workers need the migrated tables to start.
echo "==> Starting the database and the app"
"${COMPOSE[@]}" up -d --wait mysql app

echo "==> Database migrations"
artisan migrate --force

echo "==> Caching config, routes, views and events"
# Each PHP container also does this when it starts (docker/prod/php-entrypoint.sh).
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
