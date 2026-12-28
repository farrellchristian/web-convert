#!/bin/sh
set -eu

PORT="${PORT:-10000}"

# Configure Apache dynamically for Render's assigned PORT (idempotent across restarts)
printf 'Listen %s\n' "$PORT" > /etc/apache2/ports.conf
sed "s/__PORT__/${PORT}/g" /etc/apache2/sites-available/000-default.conf.template > /etc/apache2/sites-available/000-default.conf

# Automatically use Render's HTTPS URL when APP_URL is not manually set
if [ -z "${APP_URL:-}" ] && [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="$RENDER_EXTERNAL_URL"
fi

# Fallback APP_KEY if user has not configured one yet (recommend setting APP_KEY in Render dashboard)
if [ -z "${APP_KEY:-}" ]; then
    echo "WARNING: APP_KEY is not set. Generating a temporary runtime key." >&2
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
fi

# Ensure runtime directories exist
mkdir -p /var/www/html/storage/framework/cache/data \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/logs \
         /var/www/html/bootstrap/cache

# Build Laravel production caches with runtime environment variables
php /var/www/html/artisan config:cache
php /var/www/html/artisan route:cache
php /var/www/html/artisan view:cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

exec "$@"
