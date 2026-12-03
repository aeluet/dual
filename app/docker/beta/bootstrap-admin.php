<?php

/*
 * DUAL beta (Docker): make sure the copy has its admin. While the admin has not accepted their
 * invitation, a fresh one is issued whenever none is usable; the mail lands in Mailpit.
 * Run by entrypoint.sh on every start of the web container (idempotent).
 */

use App\Domain\Identity\Actions\InviteUser;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\Invitation;
use App\Models\User;

require '/var/www/html/vendor/autoload.php';
$app = require '/var/www/html/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$email = strtolower((string) (getenv('BETA_ADMIN_EMAIL') ?: 'admin@dual.beta'));
$name = (string) (getenv('BETA_ADMIN_NAME') ?: 'DUAL Administratzailea');

$admin = User::query()->firstOrNew(['email' => $email]);
if (! $admin->exists) {
    $admin->name = $name;
    $admin->locale = 'eu';
    $admin->save();
    $admin->syncRoles([Role::Admin->value]);
}

if ($admin->active) {
    echo "[dual] admin {$email} is active\n";

    return;
}

if (Invitation::query()->pending()->where('user_id', $admin->id)->exists()) {
    echo "[dual] admin {$email}: invitation pending (see Mailpit)\n";

    return;
}

app(InviteUser::class)($admin, $admin);
echo "[dual] admin {$email}: invitation sent to Mailpit\n";
