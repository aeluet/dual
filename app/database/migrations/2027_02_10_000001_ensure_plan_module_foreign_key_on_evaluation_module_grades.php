<?php

use Illuminate\Database\Migrations\Migration;

/**
 * E13 · fallback for the M8 ↔ E11 merge (ADR-0007, "Merge notes"): a database that ran
 * 2027_02_01_000002 before plan_modules existed has no FK evaluation_module_grades.plan_module_id
 * → plan_modules. This later migration re-runs the same conditional, idempotent up().
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->original()->up();
    }

    public function down(): void
    {
        // Nothing: the FK belongs to 2027_02_01_000002 and is dropped by its own down().
    }

    private function original(): Migration
    {
        return require __DIR__.'/2027_02_01_000002_add_plan_module_foreign_key_to_evaluation_module_grades.php';
    }
};
