<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('class_schedules')) {
            Schema::create('class_schedules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
                $table->foreignId('class_id')->constrained('academic_classes')->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
                $table->unsignedTinyInteger('day_of_week'); // 1=Senin .. 6=Sabtu
                $table->string('start_time', 5); // HH:MM
                $table->string('end_time', 5); // HH:MM
                $table->string('room', 60)->nullable();
                $table->string('notes', 200)->nullable();
                $table->timestamps();

                $table->index(['school_id', 'academic_term_id', 'class_id', 'day_of_week'], 'idx_sched_term_class_day');
            });
        }

        if (! Schema::hasTable('exam_events')) {
            Schema::create('exam_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
                $table->string('title', 120);
                $table->string('exam_type', 20)->default('uts'); // uts, uas, pas, pat, us, custom
                $table->date('start_date');
                $table->date('end_date');
                $table->string('target_cohort_year', 10)->nullable();
                $table->string('target_level', 40)->nullable();
                $table->text('card_note')->nullable();
                $table->boolean('is_published')->default(false);
                $table->boolean('require_paid_bills')->default(false);
                $table->timestamps();

                $table->index(['school_id', 'academic_term_id', 'is_published']);
            });
        }

        if (! Schema::hasTable('exam_schedules')) {
            Schema::create('exam_schedules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('exam_event_id')->constrained('exam_events')->cascadeOnDelete();
                $table->foreignId('class_id')->nullable()->constrained('academic_classes')->nullOnDelete();
                $table->string('level', 40)->nullable();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->date('exam_date');
                $table->string('start_time', 5);
                $table->string('end_time', 5);
                $table->string('room', 60)->nullable();
                $table->timestamps();

                $table->index(['school_id', 'exam_event_id', 'exam_date']);
            });
        }

        if (! Schema::hasTable('exam_cards')) {
            Schema::create('exam_cards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('exam_event_id')->constrained('exam_events')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->string('participant_number', 50);
                $table->string('room', 60)->nullable();
                $table->string('seat_number', 20)->nullable();
                $table->timestamp('issued_at')->nullable();
                $table->timestamps();

                $table->unique(['school_id', 'exam_event_id', 'student_id'], 'uniq_exam_card_student');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_cards');
        Schema::dropIfExists('exam_schedules');
        Schema::dropIfExists('exam_events');
        Schema::dropIfExists('class_schedules');
    }
};
