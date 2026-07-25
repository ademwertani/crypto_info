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
        Schema::table('news_posts', function (Blueprint $table) {
            // Fixed small taxonomy (see NewsPost::CATEGORIES) — powers the
            // /news/archive filter and the card category badge. Nullable so
            // older hand-written posts keep working; NewsController falls
            // back to 'market' for display.
            $table->string('category')->nullable()->after('slug')->index();

            // Byline shown on cards/pages — AI-drafted posts never claim a
            // named human author (see NewsPostGeneratorService).
            $table->string('author_name')->nullable()->default('CryptoInfo Editorial Team')->after('category');

            // Deterministically matched against `cryptocurrencies.slug` from
            // the title/summary (see NewsPostGeneratorService::detectCoinSlugs)
            // — never LLM-invented, so it can't associate a coin the source
            // item didn't actually mention.
            $table->json('coin_slugs')->nullable()->after('content');

            // 2-4 short bullets restating facts already in `content` — safe
            // to auto-generate because it's a summary of given facts, not
            // new information (unlike `faq`, which stays editor-only below).
            $table->json('key_takeaways')->nullable()->after('content');

            // Editor-only: the generator never writes invented Q&A about a
            // live event onto this column (see NewsPostGeneratorService
            // docblock) — exposed in Filament for a human to fill in by hand.
            $table->json('faq')->nullable()->after('key_takeaways');

            $table->unsignedBigInteger('views_count')->default(0)->after('faq');
        });

        // Hard safety net against a duplicate publish if `news:generate` is
        // ever triggered twice concurrently outside the scheduler's
        // withoutOverlapping() guard (e.g. two manual runs) — the app-level
        // check in GenerateNewsPosts (`where('source_url', ...)->exists()`)
        // has a race window a unique index closes. Nullable-safe: MySQL
        // allows any number of NULLs under a unique index, so hand-written
        // posts (source_url = null) are unaffected.
        Schema::table('news_posts', function (Blueprint $table) {
            $table->unique('source_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('news_posts', function (Blueprint $table) {
            $table->dropUnique(['source_url']);
            $table->dropColumn(['category', 'author_name', 'coin_slugs', 'key_takeaways', 'faq', 'views_count']);
        });
    }
};
