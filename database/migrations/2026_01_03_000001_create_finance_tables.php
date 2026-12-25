<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fee_types')) {
            Schema::create('fee_types', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('category', 30)->default('monthly');
                $table->decimal('default_amount', 12, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['school_id', 'name']);
            });
        }

        if (! Schema::hasTable('student_bills')) {
            Schema::create('student_bills', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('fee_type_id')->constrained('fee_types')->restrictOnDelete();
                $table->string('bill_number', 50);
                $table->unsignedTinyInteger('period_month')->nullable();
                $table->unsignedSmallInteger('period_year');
                $table->string('period_label', 60);
                $table->date('due_date')->nullable();
                $table->decimal('amount', 12, 2);
                $table->decimal('discount_amount', 12, 2)->default(0);
                $table->decimal('paid_amount', 12, 2)->default(0);
                $table->string('status', 20)->default('unpaid');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['school_id', 'bill_number']);
                $table->index(['school_id', 'status', 'period_year', 'period_month'], 'sb_school_status_period_idx');
            });
        }

        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('student_bill_id')->constrained('student_bills')->cascadeOnDelete();
                $table->string('receipt_number', 50);
                $table->date('payment_date');
                $table->decimal('amount', 12, 2);
                $table->string('payment_method', 30)->default('cash');
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['school_id', 'receipt_number']);
                $table->index(['school_id', 'payment_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('student_bills');
        Schema::dropIfExists('fee_types');
    }
};
