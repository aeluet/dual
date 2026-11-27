<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M2 · Import runs and their rows (ADR-06, A-2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_runs', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 16);                    // placements | calendar | outcomes
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('cycle_id')->nullable()->constrained()->nullOnDelete(); // outcomes imports
            $table->string('original_name');
            $table->string('stored_path')->nullable();
            $table->string('status', 16);                  // uploaded | parsing | parsed | applying | applied | failed | discarded
            $table->json('summary')->nullable();
            $table->text('failure')->nullable();           // technical error message, never personal data
            $table->timestamp('parsed_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['kind', 'status']);
            $table->index('created_at');
        });

        Schema::create('import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_run_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('row_no');
            $table->string('action', 16);                  // create | update | unchanged | error | conflict | pending_match | deactivate
            $table->string('status', 16);                  // pending | resolved | applied | discarded | failed
            $table->longText('payload');                // encrypted:array cast (contains DNI)
            $table->json('errors')->nullable();
            $table->string('resolution', 16)->nullable();  // update | discard | link | match
            $table->nullableMorphs('target');
            $table->timestamps();

            $table->unique(['import_run_id', 'row_no']);
            $table->index(['import_run_id', 'status']);
            $table->index(['import_run_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_rows');
        Schema::dropIfExists('import_runs');
    }
};
