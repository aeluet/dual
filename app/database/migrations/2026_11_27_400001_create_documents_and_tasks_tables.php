<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M4 · Documents (RF-DOC-*) and tasks (RF-TAR-*, A-5, A-6).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_id')->constrained()->cascadeOnDelete();
            $table->string('type', 24);
            $table->string('disk', 32);
            $table->string('path');                        // UUID file name, never user supplied (SEC-17)
            $table->string('original_name');               // display only
            $table->string('mime', 128);
            $table->unsignedBigInteger('size');
            $table->unsignedSmallInteger('version')->default(1);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['placement_id', 'type', 'version']);
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_id')->constrained()->cascadeOnDelete();
            $table->string('type', 24);
            $table->unsignedTinyInteger('sequence')->nullable(); // follow-up 1/2/3
            $table->date('due_on');
            $table->boolean('due_on_overridden')->default(false); // A-6
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 12)->default('pending'); // pending | done | cancelled
            $table->timestamp('done_at')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->nullableMorphs('source');              // action that completed it (RF-TAR-04)
            $table->timestamps();

            $table->index(['assignee_id', 'status', 'due_on']);
            $table->index(['placement_id', 'type']);
            $table->index(['status', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('documents');
    }
};
