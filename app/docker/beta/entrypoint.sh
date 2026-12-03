#!/usr/bin/env bash
# DUAL beta container entrypoint. Roles: web (default), worker, scheduler.
set -euo pipefail
cd /var/www/html

role="${1:-web}"

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
         storage/logs storage/app/private bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

wait_for_db() {
    for _ in $(seq 1 60); do
        if php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); exit(0);} catch (Throwable $e) { exit(1);} '; then
            return 0
        fi
        sleep 2
    done
    echo "[dual] database not reachable" >&2
    exit 1
}

artisan() { su -s /bin/sh www-data -c "php artisan $*"; }

wait_for_db
artisan config:cache >/dev/null
artisan route:cache >/dev/null
artisan view:cache >/dev/null
artisan event:cache >/dev/null

case "${role}" in
    web)
        artisan migrate --force
        artisan db:seed --force
        su -s /bin/sh www-data -c "php docker/beta/bootstrap-admin.php"
        touch /tmp/dual-ready
        exec supervisord -n -c /etc/supervisor/conf.d/dual.conf
        ;;
    worker)
        exec su -s /bin/sh www-data -c "php artisan queue:work --tries=3 --max-time=3600 --sleep=3"
        ;;
    scheduler)
        exec su -s /bin/sh www-data -c "php artisan schedule:work"
        ;;
    *)
        exec "$@"
        ;;
esac
