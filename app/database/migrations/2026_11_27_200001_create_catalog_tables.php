<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M2 · Academic years, cycles, aliases, modules, learning outcomes, tutor cycles (spec §5.1).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('code', 9)->unique();           // '2026-27'
            $table->unsignedSmallInteger('start_year')->unique();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cycles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();          // 'WAG'
            $table->string('name_eu');
            $table->string('level', 4);                    // CFGM | CFGS
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('cycle_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cycle_id')->constrained()->cascadeOnDelete();
            $table->string('alias');                       // normalised text (CycleName::normalize)
            $table->string('source', 16);                  // xlsm_es | xls_eu | ie_file
            $table->timestamps();

            $table->unique('alias');
            $table->index(['cycle_id', 'source']);
        });

        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cycle_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('name');
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['cycle_id', 'number']);
        });

        Schema::create('learning_outcomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->text('text_eu');
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['module_id', 'number']);
        });

        Schema::create('tutor_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cycle_id')->constrained()->cascadeOnDelete();
            $table->string('origin', 8);                   // auto | manual
            $table->timestamps();

            $table->unique(['user_id', 'cycle_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutor_cycles');
        Schema::dropIfExists('learning_outcomes');
        Schema::dropIfExists('modules');
        Schema::dropIfExists('cycle_aliases');
        Schema::dropIfExists('cycles');
        Schema::dropIfExists('academic_years');
    }
};
