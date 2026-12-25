<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('attendances')) {
            Schema::table('attendances', function (Blueprint $table) {
                if (! Schema::hasColumn('attendances', 'academic_term_id')) {
                    $table->foreignId('academic_term_id')
                        ->nullable()
                        ->after('school_id')
                        ->constrained('academic_terms')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('attendances', 'check_in_at')) {
                    $table->timestamp('check_in_at')->nullable()->after('status');
                }
                if (! Schema::hasColumn('attendances', 'check_out_at')) {
                    $table->timestamp('check_out_at')->nullable()->after('check_in_at');
                }
                if (! Schema::hasColumn('attendances', 'check_in_method')) {
                    $table->string('check_in_method', 25)->default('manual')->after('check_out_at');
                }
                if (! Schema::hasColumn('attendances', 'check_out_method')) {
                    $table->string('check_out_method', 25)->nullable()->after('check_in_method');
                }
            });
        }

        if (Schema::hasTable('schools')) {
            Schema::table('schools', function (Blueprint $table) {
                if (! Schema::hasColumn('schools', 'attendance_student_in')) {
                    $table->time('attendance_student_in')->default('07:15:00')->after('require_paid_for_exam_card');
                }
                if (! Schema::hasColumn('schools', 'attendance_student_out')) {
                    $table->time('attendance_student_out')->default('14:00:00')->after('attendance_student_in');
                }
                if (! Schema::hasColumn('schools', 'attendance_teacher_in')) {
                    $table->time('attendance_teacher_in')->default('07:00:00')->after('attendance_student_out');
                }
                if (! Schema::hasColumn('schools', 'attendance_teacher_out')) {
                    $table->time('attendance_teacher_out')->default('15:00:00')->after('attendance_teacher_in');
                }
                if (! Schema::hasColumn('schools', 'attendance_qr_ttl_seconds')) {
                    $table->unsignedSmallInteger('attendance_qr_ttl_seconds')->default(60)->after('attendance_teacher_out');
                }
                if (! Schema::hasColumn('schools', 'student_school_days')) {
                    $table->json('student_school_days')->nullable()->after('attendance_qr_ttl_seconds');
                }
                if (! Schema::hasColumn('schools', 'teacher_school_days')) {
                    $table->json('teacher_school_days')->nullable()->after('student_school_days');
                }
            });
        }

        if (! Schema::hasTable('school_holidays')) {
            Schema::create('school_holidays', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('academic_term_id')->nullable()->constrained('academic_terms')->nullOnDelete();
                $table->string('title', 150);
                $table->string('type', 30)->default('school_holiday'); // national_holiday, semester_break, school_holiday, exam_period, activity
                $table->string('target_scope', 20)->default('all'); // all, student, teacher
                $table->boolean('is_day_off')->default(true);
                $table->date('start_date');
                $table->date('end_date');
                $table->string('notes', 255)->nullable();
                $table->timestamps();

                $table->index(['school_id', 'start_date', 'end_date'], 'sh_school_dates_idx');
            });
        }

        if (! Schema::hasTable('leave_requests')) {
            Schema::create('leave_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('academic_term_id')->nullable()->constrained('academic_terms')->nullOnDelete();
                $table->string('requester_type', 20); // student, teacher
                $table->foreignId('student_id')->nullable()->constrained('students')->cascadeOnDelete();
                $table->foreignId('teacher_id')->nullable()->constrained('teachers')->cascadeOnDelete();
                $table->foreignId('class_id')->nullable()->constrained('academic_classes')->nullOnDelete();
                $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('category', 25); // sick, permission, duty, late_arrival, early_leave
                $table->date('start_date');
                $table->date('end_date');
                $table->time('planned_time')->nullable();
                $table->text('reason');
                $table->string('attachment_path', 255)->nullable();
                $table->string('status', 20)->default('pending'); // pending, approved, rejected, cancelled
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('review_notes', 255)->nullable();
                $table->timestamps();

                $table->index(['school_id', 'requester_type', 'status'], 'lr_school_type_status_idx');
                $table->index(['school_id', 'class_id', 'status'], 'lr_school_class_status_idx');
                $table->index(['school_id', 'start_date', 'end_date'], 'lr_school_dates_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('school_holidays');

        if (Schema::hasTable('schools')) {
            Schema::table('schools', function (Blueprint $table) {
                $cols = [
                    'attendance_student_in',
                    'attendance_student_out',
                    'attendance_teacher_in',
                    'attendance_teacher_out',
                    'attendance_qr_ttl_seconds',
                    'student_school_days',
                    'teacher_school_days',
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('schools', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('attendances')) {
            Schema::table('attendances', function (Blueprint $table) {
                if (Schema::hasColumn('attendances', 'academic_term_id')) {
                    $table->dropConstrainedForeignId('academic_term_id');
                }
                foreach (['check_in_at', 'check_out_at', 'check_in_method', 'check_out_method'] as $col) {
                    if (Schema::hasColumn('attendances', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
