<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * E15 · Retention and purge (RF-RET-01…06, C-6, C-7, RF-INF-03, ADR-0023/0024).
 *
 *  - placements.purge_notified_at: when the admin was told (30 days before, RF-RET-03). The real
 *    purge only touches placements whose notice is at least `notice_days` old.
 *  - companies.pseudonymised_at: natural-person companies whose identifier was pseudonymised (C-7).
 *  - purge_runs: every dual:purge execution (dry-run or real), counts only, never personal data.
 *    The first real run needs --confirm-first-run (C-6).
 *  - report_archives: ZIP of the student reports of a cycle and academic year (RF-INF-03),
 *    kept on the private `archives` disk until expires_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('placements', function (Blueprint $table) {
            $table->timestamp('purge_notified_at')->nullable()->after('purge_after');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->timestamp('pseudonymised_at')->nullable()->after('is_natural_person');
        });

        Schema::create('purge_runs', function (Blueprint $table) {
            $table->id();
            $table->string('mode', 8);                     // dry_run | real
            $table->string('status', 12);                  // running | finished | failed
            $table->date('run_on');                        // the "today" the run used
            $table->unsignedInteger('candidates')->default(0);
            $table->unsignedInteger('purged')->default(0);
            $table->json('summary')->nullable();           // counts per table, never personal data
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['mode', 'status']);
        });

        Schema::create('report_archives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cycle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 12);                  // pending | ready | failed
            $table->string('disk', 32)->nullable();
            $table->string('path')->nullable();            // UUID name, never user supplied
            $table->unsignedBigInteger('size')->nullable();
            $table->unsignedInteger('placements_count')->default(0);
            $table->unsignedInteger('reports_generated')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at']);
            $table->index(['academic_year_id', 'cycle_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_archives');
        Schema::dropIfExists('purge_runs');
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('pseudonymised_at');
        });
        Schema::table('placements', function (Blueprint $table) {
            $table->dropColumn('purge_notified_at');
        });
    }
};
