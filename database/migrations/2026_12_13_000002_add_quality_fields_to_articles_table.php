<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            // Same meaning as on news_posts. Null for every article written
            // by hand or generated before this existed.
            $table->string('quality_status', 20)->nullable()->after('status')->index();
            $table->json('quality_issues')->nullable()->after('quality_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropIndex(['quality_status']);
            $table->dropColumn(['quality_status', 'quality_issues']);
        });
    }
};
