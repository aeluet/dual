<?php

use App\Domain\Planning\Actions\EnablePlanning;
use Illuminate\Database\Migrations\Migration;

/**
 * A-3 data migration (ADR-0019): with features.planning on, every running placement gets its
 * plan task and its status is re-derived (plan_pendiente until the plan is active).
 * Idempotent; does nothing while the flag is off — then run `php artisan dual:enable-planning`
 * after switching it on. Nothing to undo: the tasks are ordinary tasks.
 */
return new class extends Migration
{
    public function up(): void
    {
        app(EnablePlanning::class)();
    }

    public function down(): void
    {
        // Intentionally empty.
    }
};
