<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** State for parents; a separate street, city and postcode for each child (children.state already exists). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('state', 30)->nullable());
        Schema::table('children', function (Blueprint $t) {
            $t->string('street', 150)->nullable();
            $t->string('city', 80)->nullable();
            $t->string('postcode', 5)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('state'));
        Schema::table('children', fn (Blueprint $t) => $t->dropColumn(['street', 'city', 'postcode']));
    }
};
