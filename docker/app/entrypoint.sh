#!/usr/bin/env sh
set -eu

mkdir -p vendor var/cache var/log var/temp

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist --optimize-autoloader
fi

php bin/console app:db-wait --timeout=90
php bin/console app:migrate
php bin/console app:generate-data --mode=demo --customers="${DEMO_CUSTOMERS:-5000}" --activities-per-customer="${DEMO_ACTIVITIES_PER_CUSTOMER:-3}" --comments-per-activity="${DEMO_COMMENTS_PER_ACTIVITY:-1}" --batch="${DEMO_BATCH:-5000}" --skip-if-not-empty
chown -R www-data:www-data var

exec "$@"
