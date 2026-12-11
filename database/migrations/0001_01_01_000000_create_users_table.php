<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Replaces Laravel's default users migration.
 * `users` follows the User entity in Section 5.2.1.
 * `password_reset_tokens` and `sessions` are framework support tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->increments('userID');
            $table->string('PFName', 50)->nullable();              // parent first name (Pname = PFName + PLName)
            $table->string('PLName', 50)->nullable();              // parent last name
            $table->string('SFName', 50)->nullable();              // NGO staff first name (Sname = SFName + SLName)
            $table->string('SLName', 50)->nullable();              // NGO staff last name
            $table->string('staffNo', 10)->nullable()->unique();   // NGO staff only, e.g. S001
            $table->string('email', 150)->unique();
            $table->string('password', 255)->nullable();           // bcrypt hash; NULL for Google-only accounts
            $table->string('phoneNo', 15)->nullable();             // NULL for Google sign-ups
            $table->string('street', 150)->nullable();             // parent address, entered in View Profile
            $table->string('city', 80)->nullable();
            $table->string('postcode', 5)->nullable();
            $table->enum('role', ['PARENT', 'NGO_Staff'])->default('PARENT');
            $table->dateTime('accRegistrationDetails')->useCurrent();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
