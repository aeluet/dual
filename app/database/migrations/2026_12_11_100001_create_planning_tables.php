<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M6 · Individual plan (banakako plana, RF-PLA-01…08, E11).
 *
 * Module and IE names/texts are copied (snapshots, RF-CAT-05): editing or deactivating the
 * catalogue never changes a plan. The catalogue FKs are nullOnDelete so that the snapshot
 * survives even if a catalogue row ever disappears (modules/IE are only deactivated today).
 * follow_up_outcomes (M5) gets its FK to plan_outcomes here: a degree belongs to a plan IE (P-3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('individual_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 8)->default('draft');            // draft | active
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('plan_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('individual_plans')->cascadeOnDelete();
            $table->foreignId('module_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('module_number_snapshot');
            $table->string('module_name_snapshot');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['plan_id', 'module_id']);
        });

        Schema::create('plan_outcomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_module_id')->constrained('plan_modules')->cascadeOnDelete();
            $table->foreignId('learning_outcome_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('number_snapshot');
            $table->text('text_snapshot');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['plan_module_id', 'learning_outcome_id']);
        });

        Schema::create('plan_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_outcome_id')->constrained('plan_outcomes')->cascadeOnDelete();
            $table->text('description');
            $table->date('planned_from')->nullable();                  // first day of the month
            $table->date('planned_to')->nullable();                    // first day of the month
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['plan_outcome_id', 'position']);
        });

        Schema::create('plan_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('cycle_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->json('payload');
            $table->timestamps();

            $table->unique(['owner_id', 'cycle_id', 'name']);
        });

        Schema::table('follow_up_outcomes', function (Blueprint $table) {
            $table->foreign('plan_outcome_id')->references('id')->on('plan_outcomes')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('follow_up_outcomes', function (Blueprint $table) {
            $table->dropForeign(['plan_outcome_id']);
        });
        Schema::dropIfExists('plan_templates');
        Schema::dropIfExists('plan_activities');
        Schema::dropIfExists('plan_outcomes');
        Schema::dropIfExists('plan_modules');
        Schema::dropIfExists('individual_plans');
    }
};
