<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M8 · Final evaluation (spec §4.14, §5; plan §5). Grades are DECIMAL(3,1) and are computed in
 * integer tenths by GradeCalculator (§8.4). The contribution is DECIMAL(4,2) so that C-11 can
 * switch to two decimals without a migration.
 *
 * Dated 2027_02_01 on purpose: it must run after M6 (E11, plan_modules). The FK
 * evaluation_module_grades.plan_module_id → plan_modules is added by the next migration,
 * only when plan_modules exists (see docs/adr/0007-pdf.md "Merge notes").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_competencies', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('position')->unique();   // 1–5, order in the ficha
            $table->string('key', 32)->unique();                 // initiative, method, adaptation, involvement, teamwork
            $table->string('name_eu');
            $table->string('name_es');
            $table->json('descriptors');                         // list of {min, max, eu, es} bands over 0–10
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 10)->default('draft');      // draft | completed | closed
            $table->foreignId('instructor_id')->nullable()->constrained()->nullOnDelete(); // instructor in force (sheet 1)
            $table->foreignId('tutor_id')->nullable()->constrained('users')->nullOnDelete(); // tutor who signs
            $table->text('global_comment')->nullable();
            $table->date('evaluated_on')->nullable();
            $table->decimal('competency_avg', 3, 1)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('signed_document_id')->nullable()->constrained('documents')->nullOnDelete(); // RF-EVA-06
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('evaluation_module_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('plan_module_id')->index(); // FK → plan_modules (next migration, after E11)
            $table->foreignId('module_id')->nullable()->constrained()->nullOnDelete();
            // Snapshots (spec §5.2, RF-CAT-05): the ficha keeps the module as it was evaluated.
            $table->unsignedSmallInteger('module_number_snapshot')->nullable();
            $table->string('module_name_snapshot');
            $table->unsignedSmallInteger('position')->default(0);
            $table->decimal('outcome_grade', 3, 1)->nullable();       // null while in draft
            $table->decimal('company_grade', 3, 1)->nullable();
            $table->decimal('module_contribution', 4, 2)->nullable();
            $table->timestamps();

            $table->unique(['evaluation_id', 'plan_module_id']);
        });

        Schema::create('evaluation_competency_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('evaluation_competency_id')->constrained()->restrictOnDelete();
            $table->decimal('grade', 3, 1)->nullable();
            $table->timestamps();

            $table->unique(['evaluation_id', 'evaluation_competency_id'], 'eval_comp_grades_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_competency_grades');
        Schema::dropIfExists('evaluation_module_grades');
        Schema::dropIfExists('evaluations');
        Schema::dropIfExists('evaluation_competencies');
    }
};
