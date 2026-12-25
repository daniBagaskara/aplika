<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('school_units')) {
            Schema::create('school_units', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->string('code', 30);
                $table->string('name', 120);
                $table->string('level', 40);
                $table->string('head_name', 150)->nullable();
                $table->text('address')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['school_id', 'code']);
            });
        }

        foreach (['academic_classes', 'students', 'assets'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'unit_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreignId('unit_id')
                        ->nullable()
                        ->after('school_id')
                        ->constrained('school_units')
                        ->nullOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['assets', 'students', 'academic_classes'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'unit_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('unit_id');
                });
            }
        }

        Schema::dropIfExists('school_units');
    }
};
