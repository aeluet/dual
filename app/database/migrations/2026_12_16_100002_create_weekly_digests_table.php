<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * E16 · RF-TAR-07: one row per tutor and week that got the digest. The unique key makes the
 * command idempotent per week (a second run, or two servers, never send it twice).
 * counts = numbers only (no personal data).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_digests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('week_start');
            $table->json('counts')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'week_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_digests');
    }
};
