#!/usr/bin/env bash
# DUAL beta — create the first admin and print their invitation link (valid 7 days).
#   app/deploy/beta/create-admin.sh "Name Surname" email@imaltuna.com [user@host]
# The admin opens the link, sets a password and must enrol 2FA (DUAL_ADMIN_2FA_REQUIRED).
# Further teachers are invited from the app itself (Admin → Users).
set -euo pipefail

NAME="${1:?name}"
EMAIL="${2:?email}"
TARGET="${3:-${DUAL_BETA_HOST:-isard@10.2.249.127}}"

ssh "${TARGET}" "cd /var/www/dual && sudo -u www-data DUAL_ADMIN_NAME=$(printf %q "${NAME}") DUAL_ADMIN_EMAIL=$(printf %q "${EMAIL}") php artisan tinker --execute '
\$user = App\Models\User::query()->firstOrNew([\"email\" => strtolower(getenv(\"DUAL_ADMIN_EMAIL\"))]);
\$user->name = getenv(\"DUAL_ADMIN_NAME\");
\$user->locale = \"eu\";
\$user->save();
\$user->syncRoles([App\Domain\Identity\Enums\Role::Admin->value]);
\$issued = app(App\Domain\Identity\Actions\InviteUser::class)(\$user, \$user);
echo PHP_EOL, \"Invitation link for {\$user->email}:\", PHP_EOL, \$issued->url, PHP_EOL;
' < /dev/null"
