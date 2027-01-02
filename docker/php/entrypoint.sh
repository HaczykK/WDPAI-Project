#!/bin/sh
set -e

mkdir -p /app/public/uploads/avatars /app/storage/logs
chmod -R 0775 /app/public/uploads /app/storage 2>/dev/null || true

if [ ! -f /app/vendor/autoload.php ] && [ -f /app/composer.json ]; then
    composer install --no-interaction --prefer-dist --working-dir=/app
fi

exec "$@"
