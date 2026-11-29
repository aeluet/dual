<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * E16 · bulk Excel exports (ADR-0021). filters are encrypted (a search may hold a DNI); the file
 * lives on the private "exports" disk and is deleted at expires_at (dual:purge-exports).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 30);
            $table->string('status', 20)->default('pending');
            $table->text('filters')->nullable();
            $table->string('disk', 30)->default('exports');
            $table->string('path')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedInteger('rows')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_exports');
    }
};
