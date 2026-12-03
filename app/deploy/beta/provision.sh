#!/usr/bin/env bash
# DUAL beta — one-off server provisioning (Ubuntu 22.04 / 24.04). Run as root:
#   sudo bash provision.sh
# Idempotent: safe to run again. Installs PHP 8.4, MySQL, Nginx, Supervisor, Composer, Node 22,
# a self-signed TLS certificate for the server IP, the DB, the Nginx site, the queue worker
# and the scheduler cron. The code itself is copied by deploy.sh (run from the dev machine).
set -euo pipefail

APP_DIR=/var/www/dual
REPO_DIR=/srv/dual
REPO_URL="${REPO_URL:-https://github.com/aeluet/dual.git}"
APP_USER=www-data
DB_NAME=dual
DB_USER=dual
SERVER_IP="${SERVER_IP:-$(hostname -I | awk '{print $1}')}"
DEPLOY_USER="${SUDO_USER:-isard}"

export DEBIAN_FRONTEND=noninteractive

echo "==> Packages"
apt-get update -q
apt-get install -y -q software-properties-common ca-certificates curl unzip git rsync openssl
# composer.lock needs PHP >= 8.4 (Symfony 8); Ubuntu LTS ships older, so use the ondrej PPA.
if ! apt-cache policy php8.4-fpm 2>/dev/null | grep -q 'Candidate: [0-9]'; then
    add-apt-repository -y ppa:ondrej/php
    apt-get update -q
fi
apt-get install -y -q nginx mysql-server supervisor \
    php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip \
    php8.4-gd php8.4-intl php8.4-bcmath php8.4-sqlite3 php8.4-readline

# Node 22 (Vite 7 needs >= 20.19) to build the front-end assets on the server.
if ! command -v node >/dev/null || [[ "$(node -v | cut -d. -f1 | tr -d v)" -lt 22 ]]; then
    echo "==> Node 22"
    curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
    apt-get install -y -q nodejs
fi

if ! command -v composer >/dev/null; then
    echo "==> Composer"
    curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
    php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer --quiet
    rm /tmp/composer-setup.php
fi

echo "==> PHP limits (documents, imports)"
cat > /etc/php/8.4/fpm/conf.d/99-dual.ini <<'INI'
upload_max_filesize = 20M
post_max_size = 25M
memory_limit = 256M
expose_php = Off
INI

echo "==> Database"
if [[ ! -f /root/.dual-db-password ]]; then
    openssl rand -base64 24 | tr -d '/+=' > /root/.dual-db-password
    chmod 600 /root/.dual-db-password
fi
DB_PASS="$(cat /root/.dual-db-password)"
mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL

echo "==> Code (git clone of ${REPO_URL} into ${REPO_DIR}, ${APP_DIR} -> ${REPO_DIR}/app)"
if [[ ! -d "${REPO_DIR}/.git" ]]; then
    git clone "${REPO_URL}" "${REPO_DIR}"
fi
chown -R "${DEPLOY_USER}:${APP_USER}" "${REPO_DIR}"
if [[ ! -L "${APP_DIR}" ]]; then
    rmdir "${APP_DIR}" 2>/dev/null || true
    ln -s "${REPO_DIR}/app" "${APP_DIR}"
fi
# The deploy user copies files; www-data must write storage/ and bootstrap/cache/.
usermod -aG "${APP_USER}" "${DEPLOY_USER}"

echo "==> TLS certificate (self-signed, IP ${SERVER_IP})"
if [[ ! -f /etc/ssl/dual/dual.crt ]]; then
    mkdir -p /etc/ssl/dual
    openssl req -x509 -nodes -newkey rsa:2048 -days 825 \
        -keyout /etc/ssl/dual/dual.key -out /etc/ssl/dual/dual.crt \
        -subj "/CN=${SERVER_IP}/O=Miguel Altuna LHII - DUAL beta" \
        -addext "subjectAltName=IP:${SERVER_IP}"
    chmod 600 /etc/ssl/dual/dual.key
fi

echo "==> Nginx"
cat > /etc/nginx/sites-available/dual <<NGINX
server {
    listen 80 default_server;
    listen [::]:80 default_server;
    return 301 https://\$host\$request_uri;
}

server {
    listen 443 ssl default_server;
    listen [::]:443 ssl default_server;
    server_name _;

    ssl_certificate     /etc/ssl/dual/dual.crt;
    ssl_certificate_key /etc/ssl/dual/dual.key;
    ssl_protocols TLSv1.2 TLSv1.3;

    root ${APP_DIR}/public;
    index index.php;
    charset utf-8;
    client_max_body_size 25M;
    server_tokens off;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        try_files \$uri =404;
    }

    location ~ ^/index\.php(/|\$) {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        fastcgi_read_timeout 120;
    }

    location ~ /\.(?!well-known).* { deny all; }
    location ~ \.php\$ { return 404; }
}
NGINX
ln -sf /etc/nginx/sites-available/dual /etc/nginx/sites-enabled/dual
rm -f /etc/nginx/sites-enabled/default
nginx -t

echo "==> Queue worker (Supervisor, ADR-0011)"
cat > /etc/supervisor/conf.d/dual-worker.conf <<SUP
[program:dual-worker]
command=php ${APP_DIR}/artisan queue:work --tries=3 --max-time=3600 --sleep=3
directory=${APP_DIR}
user=${APP_USER}
numprocs=1
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
stopwaitsecs=3600
redirect_stderr=true
stdout_logfile=/var/log/dual-worker.log
SUP

echo "==> Scheduler cron"
cat > /etc/cron.d/dual <<CRON
* * * * * ${APP_USER} cd ${APP_DIR} && php artisan schedule:run >> /dev/null 2>&1
CRON
chmod 644 /etc/cron.d/dual

echo "==> Firewall"
if command -v ufw >/dev/null; then
    ufw allow OpenSSH >/dev/null
    ufw allow 'Nginx Full' >/dev/null
    ufw --force enable >/dev/null
fi

systemctl enable --now php8.4-fpm nginx mysql supervisor >/dev/null
systemctl reload php8.4-fpm nginx

echo
echo "Provisioning done. Server IP: ${SERVER_IP}"
echo "DB password stored in /root/.dual-db-password (deploy.sh writes it into .env)."
