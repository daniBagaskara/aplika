<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ppdb_applicants')) {
            Schema::table('ppdb_applicants', function (Blueprint $table) {
                if (! Schema::hasColumn('ppdb_applicants', 'nisn')) {
                    $table->string('nisn', 20)->nullable()->after('full_name');
                }
                if (! Schema::hasColumn('ppdb_applicants', 'nik')) {
                    $table->string('nik', 25)->nullable()->after('nisn');
                }
                if (! Schema::hasColumn('ppdb_applicants', 'birth_place')) {
                    $table->string('birth_place', 100)->nullable()->after('nik');
                }
                if (! Schema::hasColumn('ppdb_applicants', 'religion')) {
                    $table->string('religion', 30)->nullable()->after('gender');
                }
                if (! Schema::hasColumn('ppdb_applicants', 'origin_school')) {
                    $table->string('origin_school', 150)->nullable()->after('religion');
                }
                if (! Schema::hasColumn('ppdb_applicants', 'father_name')) {
                    $table->string('father_name', 150)->nullable()->after('origin_school');
                }
                if (! Schema::hasColumn('ppdb_applicants', 'mother_name')) {
                    $table->string('mother_name', 150)->nullable()->after('father_name');
                }
                if (! Schema::hasColumn('ppdb_applicants', 'parent_email')) {
                    $table->string('parent_email', 150)->nullable()->after('parent_phone');
                }
                if (! Schema::hasColumn('ppdb_applicants', 'parent_occupation')) {
                    $table->string('parent_occupation', 100)->nullable()->after('parent_email');
                }
                if (! Schema::hasColumn('ppdb_applicants', 'document_note')) {
                    $table->text('document_note')->nullable()->after('document_status');
                }
            });
        }

        if (! Schema::hasTable('ppdb_documents')) {
            Schema::create('ppdb_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('ppdb_applicant_id')->constrained('ppdb_applicants')->cascadeOnDelete();
                $table->string('document_type', 40);
                $table->string('original_name', 255);
                $table->string('file_path', 255);
                $table->string('mime_type', 100)->nullable();
                $table->unsignedInteger('file_size')->default(0);
                $table->string('status', 20)->default('pending'); // pending, verified, revision
                $table->string('note', 255)->nullable();
                $table->timestamps();

                $table->unique(['ppdb_applicant_id', 'document_type']);
                $table->index(['school_id', 'document_type']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_documents');

        if (Schema::hasTable('ppdb_applicants')) {
            $cols = [
                'nisn',
                'nik',
                'birth_place',
                'religion',
                'origin_school',
                'father_name',
                'mother_name',
                'parent_email',
                'parent_occupation',
                'document_note',
            ];
            Schema::table('ppdb_applicants', function (Blueprint $table) use ($cols) {
                $existing = array_values(array_filter($cols, fn (string $c) => Schema::hasColumn('ppdb_applicants', $c)));
                if ($existing !== []) {
                    $table->dropColumn($existing);
                }
            });
        }
    }
};
