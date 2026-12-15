<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the parent address columns to databases created before they were added
 * to the users migration (0001_01_01_000000). A fresh database already has them,
 * so each column is added only when it is missing. Without this check,
 * `migrate:fresh --seed` stopped here with "duplicate column name: street"
 * and the seeders (default picture cards, first NGO staff account) never ran.
 */
return new class extends Migration
{
    public function up(): void
    {
        $missing = array_values(array_filter(
            ['street', 'city', 'postcode'],
            fn (string $column) => ! Schema::hasColumn('users', $column)
        ));

        if ($missing === []) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($missing) {
            if (in_array('street', $missing, true)) {
                $table->string('street', 150)->nullable();
            }
            if (in_array('city', $missing, true)) {
                $table->string('city', 80)->nullable();
            }
            if (in_array('postcode', $missing, true)) {
                $table->string('postcode', 5)->nullable();
            }
        });
    }

    public function down(): void
    {
        // The columns belong to the users migration on a fresh database, so they
        // are left in place here; dropping them would break rollbacks.
    }
};
