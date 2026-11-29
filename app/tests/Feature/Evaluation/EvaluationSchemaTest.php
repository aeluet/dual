<?php

use Illuminate\Support\Facades\Schema;

/*
| M8 · FK evaluation_module_grades.plan_module_id → plan_modules (E11). Built in parallel with
| E11, so the FK migration is conditional and idempotent. This test:
|  - after E11 is merged (plan_modules exists): FAILS if the FK is missing → E13 must add a later
|    migration that re-runs 2027_02_01_000002 (see docs/adr/0007-pdf.md, "Merge notes");
|  - before E11: simulates plan_modules and checks the migration adds (and removes) the FK.
*/

function planModuleFkMigration(): object
{
    return require database_path('migrations/2027_02_01_000002_add_plan_module_foreign_key_to_evaluation_module_grades.php');
}

function hasPlanModuleFk(): bool
{
    foreach (Schema::getForeignKeys('evaluation_module_grades') as $fk) {
        if ($fk['columns'] === ['plan_module_id'] && $fk['foreign_table'] === 'plan_modules') {
            return true;
        }
    }

    return false;
}

it('links evaluation_module_grades.plan_module_id to plan_modules once E11 exists', function () {
    if (Schema::hasTable('plan_modules')) {
        expect(hasPlanModuleFk())->toBeTrue();

        return;
    }

    expect(hasPlanModuleFk())->toBeFalse();
    planModuleFkMigration()->up(); // no plan_modules yet → no-op
    expect(hasPlanModuleFk())->toBeFalse();

    Schema::create('plan_modules', fn ($table) => $table->id());
    try {
        planModuleFkMigration()->up();
        planModuleFkMigration()->up(); // idempotent
        expect(hasPlanModuleFk())->toBeTrue();
    } finally {
        // MySQL DDL is not rolled back by RefreshDatabase: leave the schema as it was.
        planModuleFkMigration()->down();
        Schema::dropIfExists('plan_modules');
    }

    expect(hasPlanModuleFk())->toBeFalse();
});

it('creates the M8 tables with the spec columns', function () {
    expect(Schema::hasColumns('evaluation_competencies', ['position', 'key', 'name_eu', 'name_es', 'descriptors']))->toBeTrue()
        ->and(Schema::hasColumns('evaluations', ['placement_id', 'status', 'instructor_id', 'tutor_id', 'global_comment', 'evaluated_on', 'competency_avg', 'signed_document_id']))->toBeTrue()
        ->and(Schema::hasColumns('evaluation_module_grades', ['evaluation_id', 'plan_module_id', 'module_name_snapshot', 'module_number_snapshot', 'outcome_grade', 'company_grade', 'module_contribution']))->toBeTrue()
        ->and(Schema::hasColumns('evaluation_competency_grades', ['evaluation_id', 'evaluation_competency_id', 'grade']))->toBeTrue();
});
