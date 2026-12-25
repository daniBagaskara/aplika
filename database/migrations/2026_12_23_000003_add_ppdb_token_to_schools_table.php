<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('schools', 'ppdb_token')) {
            Schema::table('schools', function (Blueprint $table): void {
                $table->string('ppdb_token', 64)->nullable()->unique()->after('ppdb_open');
            });
        }

        // Backfill all existing schools with unguessable public PPDB tokens
        $schools = DB::table('schools')->select('id', 'name', 'ppdb_token')->get();
        foreach ($schools as $school) {
            if (! empty($school->ppdb_token)) {
                continue;
            }

            $slug = Str::slug(Str::limit((string) $school->name, 20, '')) ?: 'sekolah';
            do {
                $token = $slug.'-'.Str::lower(Str::random(12));
                $exists = DB::table('schools')->where('ppdb_token', $token)->exists();
            } while ($exists);

            DB::table('schools')->where('id', $school->id)->update(['ppdb_token' => $token]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('schools', 'ppdb_token')) {
            Schema::table('schools', function (Blueprint $table): void {
                $table->dropUnique(['ppdb_token']);
                $table->dropColumn('ppdb_token');
            });
        }
    }
};
