<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('schools')) {
            return;
        }

        Schema::table('schools', function (Blueprint $table) {
            if (! Schema::hasColumn('schools', 'letterhead_title')) {
                $table->string('letterhead_title', 180)->nullable()->after('logo_path');
            }
            if (! Schema::hasColumn('schools', 'letterhead_subtitle')) {
                $table->string('letterhead_subtitle', 255)->nullable()->after('letterhead_title');
            }
            if (! Schema::hasColumn('schools', 'letter_number_format')) {
                $table->string('letter_number_format', 100)->default('{seq}/SK/{month_roman}/{year}')->after('letterhead_subtitle');
            }
            if (! Schema::hasColumn('schools', 'signatory_name')) {
                $table->string('signatory_name', 150)->nullable()->after('letter_number_format');
            }
            if (! Schema::hasColumn('schools', 'signatory_title')) {
                $table->string('signatory_title', 100)->default('Kepala Sekolah')->after('signatory_name');
            }
            if (! Schema::hasColumn('schools', 'signatory_nip')) {
                $table->string('signatory_nip', 50)->nullable()->after('signatory_title');
            }
            if (! Schema::hasColumn('schools', 'ppdb_open')) {
                $table->boolean('ppdb_open')->default(true)->after('signatory_nip');
            }
            if (! Schema::hasColumn('schools', 'ppdb_wave_label')) {
                $table->string('ppdb_wave_label', 100)->default('Gelombang Umum')->after('ppdb_open');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('schools')) {
            return;
        }

        $columns = [
            'letterhead_title',
            'letterhead_subtitle',
            'letter_number_format',
            'signatory_name',
            'signatory_title',
            'signatory_nip',
            'ppdb_open',
            'ppdb_wave_label',
        ];

        Schema::table('schools', function (Blueprint $table) use ($columns) {
            $existing = array_values(array_filter($columns, fn (string $col) => Schema::hasColumn('schools', $col)));
            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};
