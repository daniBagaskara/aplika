<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('schools')) {
            Schema::table('schools', function (Blueprint $table) {
                if (! Schema::hasColumn('schools', 'attendance_device_lock')) {
                    $table->boolean('attendance_device_lock')->default(false)->after('teacher_school_days');
                }
                if (! Schema::hasColumn('schools', 'attendance_geofence_enabled')) {
                    $table->boolean('attendance_geofence_enabled')->default(false)->after('attendance_device_lock');
                }
                if (! Schema::hasColumn('schools', 'attendance_latitude')) {
                    $table->decimal('attendance_latitude', 10, 7)->nullable()->after('attendance_geofence_enabled');
                }
                if (! Schema::hasColumn('schools', 'attendance_longitude')) {
                    $table->decimal('attendance_longitude', 10, 7)->nullable()->after('attendance_latitude');
                }
                if (! Schema::hasColumn('schools', 'attendance_radius_meters')) {
                    $table->unsignedSmallInteger('attendance_radius_meters')->default(150)->after('attendance_longitude');
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'bound_device_token')) {
                    $table->string('bound_device_token', 64)->nullable()->after('password_changed_at');
                }
                if (! Schema::hasColumn('users', 'bound_device_label')) {
                    $table->string('bound_device_label', 120)->nullable()->after('bound_device_token');
                }
                if (! Schema::hasColumn('users', 'bound_device_at')) {
                    $table->timestamp('bound_device_at')->nullable()->after('bound_device_label');
                }
            });
        }

        if (Schema::hasTable('attendances')) {
            // Safely deduplicate any pre-existing duplicate student/teacher attendance rows before adding unique indexes
            $dupStudents = DB::table('attendances')
                ->select('school_id', 'attendance_date', 'student_id', DB::raw('MAX(id) as keep_id'))
                ->whereNotNull('student_id')
                ->groupBy('school_id', 'attendance_date', 'student_id')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            foreach ($dupStudents as $dup) {
                DB::table('attendances')
                    ->where('school_id', $dup->school_id)
                    ->where('attendance_date', $dup->attendance_date)
                    ->where('student_id', $dup->student_id)
                    ->where('id', '!=', $dup->keep_id)
                    ->delete();
            }

            $dupTeachers = DB::table('attendances')
                ->select('school_id', 'attendance_date', 'teacher_id', DB::raw('MAX(id) as keep_id'))
                ->whereNotNull('teacher_id')
                ->groupBy('school_id', 'attendance_date', 'teacher_id')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            foreach ($dupTeachers as $dup) {
                DB::table('attendances')
                    ->where('school_id', $dup->school_id)
                    ->where('attendance_date', $dup->attendance_date)
                    ->where('teacher_id', $dup->teacher_id)
                    ->where('id', '!=', $dup->keep_id)
                    ->delete();
            }

            Schema::table('attendances', function (Blueprint $table) {
                $table->unique(['school_id', 'attendance_date', 'student_id'], 'att_school_date_student_uniq');
                $table->unique(['school_id', 'attendance_date', 'teacher_id'], 'att_school_date_teacher_uniq');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('attendances')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->dropUnique('att_school_date_student_uniq');
                $table->dropUnique('att_school_date_teacher_uniq');
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                foreach (['bound_device_token', 'bound_device_label', 'bound_device_at'] as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('schools')) {
            Schema::table('schools', function (Blueprint $table) {
                foreach ([
                    'attendance_device_lock',
                    'attendance_geofence_enabled',
                    'attendance_latitude',
                    'attendance_longitude',
                    'attendance_radius_meters',
                ] as $col) {
                    if (Schema::hasColumn('schools', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
