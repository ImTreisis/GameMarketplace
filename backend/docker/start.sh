#!/bin/sh
set -eu

cd /var/www/html

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force --no-interaction
fi

if [ "${SEED_DEMO_DATA:-false}" = "true" ]; then
    php artisan db:seed --class=MarketplaceSeeder --force --no-interaction
fi

exec apache2-foreground
