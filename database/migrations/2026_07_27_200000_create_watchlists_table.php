<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Deliberately `member_id` (not the spec's literal `user_id`) — this
 * belongs to the front-visitor `members` table/guard, never the admin
 * `users` table. Naming it `user_id` here would silently invite exactly
 * the guard confusion the auth work was built to avoid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('watchlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('crypto_id')->constrained('cryptocurrencies')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['member_id', 'crypto_id']);
            $table->index(['member_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('watchlists');
    }
};
