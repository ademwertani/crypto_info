<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('money_pages', function (Blueprint $table) {
            // Marks the single hub page of a cluster — see
            // App\Models\MoneyPage::booted() for the "only one pillar per
            // cluster+locale" invariant, enforced in app code rather than a
            // DB constraint so it stays portable between sqlite and mysql.
            $table->boolean('is_pillar')->default(false)->after('cluster');

            $table->index(['cluster', 'locale', 'is_pillar']);
        });
    }

    public function down(): void
    {
        Schema::table('money_pages', function (Blueprint $table) {
            $table->dropIndex(['cluster', 'locale', 'is_pillar']);
            $table->dropColumn('is_pillar');
        });
    }
};
