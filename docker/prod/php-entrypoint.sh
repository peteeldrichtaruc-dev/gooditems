#!/bin/sh
set -e

# Production start-up. Nothing is installed or migrated here (scripts/deploy.sh
# runs the migrations once per deploy).

# Folders Laravel writes to, inside the volumes.
mkdir -p storage/app/public storage/logs storage/framework/cache/data \
    storage/framework/sessions storage/framework/views 2>/dev/null || true

# Every PHP container (app, queue, scheduler) keeps its own copy of the caches,
# so each builds them from the mounted .env when it starts.
php artisan optimize --quiet

exec "$@"
