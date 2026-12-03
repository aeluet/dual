# DUAL beta image: Nginx + PHP 8.5-FPM (web); the same image runs the queue worker and the
# scheduler (docker-compose.yml). Build context: the app/ folder.

# --- PHP dependencies (also needed by the assets: Livewire's ESM build) ------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress --ignore-platform-reqs

# --- Front-end assets -------------------------------------------------------------------
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund --loglevel=error
COPY . .
COPY --from=vendor /app/vendor/livewire vendor/livewire
RUN npm run build

# --- Application ------------------------------------------------------------------------
FROM php:8.5-fpm-trixie AS app

COPY --from=mlocati/php-extension-installer:latest /usr/bin/install-php-extensions /usr/local/bin/
RUN apt-get update \
    && apt-get install -y --no-install-recommends nginx supervisor curl unzip ca-certificates \
    && install-php-extensions pdo_mysql intl zip gd bcmath exif pcntl \
    && rm -rf /var/lib/apt/lists/* /etc/nginx/sites-enabled/default
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

COPY . .
COPY --from=vendor /app/vendor vendor
COPY --from=assets /app/public/build public/build
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && composer check-platform-reqs --no-dev \
    && php artisan package:discover --ansi \
    && rm -rf tests e2e node_modules docker/beta/certs \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/beta/nginx.conf /etc/nginx/conf.d/dual.conf
COPY docker/beta/php.ini /usr/local/etc/php/conf.d/99-dual.ini
COPY docker/beta/supervisord.conf /etc/supervisor/conf.d/dual.conf
COPY docker/beta/entrypoint.sh /usr/local/bin/dual-entrypoint
RUN chmod +x /usr/local/bin/dual-entrypoint

EXPOSE 80 443
ENTRYPOINT ["dual-entrypoint"]
CMD ["web"]
