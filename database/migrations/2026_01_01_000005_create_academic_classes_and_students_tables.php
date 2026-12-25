<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('academic_classes')) {
            Schema::create('academic_classes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->string('name', 80);
                $table->string('level', 40);
                $table->string('academic_year', 20);
                $table->timestamps();

                $table->index(['school_id', 'academic_year']);
            });
        }

        if (! Schema::hasTable('students')) {
            Schema::create('students', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('class_id')->nullable()->constrained('academic_classes')->nullOnDelete();
                $table->string('nis', 40);
                $table->string('nisn', 30)->nullable();
                $table->string('full_name', 150);
                $table->string('gender', 10);
                $table->string('birth_place', 100)->nullable();
                $table->date('birth_date')->nullable();
                $table->string('parent_name', 150)->nullable();
                $table->string('parent_phone', 30)->nullable();
                $table->text('address')->nullable();
                $table->string('status', 20)->default('active');
                $table->timestamps();

                $table->unique(['school_id', 'nis']);
                $table->index(['school_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
        Schema::dropIfExists('academic_classes');
    }
};
