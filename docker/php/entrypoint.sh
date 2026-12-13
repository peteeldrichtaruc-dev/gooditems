#!/bin/sh
set -e

# Only the web (php-fpm) container prepares the app; queue workers just start.
if [ "$1" = "php-fpm" ]; then
    if [ ! -f vendor/autoload.php ]; then
        composer install --no-interaction --prefer-dist
    fi

    php artisan migrate --force
    [ -L public/storage ] || php artisan storage:link || true
fi

exec "$@"
