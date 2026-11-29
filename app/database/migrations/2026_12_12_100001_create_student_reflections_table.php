<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M7 · Monthly student reflection (E12, RF-REF-01…04). One row per placement and calendar month
 * ('YYYY-MM'). answers = {done, learned, difficulties}. The content never goes to the logs or to
 * the activity log (SEC-21). Deleted with its placement (RF-RET-02).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_reflections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_id')->constrained()->cascadeOnDelete();
            $table->char('month', 7);                          // YYYY-MM
            $table->json('answers')->nullable();               // {done, learned, difficulties}
            $table->unsignedTinyInteger('rating')->nullable(); // 1-5
            $table->boolean('wants_meeting')->default(false);
            $table->timestamp('submitted_at')->nullable();     // null = draft (never shown to the tutor)
            $table->text('tutor_comment')->nullable();
            $table->timestamp('tutor_commented_at')->nullable();
            $table->foreignId('tutor_commented_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['placement_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_reflections');
    }
};
