#!/usr/bin/env sh
# E2E server for Playwright (ADR-0014): fresh SQLite database seeded with E2eSeeder
# (DatabaseSeeder + DevSeeder + sample data), then PHP's built-in server on 127.0.0.1:8123.
# Every setting comes from the environment (they win over .env), so the dev database is untouched.
set -e
cd "$(dirname "$0")/.."

PORT="${E2E_PORT:-8123}"
export APP_ENV=local
export APP_DEBUG=false
export APP_URL="http://127.0.0.1:${PORT}"
export APP_LOCALE=eu
export DB_CONNECTION=sqlite
export DB_DATABASE="$(pwd)/database/e2e.sqlite"
export DB_URL=
export SESSION_DRIVER=file
export SESSION_SECURE_COOKIE=false
export CACHE_STORE=file
export QUEUE_CONNECTION=sync
export MAIL_MAILER=array
export LOG_CHANNEL=single
export DUAL_ADMIN_2FA_REQUIRED=true
export DUAL_CSP_ENABLED=true
export DUAL_PASSWORD_UNCOMPROMISED=false

rm -f database/e2e.sqlite
touch database/e2e.sqlite
php artisan config:clear >/dev/null
php artisan cache:clear >/dev/null
php artisan migrate:fresh --seed --seeder='Database\Seeders\E2eSeeder' --force >/dev/null

export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"
cd public
exec php -S "127.0.0.1:${PORT}" -t . ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php 2>>../storage/logs/e2e-server.log
