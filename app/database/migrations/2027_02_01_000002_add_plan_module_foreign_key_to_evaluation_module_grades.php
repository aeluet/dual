<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M8 · evaluation_module_grades.plan_module_id → plan_modules (E11, M6).
 *
 * The evaluation base (E13 part 1) and the individual plan (E11) were built in parallel
 * worktrees, so this FK is conditional and idempotent:
 *  - plan_modules exists (E11 merged first, or its migration is older) → the FK is added;
 *  - plan_modules does not exist yet → nothing happens. E13 (screens), which needs E11,
 *    MUST then ship a later migration that calls this same logic (see "Merge notes" in
 *    docs/adr/0007-pdf.md and tests/Feature/Evaluation/EvaluationSchemaTest.php, which fails
 *    once plan_modules exists without the FK).
 * restrictOnDelete: a plan module that has been graded cannot be deleted from under the ficha.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('plan_modules') || $this->hasForeignKey()) {
            return;
        }

        Schema::table('evaluation_module_grades', function (Blueprint $table) {
            $table->foreign('plan_module_id')->references('id')->on('plan_modules')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (! $this->hasForeignKey()) {
            return;
        }

        Schema::table('evaluation_module_grades', function (Blueprint $table) {
            $table->dropForeign(['plan_module_id']);
        });
    }

    private function hasForeignKey(): bool
    {
        foreach (Schema::getForeignKeys('evaluation_module_grades') as $foreignKey) {
            if ($foreignKey['columns'] === ['plan_module_id']) {
                return true;
            }
        }

        return false;
    }
};
