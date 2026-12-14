<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('locale', 5)->default('en');
            $table->enum('status', ['pending', 'confirmed', 'unsubscribed'])->default('pending');
            // Nulled out once confirmed — a spent token has no further use and
            // shrinks the window a leaked link stays valid for.
            $table->string('confirm_token', 64)->nullable()->unique();
            // Permanent: reused for both the unsubscribe link and the
            // preferences link in every email footer.
            $table->string('unsubscribe_token', 64)->unique();
            $table->string('source')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('ip')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscribers');
    }
};
