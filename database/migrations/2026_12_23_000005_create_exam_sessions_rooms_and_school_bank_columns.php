<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exam_sessions')) {
            Schema::create('exam_sessions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('exam_event_id')->constrained('exam_events')->cascadeOnDelete();
                $table->string('name', 60);
                $table->string('start_time', 5); // HH:MM
                $table->string('end_time', 5); // HH:MM
                $table->unsignedInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(['exam_event_id', 'name'], 'uniq_exam_session_name');
                $table->index(['school_id', 'exam_event_id']);
            });
        }

        if (! Schema::hasTable('exam_rooms')) {
            Schema::create('exam_rooms', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('exam_event_id')->constrained('exam_events')->cascadeOnDelete();
                $table->string('name', 60);
                $table->unsignedInteger('capacity')->default(30);
                $table->string('location', 100)->nullable();
                $table->unsignedInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(['exam_event_id', 'name'], 'uniq_exam_room_name');
                $table->index(['school_id', 'exam_event_id']);
            });
        }

        if (! Schema::hasTable('exam_proctor_assignments')) {
            Schema::create('exam_proctor_assignments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('exam_event_id')->constrained('exam_events')->cascadeOnDelete();
                $table->foreignId('exam_session_id')->constrained('exam_sessions')->cascadeOnDelete();
                $table->foreignId('exam_room_id')->constrained('exam_rooms')->cascadeOnDelete();
                $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
                $table->date('exam_date');
                $table->string('role', 20)->default('utama'); // utama | pendamping
                $table->string('notes', 200)->nullable();
                $table->timestamps();

                $table->unique(
                    ['exam_event_id', 'exam_date', 'exam_session_id', 'teacher_id'],
                    'uniq_proctor_date_session_teacher'
                );
                $table->index(['school_id', 'exam_event_id', 'exam_date']);
            });
        }

        Schema::table('exam_cards', function (Blueprint $table): void {
            if (! Schema::hasColumn('exam_cards', 'exam_session_id')) {
                $table->foreignId('exam_session_id')
                    ->nullable()
                    ->after('student_id')
                    ->constrained('exam_sessions')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('exam_cards', 'exam_room_id')) {
                $table->foreignId('exam_room_id')
                    ->nullable()
                    ->after('exam_session_id')
                    ->constrained('exam_rooms')
                    ->nullOnDelete();
            }
        });

        Schema::table('exam_schedules', function (Blueprint $table): void {
            if (! Schema::hasColumn('exam_schedules', 'exam_session_id')) {
                $table->foreignId('exam_session_id')
                    ->nullable()
                    ->after('exam_event_id')
                    ->constrained('exam_sessions')
                    ->nullOnDelete();
            }
        });

        Schema::table('schools', function (Blueprint $table): void {
            if (! Schema::hasColumn('schools', 'bank_name')) {
                $table->string('bank_name', 80)->nullable()->after('ppdb_wave_label');
            }
            if (! Schema::hasColumn('schools', 'bank_account_number')) {
                $table->string('bank_account_number', 60)->nullable()->after('bank_name');
            }
            if (! Schema::hasColumn('schools', 'bank_account_holder')) {
                $table->string('bank_account_holder', 150)->nullable()->after('bank_account_number');
            }
            if (! Schema::hasColumn('schools', 'payment_instructions')) {
                $table->text('payment_instructions')->nullable()->after('bank_account_holder');
            }
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table): void {
            foreach (['payment_instructions', 'bank_account_holder', 'bank_account_number', 'bank_name'] as $col) {
                if (Schema::hasColumn('schools', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('exam_schedules', function (Blueprint $table): void {
            if (Schema::hasColumn('exam_schedules', 'exam_session_id')) {
                $table->dropConstrainedForeignId('exam_session_id');
            }
        });

        Schema::table('exam_cards', function (Blueprint $table): void {
            if (Schema::hasColumn('exam_cards', 'exam_room_id')) {
                $table->dropConstrainedForeignId('exam_room_id');
            }
            if (Schema::hasColumn('exam_cards', 'exam_session_id')) {
                $table->dropConstrainedForeignId('exam_session_id');
            }
        });

        Schema::dropIfExists('exam_proctor_assignments');
        Schema::dropIfExists('exam_rooms');
        Schema::dropIfExists('exam_sessions');
    }
};
