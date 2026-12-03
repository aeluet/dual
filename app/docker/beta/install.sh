#!/usr/bin/env bash
# DUAL beta (Docker) — install on the Ubuntu template machine. Run once, as root, from a clone:
#   sudo bash app/docker/beta/install.sh
# Installs Docker, creates the secrets (.env.beta) and a certificate for https://localhost that
# the machine's browsers trust, builds the image, adds a "DUAL" desktop icon and a service
# that starts everything at boot, checks that it works and then EMPTIES the data, so every
# copy made from the template starts with a fresh DUAL (its admin invitation in Mailpit).
# KEEP_DATA=1 skips that last step (single machine, not a template).
set -euo pipefail

HERE="$(cd "$(dirname "$0")" && pwd)"
DESKTOP_USER="${DESKTOP_USER:-${SUDO_USER:-isard}}"
DESKTOP_HOME="$(getent passwd "${DESKTOP_USER}" | cut -d: -f6)"
compose() { docker compose -f "${HERE}/docker-compose.yml" "$@"; }

[[ $EUID -eq 0 ]] || { echo "Run with sudo." >&2; exit 1; }

echo "==> Docker"
if ! docker compose version >/dev/null 2>&1; then
    apt-get update -q
    apt-get install -y -q docker.io docker-compose-v2 || {
        curl -fsSL https://get.docker.com | sh
    }
fi
systemctl enable --now docker >/dev/null
usermod -aG docker "${DESKTOP_USER}" || true
apt-get install -y -q openssl libnss3-tools curl >/dev/null

echo "==> Secrets (.env.beta)"
if [[ ! -f "${HERE}/.env.beta" ]]; then
    db_pass="$(openssl rand -hex 20)"
    cat > "${HERE}/.env.beta" <<ENV
APP_KEY=base64:$(openssl rand -base64 32)
DNI_HASH_KEY=$(openssl rand -base64 32)
DB_PASSWORD=${db_pass}
MYSQL_PASSWORD=${db_pass}
MYSQL_ROOT_PASSWORD=$(openssl rand -hex 20)
ENV
    chmod 600 "${HERE}/.env.beta"
fi

echo "==> Certificate for https://localhost"
CERTS="${HERE}/certs"
if [[ ! -f "${CERTS}/localhost.crt" ]]; then
    mkdir -p "${CERTS}"
    openssl req -x509 -nodes -newkey rsa:2048 -days 3650 -subj "/CN=DUAL beta local CA" \
        -keyout "${CERTS}/ca.key" -out "${CERTS}/ca.crt" \
        -addext "basicConstraints=critical,CA:TRUE" -addext "keyUsage=critical,keyCertSign,cRLSign"
    openssl req -nodes -newkey rsa:2048 -subj "/CN=localhost" \
        -keyout "${CERTS}/localhost.key" -out "${CERTS}/localhost.csr"
    openssl x509 -req -in "${CERTS}/localhost.csr" -CA "${CERTS}/ca.crt" -CAkey "${CERTS}/ca.key" \
        -CAcreateserial -days 825 -out "${CERTS}/localhost.crt" \
        -extfile <(printf "subjectAltName=DNS:localhost,IP:127.0.0.1\nextendedKeyUsage=serverAuth\nbasicConstraints=CA:FALSE")
    rm -f "${CERTS}/localhost.csr" "${CERTS}/ca.srl"
    chmod 600 "${CERTS}/ca.key"
    chmod 644 "${CERTS}/localhost.key"   # read by nginx in the container (root), local-only cert
fi
# System store (curl, Chromium via NSS below), Firefox (policy), and the user's NSS db.
cp "${CERTS}/ca.crt" /usr/local/share/ca-certificates/dual-beta-ca.crt
update-ca-certificates >/dev/null
mkdir -p /etc/firefox/policies
cp "${CERTS}/ca.crt" /etc/firefox/policies/dual-beta-ca.crt
cat > /etc/firefox/policies/policies.json <<JSON
{
  "policies": {
    "Certificates": { "Install": ["/etc/firefox/policies/dual-beta-ca.crt"] },
    "Homepage": { "URL": "https://localhost", "StartPage": "homepage" },
    "DisplayBookmarksToolbar": "always",
    "Bookmarks": [
      { "Title": "DUAL", "URL": "https://localhost", "Placement": "toolbar" },
      { "Title": "Posta (Mailpit)", "URL": "http://localhost:8025", "Placement": "toolbar" }
    ]
  }
}
JSON
if [[ -n "${DESKTOP_HOME}" ]]; then
    sudo -u "${DESKTOP_USER}" mkdir -p "${DESKTOP_HOME}/.pki/nssdb"
    sudo -u "${DESKTOP_USER}" certutil -d "sql:${DESKTOP_HOME}/.pki/nssdb" -N --empty-password 2>/dev/null || true
    sudo -u "${DESKTOP_USER}" certutil -d "sql:${DESKTOP_HOME}/.pki/nssdb" -A -t "C,," -n "DUAL beta local CA" -i "${CERTS}/ca.crt"
fi

echo "==> Building the image (a few minutes the first time)"
compose build
compose pull mysql mailpit

echo "==> Service: start DUAL at boot"
cat > /etc/systemd/system/dual.service <<UNIT
[Unit]
Description=DUAL beta (Docker Compose)
Requires=docker.service
After=docker.service network-online.target

[Service]
Type=oneshot
RemainAfterExit=yes
WorkingDirectory=${HERE}
ExecStart=/usr/bin/docker compose -f ${HERE}/docker-compose.yml up -d --wait
ExecStop=/usr/bin/docker compose -f ${HERE}/docker-compose.yml stop
TimeoutStartSec=600

[Install]
WantedBy=multi-user.target
UNIT
systemctl daemon-reload
systemctl enable dual.service >/dev/null

echo "==> Desktop icon"
cat > /usr/share/applications/dual-beta.desktop <<DESK
[Desktop Entry]
Type=Application
Name=DUAL
Comment=DUAL beta (posta: Mailpit)
Exec=sh -c "xdg-open https://localhost; sleep 1; xdg-open http://localhost:8025"
Icon=applications-office
Terminal=false
Categories=Office;Education;
DESK
if [[ -d "${DESKTOP_HOME}/Desktop" || -d "${DESKTOP_HOME}/Mahaigaina" || -d "${DESKTOP_HOME}/Escritorio" ]]; then
    for d in Desktop Mahaigaina Escritorio; do
        if [[ -d "${DESKTOP_HOME}/${d}" ]]; then
            install -o "${DESKTOP_USER}" -m 755 /usr/share/applications/dual-beta.desktop "${DESKTOP_HOME}/${d}/DUAL.desktop"
            sudo -u "${DESKTOP_USER}" dbus-launch gio set "${DESKTOP_HOME}/${d}/DUAL.desktop" metadata::trusted true 2>/dev/null || true
        fi
    done
fi

echo "==> Checking that it works"
systemctl start dual.service
curl -fsS https://localhost/up >/dev/null && echo "    https://localhost OK"
curl -fsS http://localhost:8025/ >/dev/null && echo "    Mailpit OK"

if [[ "${KEEP_DATA:-0}" != "1" ]]; then
    echo "==> Emptying the data for the template (each copy starts fresh)"
    systemctl stop dual.service
    compose down -v
fi

echo
echo "Done. After a reboot (or 'sudo systemctl start dual'): DUAL at https://localhost,"
echo "mail at http://localhost:8025 (the admin invitation is there). Guide: app/docs/docker-beta.md"
