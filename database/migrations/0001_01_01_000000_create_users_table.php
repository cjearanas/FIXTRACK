<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('role', 20);                       // Administrator, Student, Faculty, Staff
            $table->string('last_name', 50);
            $table->string('first_name', 50);
            $table->string('mi', 1)->default('');
            $table->string('email', 120)->unique();
            $table->string('school_id', 30)->unique();
            $table->string('department', 40)->default('');
            $table->string('contact', 20)->default('');
            $table->string('avatar')->nullable();
            $table->boolean('active')->default(true);
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        // The session store (SESSION_DRIVER=database is the Laravel default)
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
        Schema::dropIfExists('users');
        Schema::dropIfExists('sessions');
    }
};
