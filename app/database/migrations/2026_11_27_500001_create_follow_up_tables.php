<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M5 · Follow-ups (RF-SEG-*). The due date lives on the linked task (A-10).
 * follow_up_outcomes is created now but used in Phase 2; its FK to plan_outcomes arrives with M6.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('sequence');       // 1 | 2 | 3
            $table->date('held_on')->nullable();
            $table->string('type', 16)->nullable();        // presential | video_call | phone | email
            $table->json('attendees')->nullable();
            $table->text('observations')->nullable();
            $table->text('incidents')->nullable();
            $table->text('agreements')->nullable();
            $table->boolean('has_incident')->default(false);
            $table->foreignId('instructor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 8)->default('open');  // open | closed
            $table->timestamp('closed_at')->nullable();
            $table->json('extra')->nullable();             // P-1: content still to be defined
            $table->timestamps();

            $table->unique(['placement_id', 'sequence']);
            $table->index(['has_incident', 'status']);
        });

        Schema::create('follow_up_outcomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follow_up_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('plan_outcome_id'); // FK added in M6 (Phase 2)
            $table->unsignedTinyInteger('degree');         // 1-5
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['follow_up_id', 'plan_outcome_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_up_outcomes');
        Schema::dropIfExists('follow_ups');
    }
};
