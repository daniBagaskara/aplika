<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('opportunities')) {
            Schema::create('opportunities', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->nullable()->constrained('schools')->cascadeOnDelete();
                $table->boolean('is_global')->default(false)->index();
                $table->string('type', 20); // competition, scholarship
                $table->string('title', 180);
                $table->string('organizer', 150)->nullable();
                $table->string('level', 30)->default('nasional'); // sekolah, kota, provinsi, nasional, internasional
                $table->string('target_levels', 120)->nullable(); // e.g. "Kelas 10-12 / Angkatan 2026"
                $table->date('deadline_date')->nullable()->index();
                $table->string('registration_url', 500)->nullable();
                $table->string('poster_path', 255)->nullable();
                $table->text('summary')->nullable();
                $table->string('status', 20)->default('published')->index(); // draft, published, closed
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['school_id', 'type', 'status']);
            });
        }

        if (! Schema::hasTable('opportunity_bookmarks')) {
            Schema::create('opportunity_bookmarks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('opportunity_id')->constrained('opportunities')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->timestamp('created_at')->nullable();

                $table->unique(['opportunity_id', 'student_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('opportunity_bookmarks');
        Schema::dropIfExists('opportunities');
    }
};
