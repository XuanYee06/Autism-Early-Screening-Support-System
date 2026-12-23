<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A real-life parent number (e.g. P2026-0003: "P", year of registration, running number)
 * shown instead of the internal userID. Existing parents get one too.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'parentNo')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('parentNo', 12)->nullable()->unique();
            });
        }

        foreach (DB::table('users')->where('role', 'PARENT')->whereNull('parentNo')->get(['userID', 'accRegistrationDetails']) as $u) {
            $year = $u->accRegistrationDetails ? substr((string) $u->accRegistrationDetails, 0, 4) : date('Y');
            DB::table('users')->where('userID', $u->userID)
                ->update(['parentNo' => sprintf('P%s-%04d', $year, $u->userID)]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['parentNo']);
            $table->dropColumn('parentNo');
        });
    }
};
