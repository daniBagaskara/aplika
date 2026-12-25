<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('plans') && ! Schema::hasColumn('plans', 'max_student_accounts')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->unsignedInteger('max_student_accounts')
                    ->nullable()
                    ->default(0)
                    ->after('max_users');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('plans') && Schema::hasColumn('plans', 'max_student_accounts')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->dropColumn('max_student_accounts');
            });
        }
    }
};
