<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('letters')) {
            return;
        }

        Schema::create('letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('letter_type', 30)->default('template_based');
            $table->string('letter_number', 80);
            $table->date('letter_date');
            $table->string('subject', 200);
            $table->string('recipient_or_sender', 180);
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->longText('body_or_file')->nullable();
            $table->string('attachment_path', 255)->nullable();
            $table->string('template_key', 50)->nullable();
            $table->string('signatory_name', 150)->nullable();
            $table->string('signatory_title', 100)->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'letter_number']);
            $table->index(['school_id', 'letter_type', 'letter_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letters');
    }
};
