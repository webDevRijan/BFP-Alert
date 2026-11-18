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
    # Render Free has no pre-deploy command. Use the production DB connection
    # (TiDB) and apply only pending migrations before the web server starts.
    # set -e stops deployment if a schema change fails.
    php artisan migrate --force

    PORT="${PORT:-10000}"
    sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
    sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" \
        /etc/apache2/sites-available/000-default.conf
fi

exec "$@"