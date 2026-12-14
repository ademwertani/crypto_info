<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Public-visitor accounts (registration/login), fully separate from the
 * admin `users` table Filament authenticates against — see config/auth.php
 * 'member' guard and App\Models\Member.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('locale', 5)->default('en');
            // Extension point for "Sign in with Google" — nullable/unique so
            // it stays unused (and unenforced) until Socialite is actually
            // wired up. Not read or written anywhere yet.
            $table->string('google_id')->nullable()->unique();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
