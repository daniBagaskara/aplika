<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('schools')) {
            Schema::table('schools', function (Blueprint $table) {
                if (! Schema::hasColumn('schools', 'parent_institution')) {
                    $table->string('parent_institution', 180)->nullable()->after('logo_path');
                }
                if (! Schema::hasColumn('schools', 'logo_secondary_path')) {
                    $table->string('logo_secondary_path', 255)->nullable()->after('parent_institution');
                }
                if (! Schema::hasColumn('schools', 'accreditation')) {
                    $table->string('accreditation', 60)->nullable()->after('letterhead_subtitle');
                }
                if (! Schema::hasColumn('schools', 'nss')) {
                    $table->string('nss', 50)->nullable()->after('accreditation');
                }
                if (! Schema::hasColumn('schools', 'website')) {
                    $table->string('website', 150)->nullable()->after('email');
                }
                if (! Schema::hasColumn('schools', 'city')) {
                    $table->string('city', 100)->nullable()->after('address');
                }
                if (! Schema::hasColumn('schools', 'signature_path')) {
                    $table->string('signature_path', 255)->nullable()->after('signatory_nip');
                }
                if (! Schema::hasColumn('schools', 'stamp_path')) {
                    $table->string('stamp_path', 255)->nullable()->after('signature_path');
                }
            });
        }

        if (Schema::hasTable('letters')) {
            Schema::table('letters', function (Blueprint $table) {
                if (! Schema::hasColumn('letters', 'layout_type')) {
                    $table->string('layout_type', 20)->default('official')->after('letter_type');
                }
                if (! Schema::hasColumn('letters', 'paper_size')) {
                    $table->string('paper_size', 10)->default('A4')->after('layout_type');
                }
                if (! Schema::hasColumn('letters', 'attachment_label')) {
                    $table->string('attachment_label', 120)->nullable()->after('subject');
                }
                if (! Schema::hasColumn('letters', 'purpose')) {
                    $table->text('purpose')->nullable()->after('body_or_file');
                }
                if (! Schema::hasColumn('letters', 'academic_year')) {
                    $table->string('academic_year', 25)->nullable()->after('purpose');
                }
                if (! Schema::hasColumn('letters', 'semester')) {
                    $table->string('semester', 20)->nullable()->after('academic_year');
                }
                if (! Schema::hasColumn('letters', 'signatory_nip')) {
                    $table->string('signatory_nip', 50)->nullable()->after('signatory_title');
                }
                if (! Schema::hasColumn('letters', 'show_photo_box')) {
                    $table->boolean('show_photo_box')->default(false)->after('signatory_nip');
                }
                if (! Schema::hasColumn('letters', 'show_digital_signature')) {
                    $table->boolean('show_digital_signature')->default(true)->after('show_photo_box');
                }
                if (! Schema::hasColumn('letters', 'show_cc')) {
                    $table->boolean('show_cc')->default(false)->after('show_digital_signature');
                }
                if (! Schema::hasColumn('letters', 'cc_text')) {
                    $table->text('cc_text')->nullable()->after('show_cc');
                }
                if (! Schema::hasColumn('letters', 'show_qr')) {
                    $table->boolean('show_qr')->default(false)->after('cc_text');
                }
                if (! Schema::hasColumn('letters', 'verification_code')) {
                    $table->string('verification_code', 40)->nullable()->unique()->after('show_qr');
                }
            });
        }

        if (Schema::hasTable('letter_templates')) {
            Schema::table('letter_templates', function (Blueprint $table) {
                if (! Schema::hasColumn('letter_templates', 'layout_type')) {
                    $table->string('layout_type', 20)->default('official')->after('default_subject');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('letter_templates') && Schema::hasColumn('letter_templates', 'layout_type')) {
            Schema::table('letter_templates', function (Blueprint $table) {
                $table->dropColumn('layout_type');
            });
        }

        if (Schema::hasTable('letters')) {
            $letterCols = [
                'layout_type',
                'paper_size',
                'attachment_label',
                'purpose',
                'academic_year',
                'semester',
                'signatory_nip',
                'show_photo_box',
                'show_digital_signature',
                'show_cc',
                'cc_text',
                'show_qr',
                'verification_code',
            ];
            Schema::table('letters', function (Blueprint $table) use ($letterCols) {
                $existing = array_values(array_filter($letterCols, fn (string $c) => Schema::hasColumn('letters', $c)));
                if ($existing !== []) {
                    if (in_array('verification_code', $existing, true)) {
                        $table->dropUnique(['verification_code']);
                    }
                    $table->dropColumn($existing);
                }
            });
        }

        if (Schema::hasTable('schools')) {
            $schoolCols = [
                'parent_institution',
                'logo_secondary_path',
                'accreditation',
                'nss',
                'website',
                'city',
                'signature_path',
                'stamp_path',
            ];
            Schema::table('schools', function (Blueprint $table) use ($schoolCols) {
                $existing = array_values(array_filter($schoolCols, fn (string $c) => Schema::hasColumn('schools', $c)));
                if ($existing !== []) {
                    $table->dropColumn($existing);
                }
            });
        }
    }
};
