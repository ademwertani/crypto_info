<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platforms', function (Blueprint $table) {
            // Null = not shown in the coin-detail-page "Want to buy X?" CTA
            // at all. Lower number = shown first. Editable live in Filament
            // — this is the whole A/B-testability mechanism: reordering or
            // swapping which exchanges are featured needs no deploy, just
            // an admin edit (see AffiliateExchangeService's short cache).
            $table->unsignedInteger('coin_cta_priority')->nullable()->after('affiliate_url');

            // Coarse "does this platform plausibly list this coin" heuristic
            // — we have no live per-exchange listing feed, so a market-cap
            // rank ceiling plus an explicit denylist is the practical
            // approximation (mirrors how fee_summary is a human-maintained
            // placeholder, not a live API value). Null = no rank ceiling.
            $table->unsignedInteger('max_coin_rank')->nullable()->after('coin_cta_priority');
            $table->json('excluded_coin_slugs')->nullable()->after('max_coin_rank');

            $table->index('coin_cta_priority');
        });
    }

    public function down(): void
    {
        Schema::table('platforms', function (Blueprint $table) {
            $table->dropIndex(['coin_cta_priority']);
            $table->dropColumn(['coin_cta_priority', 'max_coin_rank', 'excluded_coin_slugs']);
        });
    }
};
