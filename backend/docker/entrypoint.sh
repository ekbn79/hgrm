#!/bin/sh
set -e
# Only the main "app" container runs migrations; queue and scheduler containers set HGRM_ROLE.
if [ "${HGRM_ROLE:-app}" = "app" ]; then
  php artisan migrate --force
  php artisan db:seed --force --class=Database\\Seeders\\DatabaseSeeder
  php artisan storage:link 2>/dev/null || true
fi
php artisan config:cache
php artisan route:cache
php artisan view:cache
exec "$@"
