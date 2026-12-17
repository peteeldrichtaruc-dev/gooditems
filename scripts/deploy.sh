#!/usr/bin/env bash
# Deploy on the production server (docs/DEPLOYMENT-EC2.md, docs/CI-CD.md).
#
#   bash scripts/deploy.sh            the latest commit on main
#   bash scripts/deploy.sh <commit>   a commit already on main (to roll back)
#
# GitHub Actions runs it over SSH with a key that can run nothing else; the
# commit then arrives in SSH_ORIGINAL_COMMAND. Never asks anything.
#
# Exit codes: 0 deployed · 2 not set up (no .env) · 3 another deploy is
# running · 4 unknown commit, or not on main · anything else: the failing step.
#
# It resets the server's copy of the code to the commit: edits made on the
# server (other than .env, which git ignores) are thrown away.
set -euo pipefail

BRANCH=main
COMPOSE=(docker compose -f compose.prod.yaml)
artisan() { "${COMPOSE[@]}" exec -T app php artisan "$@"; }

# Everything runs from main(), which bash reads in full before starting: the
# reset below rewrites this file, and bash would otherwise read the new copy
# halfway through.
main() {
    cd "$(dirname "$0")/.."

    [ -f .env ] || { echo "No .env here. Copy .env.production.example to .env and fill it in first." >&2; exit 2; }
    DOMAIN="$(grep -E '^APP_DOMAIN=' .env | cut -d= -f2- | tr -d '"')"

    if [ "${1:-}" = "--code-ready" ]; then
        # Second half, started below; the lock is still held (fd 9 inherited).
        TARGET="$2"
    else
        # One deploy at a time (a manual one and one from GitHub Actions).
        exec 9> /tmp/gooditems-deploy.lock
        flock -n 9 || { echo "Another deploy is running. Try again when it has finished." >&2; exit 3; }

        update_code "${1:-${SSH_ORIGINAL_COMMAND:-}}"
        # Run the steps as they are in the commit being deployed (the lock stays
        # held). An older commit's script (a rollback) may not know --code-ready;
        # then these steps carry on from memory.
        if grep -q -- '--code-ready' scripts/deploy.sh; then
            exec bash scripts/deploy.sh --code-ready "$TARGET"
        fi
    fi

    deploy
}

update_code() {
    local ref="$1"
    if [ -n "$ref" ] && ! [[ "$ref" =~ ^[0-9a-f]{7,40}$ ]]; then
        echo "\"$ref\" isn't a commit. Give a commit hash (7 to 40 characters), or nothing for the latest $BRANCH." >&2
        exit 4
    fi

    echo "==> Getting the code"
    git fetch --quiet origin "$BRANCH"

    if [ -z "$ref" ]; then
        TARGET="$(git rev-parse "origin/$BRANCH")"
    else
        TARGET="$(git rev-parse --verify --quiet "$ref^{commit}")" \
            || { echo "Commit $ref isn't known here (fetched $BRANCH)." >&2; exit 4; }
        git merge-base --is-ancestor "$TARGET" "origin/$BRANCH" \
            || { echo "Commit $ref isn't on $BRANCH. Only commits on $BRANCH are deployed." >&2; exit 4; }
    fi

    if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
        echo "Warning: these edits on the server are being discarded:" >&2
        git status --short --untracked-files=no >&2
    fi
    git checkout --quiet --force -B "$BRANCH" "$TARGET"
    echo "    $(git log -1 --format='%h %s')"
}

deploy() {
    echo "==> Building the images (a few minutes)"
    "${COMPOSE[@]}" build

    # Maintenance mode only if the app is already running (not on the first deploy).
    if "${COMPOSE[@]}" ps --status running --services 2>/dev/null | grep -qx app; then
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
    # GitHub Actions reads this line for the job summary.
    echo "Deployed commit $TARGET"
    echo "Deployed: https://${DOMAIN}"
}

main "$@"
exit
