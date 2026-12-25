<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('assets')) {
            return;
        }

        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('asset_code', 50);
            $table->string('name', 150);
            $table->string('category', 80)->nullable();
            $table->string('location', 120);
            $table->string('condition', 20)->default('good');
            $table->unsignedInteger('quantity')->default(1);
            $table->string('person_in_charge', 120)->nullable();
            $table->date('acquired_at')->nullable();
            $table->decimal('acquisition_cost', 14, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'asset_code']);
            $table->index(['school_id', 'condition']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
