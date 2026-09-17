#!/bin/sh
set -e

echo "==> Starting ICAMS Backend Container..."

# Ensure writable storage and cache paths
mkdir -p /var/www/html/storage/framework/cache/data \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/logs \
         /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Wait for MySQL if DB_HOST is configured
if [ -n "$DB_HOST" ]; then
    echo "==> Waiting for database at $DB_HOST:${DB_PORT:-3306}..."
    until nc -z -v -w30 "$DB_HOST" "${DB_PORT:-3306}"; do
        echo "Database is unavailable - sleeping 2s..."
        sleep 2
    done
    echo "==> Database connection established."
fi

# Run migrations if explicitly requested
if [ "$RUN_MIGRATIONS" = "true" ]; then
    echo "==> Running database migrations..."
    php /var/www/html/artisan migrate --force
fi

# In production, optimize caches
if [ "$APP_ENV" = "production" ]; then
    echo "==> Caching configuration, routes, and views..."
    php /var/www/html/artisan config:cache || true
    php /var/www/html/artisan route:cache || true
    php /var/www/html/artisan view:cache || true
    php /var/www/html/artisan icons:cache || true
fi

echo "==> Launching supervisord..."
exec "$@"
