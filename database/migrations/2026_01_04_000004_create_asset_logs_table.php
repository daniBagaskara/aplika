<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('asset_logs')) {
            return;
        }

        Schema::create('asset_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->string('log_type', 30);
            $table->date('log_date');
            $table->string('from_location', 120)->nullable();
            $table->string('to_location', 120)->nullable();
            $table->decimal('cost', 12, 2)->default(0);
            $table->string('performed_by', 120)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'asset_id', 'log_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_logs');
    }
};
