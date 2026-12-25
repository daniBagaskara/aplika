<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('report_templates')) {
            Schema::create('report_templates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->string('code', 40);
                $table->string('name', 120);
                $table->string('curriculum', 20)->default('merdeka'); // merdeka, k13, custom
                $table->string('paper_size', 10)->default('A4'); // A4, F4
                $table->string('layout_style', 20)->default('modern'); // modern, classic, minimal
                $table->boolean('show_school_logo')->default(true);
                $table->boolean('show_ranking')->default(false);
                $table->boolean('show_attendance')->default(true);
                $table->boolean('show_extracurricular')->default(true);
                $table->boolean('show_notes')->default(true);
                $table->unsignedTinyInteger('weight_assignment')->default(30);
                $table->unsignedTinyInteger('weight_midterm')->default(30);
                $table->unsignedTinyInteger('weight_final')->default(40);
                $table->string('header_text', 200)->nullable();
                $table->text('footer_text')->nullable();
                $table->json('grading_scale_json')->nullable();
                $table->json('custom_sections_json')->nullable();
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['school_id', 'code']);
            });
        }

        if (! Schema::hasTable('student_grades')) {
            Schema::create('student_grades', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
                $table->foreignId('class_id')->nullable()->constrained('academic_classes')->nullOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->decimal('assignment_score', 5, 2)->nullable();
                $table->decimal('midterm_score', 5, 2)->nullable();
                $table->decimal('final_score', 5, 2)->nullable();
                $table->decimal('skill_score', 5, 2)->nullable();
                $table->decimal('final_numeric', 5, 2)->nullable();
                $table->string('predicate', 4)->nullable();
                $table->text('competency_note')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['school_id', 'academic_term_id', 'student_id', 'subject_id'], 'uniq_grade_term_student_subject');
            });
        }

        if (! Schema::hasTable('report_cards')) {
            Schema::create('report_cards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
                $table->foreignId('class_id')->nullable()->constrained('academic_classes')->nullOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('report_template_id')->constrained('report_templates')->cascadeOnDelete();
                $table->string('status', 20)->default('draft'); // draft, published
                $table->text('homeroom_note')->nullable();
                $table->json('extracurricular_json')->nullable();
                $table->json('attendance_snapshot_json')->nullable();
                $table->decimal('average_score', 5, 2)->nullable();
                $table->unsignedSmallInteger('class_rank')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['school_id', 'academic_term_id', 'student_id'], 'uniq_report_card_term_student');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('report_cards');
        Schema::dropIfExists('student_grades');
        Schema::dropIfExists('report_templates');
    }
};
