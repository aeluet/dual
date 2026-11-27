<?php

namespace App\Support\Logging;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

/**
 * Single entry point to the `security` channel (SEC-21). Event names are snake_case
 * (login_failed, role_changed, tutor_assigned, invitation_sent, import_applied,
 * document_downloaded, purge_run...). Never pass DNI, reflections or free text.
 */
final class SecurityLog
{
    /**
     * @param  array<string, mixed>  $context
     */
    public static function event(string $event, array $context = []): void
    {
        Log::channel('security')->info($event, $context + [
            'actor_id' => Auth::id(),
            'ip' => Request::ip(),
        ]);
    }
}
