<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ppdb_applicants')) {
            return;
        }

        Schema::create('ppdb_applicants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('registration_code', 40);
            $table->string('full_name', 150);
            $table->date('birth_date')->nullable();
            $table->string('gender', 10);
            $table->string('parent_name', 150);
            $table->string('parent_phone', 30);
            $table->text('address')->nullable();
            $table->string('wave_or_track', 100)->default('Gelombang Umum');
            $table->string('document_status', 20)->default('pending');
            $table->string('payment_status', 20)->default('unpaid');
            $table->string('admission_status', 20)->default('pending');
            $table->foreignId('converted_student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'registration_code']);
            $table->index(['school_id', 'admission_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_applicants');
    }
};
