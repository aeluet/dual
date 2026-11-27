<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M3 · Students, companies, instructors, placements and their histories (spec §5.1, ADR-08, ADR-12).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->text('dni');                           // encrypted cast (SEC-12)
            $table->char('dni_hash', 64)->unique();        // HMAC-SHA256 blind index (ADR-12)
            $table->string('first_name');
            $table->string('last_name_1');
            $table->string('last_name_2')->nullable();
            $table->string('match_name')->index();         // PersonName::matchKey() for calendar matching (spec §7.2)
            $table->string('sex', 1)->nullable();
            $table->string('email')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('cif', 16)->unique();
            $table->string('name');
            $table->string('name_normalized')->index();    // CompanyName::normalize() (A-9)
            $table->string('territory')->nullable();
            $table->boolean('is_natural_person')->default(false); // C-7
            $table->timestamps();
        });

        Schema::create('instructors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('first_name');
            $table->string('last_names');
            $table->text('phone')->nullable();             // encrypted cast (SEC-12)
            $table->string('email')->nullable();
            $table->string('position')->nullable();
            $table->timestamps();
        });

        Schema::create('placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('cycle_id')->constrained()->restrictOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->restrictOnDelete(); // RF-RET-04
            $table->foreignId('tutor_id')->nullable()->constrained('users')->nullOnDelete(); // ADR-08
            $table->string('modality', 12);                // orokorra | intentsiboa
            $table->string('contract_type', 10)->nullable(); // beka | kontratua
            $table->string('source', 8);                   // import | manual
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('status', 24)->default('pendiente_inicio');
            $table->date('withdrawn_on')->nullable();
            $table->string('withdrawal_reason')->nullable();
            $table->string('prior_company_cif', 16)->nullable();
            $table->string('prior_company_name')->nullable();
            $table->date('prior_starts_on')->nullable();
            $table->date('prior_ends_on')->nullable();
            $table->unsignedInteger('prior_hours')->nullable();
            $table->json('raw_import')->nullable();        // unexploited Excel columns (SEC-25)
            $table->json('imported_fields')->nullable();   // fields that came from the Excel (RF-EXP-02)
            $table->string('invitation_status', 8)->default('none'); // cached: none | sent | expired | active (A-1)
            $table->timestamp('invitation_sent_at')->nullable();
            $table->foreignId('invitation_sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable(); // set when IsComplete becomes true (§8.1)
            $table->date('purge_after')->nullable();       // A-7
            $table->timestamps();

            $table->unique(['student_id', 'academic_year_id']); // "one student, one company" (§8.2)
            $table->index(['academic_year_id', 'cycle_id']);
            $table->index(['tutor_id', 'status']);
            $table->index('company_id');
            $table->index('purge_after');
        });

        Schema::create('placement_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('call_no')->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedSmallInteger('days')->nullable();
            $table->json('weekdays');                      // ['L','M','X','J','V','S','D'] subset
            $table->time('slot1_start')->nullable();
            $table->time('slot1_end')->nullable();
            $table->time('slot2_start')->nullable();
            $table->time('slot2_end')->nullable();
            $table->boolean('rotating_shifts')->default(false);
            $table->decimal('hours_per_day', 4, 2)->nullable();
            $table->unsignedInteger('total_hours')->nullable();
            $table->timestamps();

            $table->index(['placement_id', 'starts_on']);
        });

        Schema::create('placement_tutors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('from_date');
            $table->date('to_date')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['placement_id', 'to_date']);
            $table->index(['user_id', 'to_date']);
        });

        Schema::create('placement_instructors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('instructor_id')->constrained()->restrictOnDelete();
            $table->date('from_date');
            $table->date('to_date')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['placement_id', 'to_date']);
            $table->index('instructor_id');
        });

        Schema::table('invitations', function (Blueprint $table) {
            $table->foreign('placement_id')->references('id')->on('placements')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropForeign(['placement_id']);
        });
        Schema::dropIfExists('placement_instructors');
        Schema::dropIfExists('placement_tutors');
        Schema::dropIfExists('placement_periods');
        Schema::dropIfExists('placements');
        Schema::dropIfExists('instructors');
        Schema::dropIfExists('companies');
        Schema::dropIfExists('students');
    }
};
