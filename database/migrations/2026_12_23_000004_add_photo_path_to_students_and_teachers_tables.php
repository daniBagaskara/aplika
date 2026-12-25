<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('students', 'photo_path')) {
            Schema::table('students', function (Blueprint $table): void {
                $table->string('photo_path', 255)->nullable()->after('address');
            });
        }

        if (! Schema::hasColumn('teachers', 'photo_path')) {
            Schema::table('teachers', function (Blueprint $table): void {
                $table->string('photo_path', 255)->nullable()->after('position');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('students', 'photo_path')) {
            Schema::table('students', function (Blueprint $table): void {
                $table->dropColumn('photo_path');
            });
        }

        if (Schema::hasColumn('teachers', 'photo_path')) {
            Schema::table('teachers', function (Blueprint $table): void {
                $table->dropColumn('photo_path');
            });
        }
    }
};
