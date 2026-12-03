#!/usr/bin/env bash
# DUAL beta — server side of deploy.sh (runs on the server as root, from the copied code):
#   sudo HOST_IP=<server ip> bash /var/www/dual/deploy/beta/server-deploy.sh
# From a git clone (no deploy.sh): add BUILD_ASSETS=1 after each `git pull` to rebuild the assets.
set -euo pipefail
APP_DIR=/var/www/dual
cd "${APP_DIR}"

if [[ ! -f .env ]]; then
    echo "--> First deploy: writing .env"
    DB_PASS="$(cat /root/.dual-db-password)"
    cat > .env <<ENV
APP_NAME="DUAL Miguel Altuna (beta)"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://${HOST_IP}
APP_LOCALE=eu
APP_FALLBACK_LOCALE=es
APP_FAKER_LOCALE=es_ES
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

DNI_HASH_KEY=$(openssl rand -base64 32)
TRUSTED_PROXIES=

DUAL_PASSWORD_UNCOMPROMISED=true
DUAL_ADMIN_2FA_REQUIRED=true
DUAL_FEATURE_REFLECTIONS=true
DUAL_FEATURE_PLANNING=true
DUAL_FEATURE_EVALUATION=true
DUAL_FEATURE_PURGE=false
DUAL_BACKUP_RETENTION_DAYS=35
DUAL_BACKUP_ENCRYPTED=false
DUAL_BACKUP_LAST_RESTORE_TEST=
DUAL_DIGEST_DAY=1
DUAL_DIGEST_TIMEZONE=Europe/Madrid
DUAL_FEATURE_SSO=false

LOG_CHANNEL=daily
LOG_LEVEL=info

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dual
DB_USERNAME=dual
DB_PASSWORD=${DB_PASS}

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
CACHE_STORE=database

# Mail: "log" until the Google app password is set (see docs/deploy-beta.md).
MAIL_MAILER=log
MAIL_SCHEME=null
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME="\${APP_NAME}"
ENV
    chown root:www-data .env
    chmod 640 .env
    FIRST_DEPLOY=1
fi

mkdir -p storage/framework/{cache/data,sessions,views} storage/logs storage/app/private bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

export COMPOSER_ALLOW_SUPERUSER=1
composer install --no-dev --optimize-autoloader --no-interaction --no-progress --quiet

# Assets: deploy.sh copies public/build from the dev machine; a git clone has none, so build here.
if [[ "${BUILD_ASSETS:-auto}" == "1" || ( "${BUILD_ASSETS:-auto}" == "auto" && ! -f public/build/manifest.json ) ]]; then
    echo "--> Building assets"
    npm ci --no-audit --no-fund --loglevel=error
    npm run build
    rm -rf node_modules
fi

run() { sudo -u www-data php artisan "$@"; }

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

run down --retry=15 || true
run migrate --force
run db:seed --force
run optimize:clear >/dev/null
run config:cache
run route:cache
run view:cache
run event:cache
run queue:restart
run up

supervisorctl reread >/dev/null
supervisorctl update >/dev/null
supervisorctl restart dual-worker >/dev/null || supervisorctl start dual-worker
systemctl reload php8.4-fpm

echo "--> Deployed. $(run about --only=environment 2>/dev/null | grep -E 'Laravel Version|Environment' | tr -s ' ')"
[[ "${FIRST_DEPLOY:-0}" == "1" ]] && echo "--> First deploy: now create the admin (docs/deploy-beta.md, step 3)."
true
