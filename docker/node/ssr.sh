#!/bin/sh
set -e

# node_modules lives in a Docker volume (Linux binaries, separate from the
# Windows host copy). Reinstall only when package-lock.json changes.
LOCK_HASH="$(md5sum package-lock.json | cut -d' ' -f1)"
if [ "$(cat node_modules/.lock-hash 2>/dev/null)" != "$LOCK_HASH" ]; then
    npm install --no-audit --no-fund
    echo "$LOCK_HASH" > node_modules/.lock-hash
fi

# Build the client assets (public/build) and the SSR bundle (bootstrap/ssr).
npm run build

exec node bootstrap/ssr/ssr.js
