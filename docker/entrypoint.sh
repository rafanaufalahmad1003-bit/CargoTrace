#!/usr/bin/env bash
set -euo pipefail

: "${PORT:=8080}"
export PORT

if [ -z "${APP_URL:-}" ] && [ -n "${RENDER_EXTERNAL_HOSTNAME:-}" ]; then
    export APP_URL="https://${RENDER_EXTERNAL_HOSTNAME}"
fi

if [ -z "${APP_KEY:-}" ]; then
    export APP_KEY="base64:$(head -c 32 /dev/urandom | base64 | tr -d '\n')"
    echo "WARNING: APP_KEY was not set, generated an ephemeral key (sessions reset on restart)."
fi

mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

php artisan config:clear
php artisan migrate --force
php artisan cargotrace:seed-demo-if-empty

exec apache2-foreground
