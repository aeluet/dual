<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * E16 · RF-TAR-07: weekly digest opt-out (on by default).
 * E16 · RF-AUT-09 (ADR-0022): the SSO identity linked to an existing account on its first SSO
 * login (provider + the IdP's stable subject). Never used to create users.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('weekly_digest')->default(true);
            $table->string('sso_provider', 20)->nullable();
            $table->string('sso_subject', 191)->nullable();
            $table->timestamp('sso_linked_at')->nullable();

            $table->unique(['sso_provider', 'sso_subject']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['sso_provider', 'sso_subject']);
            $table->dropColumn(['weekly_digest', 'sso_provider', 'sso_subject', 'sso_linked_at']);
        });
    }
};
