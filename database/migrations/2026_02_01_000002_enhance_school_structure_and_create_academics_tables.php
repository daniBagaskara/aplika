<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('schools') && ! Schema::hasColumn('schools', 'require_paid_for_exam_card')) {
            Schema::table('schools', function (Blueprint $table) {
                $table->boolean('require_paid_for_exam_card')->default(false)->after('active_academic_year');
            });
        }

        if (! Schema::hasTable('class_categories')) {
            Schema::create('class_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->string('name', 80);
                $table->string('group_type', 30)->default('program'); // program, jurusan, unggulan, rombel
                $table->string('description', 200)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['school_id', 'name']);
            });
        }

        if (Schema::hasTable('teachers') && ! Schema::hasColumn('teachers', 'user_id')) {
            Schema::table('teachers', function (Blueprint $table) {
                $table->foreignId('user_id')
                    ->nullable()
                    ->unique()
                    ->after('school_id')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('academic_classes')) {
            Schema::table('academic_classes', function (Blueprint $table) {
                if (! Schema::hasColumn('academic_classes', 'cohort_year')) {
                    $table->string('cohort_year', 10)->nullable()->index()->after('level');
                }
                if (! Schema::hasColumn('academic_classes', 'category')) {
                    $table->string('category', 80)->nullable()->after('cohort_year');
                }
                if (! Schema::hasColumn('academic_classes', 'class_category_id')) {
                    $table->foreignId('class_category_id')
                        ->nullable()
                        ->after('category')
                        ->constrained('class_categories')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('academic_classes', 'homeroom_teacher_id')) {
                    $table->foreignId('homeroom_teacher_id')
                        ->nullable()
                        ->after('class_category_id')
                        ->constrained('teachers')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('academic_classes', 'capacity')) {
                    $table->unsignedSmallInteger('capacity')->nullable()->after('homeroom_teacher_id');
                }
            });
        }

        if (Schema::hasTable('students')) {
            Schema::table('students', function (Blueprint $table) {
                if (! Schema::hasColumn('students', 'user_id')) {
                    $table->foreignId('user_id')
                        ->nullable()
                        ->unique()
                        ->after('school_id')
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('students', 'cohort_year')) {
                    $table->string('cohort_year', 10)->nullable()->index()->after('class_id');
                }
                if (! Schema::hasColumn('students', 'exam_number')) {
                    $table->string('exam_number', 40)->nullable()->after('nisn');
                }
            });
        }

        if (! Schema::hasTable('academic_terms')) {
            Schema::create('academic_terms', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->string('academic_year', 20);
                $table->string('semester', 10); // ganjil, genap
                $table->string('label', 60);
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->boolean('is_active')->default(false);
                $table->timestamps();

                $table->unique(['school_id', 'academic_year', 'semester']);
                $table->index(['school_id', 'is_active']);
            });
        }

        if (! Schema::hasTable('subjects')) {
            Schema::create('subjects', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('unit_id')->nullable()->constrained('school_units')->nullOnDelete();
                $table->string('code', 30);
                $table->string('name', 120);
                $table->string('category', 30)->default('wajib'); // wajib, muatan_lokal, peminatan, ekskul
                $table->decimal('kkm', 5, 2)->default(75.00);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['school_id', 'code']);
                $table->index(['school_id', 'category']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('academic_terms');

        if (Schema::hasTable('students')) {
            Schema::table('students', function (Blueprint $table) {
                if (Schema::hasColumn('students', 'user_id')) {
                    $table->dropConstrainedForeignId('user_id');
                }
                foreach (['cohort_year', 'exam_number'] as $col) {
                    if (Schema::hasColumn('students', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('academic_classes')) {
            Schema::table('academic_classes', function (Blueprint $table) {
                foreach (['class_category_id', 'homeroom_teacher_id'] as $fk) {
                    if (Schema::hasColumn('academic_classes', $fk)) {
                        $table->dropConstrainedForeignId($fk);
                    }
                }
                foreach (['cohort_year', 'category', 'capacity'] as $col) {
                    if (Schema::hasColumn('academic_classes', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('teachers') && Schema::hasColumn('teachers', 'user_id')) {
            Schema::table('teachers', function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }

        Schema::dropIfExists('class_categories');

        if (Schema::hasTable('schools') && Schema::hasColumn('schools', 'require_paid_for_exam_card')) {
            Schema::table('schools', function (Blueprint $table) {
                $table->dropColumn('require_paid_for_exam_card');
            });
        }
    }
};
