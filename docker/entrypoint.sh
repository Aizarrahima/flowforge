#!/bin/sh
set -e

echo "Starting FlowForge..."

# Wait for database
echo "Waiting for database..."
until php artisan db:show > /dev/null 2>&1; do
    echo "Database not ready, retrying in 2s..."
    sleep 2
done
echo "Database ready!"

# Run migrations
php artisan migrate --force

# Clear & cache config
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Starting services..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
