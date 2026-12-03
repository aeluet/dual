#!/usr/bin/env bash
# DUAL beta — deploy the current working tree from the dev machine to the beta server.
#   app/deploy/beta/deploy.sh [user@host]          (default isard@10.2.249.127)
# Builds the front-end assets locally (no Node on the server), copies the code with rsync,
# then on the server: .env on the first run, composer install, migrate, seed base data,
# caches and worker restart. Needs provision.sh to have run once on the server.
set -euo pipefail

TARGET="${1:-${DUAL_BETA_HOST:-isard@10.2.249.127}}"
HOST_IP="${TARGET#*@}"
APP_DIR=/var/www/dual
LOCAL_APP="$(cd "$(dirname "$0")/../.." && pwd)"

echo "==> Building assets locally"
(cd "${LOCAL_APP}" && npm ci --silent && npm run build --silent)

echo "==> Copying code to ${TARGET}:${APP_DIR}"
rsync -az --delete \
    --exclude='.git' --exclude='.env' --exclude='.env.*' --exclude='node_modules' --exclude='vendor' \
    --exclude='storage/' --exclude='bootstrap/cache/*.php' --exclude='public/storage' --exclude='public/hot' \
    --exclude='e2e' --exclude='playwright-report' --exclude='test-results' --exclude='tests' \
    --exclude='database/*.sqlite' --exclude='.phpunit.cache' --exclude='.DS_Store' \
    "${LOCAL_APP}/" "${TARGET}:${APP_DIR}/"
# storage/ skeleton only (never overwrite the server's logs, sessions or uploaded files).
rsync -az --ignore-existing --include='*/' --include='.gitignore' --exclude='*' \
    "${LOCAL_APP}/storage/" "${TARGET}:${APP_DIR}/storage/"

echo "==> Server steps"
ssh -t "${TARGET}" "sudo HOST_IP='${HOST_IP}' bash ${APP_DIR}/deploy/beta/server-deploy.sh"
