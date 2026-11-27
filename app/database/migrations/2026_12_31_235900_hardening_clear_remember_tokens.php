<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A2 (ADR-0017): "remember me" is gone. Clearing the stored tokens invalidates every recaller
 * cookie issued before, so no old cookie can skip the inactivity timeout or the 2FA challenge.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereNotNull('remember_token')->update(['remember_token' => null]);
    }

    public function down(): void
    {
        // nothing to restore
    }
};
