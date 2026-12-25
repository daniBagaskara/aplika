<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ppdb_waves')) {
            Schema::create('ppdb_waves', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->string('name', 100);
                $table->string('track', 80)->default('Reguler');
                $table->unsignedInteger('quota')->default(50);
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['school_id', 'name']);
            });
        }

        if (Schema::hasTable('ppdb_applicants') && ! Schema::hasColumn('ppdb_applicants', 'ppdb_wave_id')) {
            Schema::table('ppdb_applicants', function (Blueprint $table) {
                $table->foreignId('ppdb_wave_id')
                    ->nullable()
                    ->after('wave_or_track')
                    ->constrained('ppdb_waves')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('student_bills') && ! Schema::hasColumn('student_bills', 'discount_note')) {
            Schema::table('student_bills', function (Blueprint $table) {
                $table->string('discount_note', 180)->nullable()->after('discount_amount');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('student_bills') && Schema::hasColumn('student_bills', 'discount_note')) {
            Schema::table('student_bills', function (Blueprint $table) {
                $table->dropColumn('discount_note');
            });
        }

        if (Schema::hasTable('ppdb_applicants') && Schema::hasColumn('ppdb_applicants', 'ppdb_wave_id')) {
            Schema::table('ppdb_applicants', function (Blueprint $table) {
                $table->dropConstrainedForeignId('ppdb_wave_id');
            });
        }

        Schema::dropIfExists('ppdb_waves');
    }
};
