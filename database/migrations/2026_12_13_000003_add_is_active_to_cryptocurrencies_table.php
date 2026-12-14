<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cryptocurrencies', function (Blueprint $table) {
            // False once a coin leaves CoinGecko's top 250. Its row and its
            // page stay, but its last price and rank are frozen, so listing
            // it next to live coins put months-old values at the top of the
            // gainers and gave two coins the same rank.
            $table->boolean('is_active')->default(true)->after('market_cap_rank');

            // decimal(10,4) stops at 999,999.9999 %. A micro-cap can jump
            // past that, and one such coin made the whole sync fail. Same
            // widening the ATH/ATL columns already got.
            $table->decimal('price_change_percentage_1h_in_currency', 20, 4)->nullable()->change();
            $table->decimal('price_change_percentage_24h_in_currency', 20, 4)->nullable()->change();
            $table->decimal('price_change_percentage_7d_in_currency', 20, 4)->nullable()->change();
        });

        $lastSync = DB::table('cryptocurrencies')->max('updated_at');

        if ($lastSync) {
            DB::table('cryptocurrencies')
                ->where('updated_at', '<', date('Y-m-d H:i:s', strtotime($lastSync.' -1 day')))
                ->update(['is_active' => false]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cryptocurrencies', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        // The percentage columns stay wide: shrinking them would reject the
        // values stored since.
    }
};
