#!/bin/sh
set -eu

: "${APP_KEY:?APP_KEY must be set in the Render environment variables}"

mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

php artisan config:cache

if [ "${1:-}" = "apache2-foreground" ]; then
    PORT="${PORT:-10000}"
    sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
    sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" \
        /etc/apache2/sites-available/000-default.conf
fi

exec "$@"