<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->index();
            $t->string('email')->unique();
            $t->string('phone', 12)->unique();
            $t->string('password');
            $t->enum('role', ['user', 'admin'])->default('user');
            $t->boolean('is_blocked')->default(false)->index();
            $t->string('blocked_reason')->nullable();
            $t->boolean('must_change_password')->default(false);
            $t->rememberToken();
            $t->timestamps();
            $t->index('created_at');
        });
        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
