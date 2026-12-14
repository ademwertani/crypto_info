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
        Schema::table('news', function (Blueprint $table) {
            // Was varchar(191). CoinTelegraph links carry ~90 characters of
            // utm_* tracking, so a long one was rejected by MySQL ("Data too
            // long for column 'url'") and aborted the whole import run —
            // 292 runs on the live server before this was widened.
            $table->string('url', 2048)->change();

            // sha1 of the normalised URL (see News::hashUrl) — what actually
            // identifies a story. The slug can't: publishers edit headlines
            // after publishing, and each edit imported the same story again.
            $table->char('url_hash', 40)->nullable()->unique()->after('url');

            // Where the item stands between the feed and /news — see the
            // STATUS_* constants on App\Models\News.
            $table->string('status', 20)->default('pending')->after('sentiment');
            $table->string('status_reason', 500)->nullable()->after('status');
            $table->unsignedTinyInteger('attempts')->default(0)->after('status_reason');
            $table->timestamp('processed_at')->nullable()->after('attempts');

            // The article written from this item, published or still a draft.
            $table->foreignId('news_post_id')->nullable()->after('processed_at')
                ->constrained('news_posts')->nullOnDelete();

            $table->index(['status', 'published_at']);
        });

        $this->backfill();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('news', function (Blueprint $table) {
            $table->dropForeign(['news_post_id']);
            $table->dropIndex(['status', 'published_at']);
            $table->dropUnique(['url_hash']);
            $table->dropColumn(['url_hash', 'status', 'status_reason', 'attempts', 'processed_at', 'news_post_id']);
        });

        // `url` stays wide: shrinking it back would truncate real links.
    }

    /**
     * Every row imported so far predates the status column. Without this,
     * the first news:generate run after deploying would treat months of old
     * headlines as work still to do.
     */
    private function backfill(): void
    {
        $postIds = [];

        foreach (DB::table('news_posts')->whereNotNull('source_url')->orderBy('id')->get(['id', 'source_url']) as $post) {
            $postIds[$this->hash($post->source_url)] ??= $post->id;
        }

        $firstIds = [];
        $recent = now()->subDays(2)->toDateTimeString();

        DB::table('news')->select(['id', 'url', 'created_at'])->chunkById(500, function ($rows) use ($postIds, &$firstIds, $recent) {
            foreach ($rows as $row) {
                $hash = $this->hash($row->url);

                DB::table('news')->where('id', $row->id)->update(match (true) {
                    // Nothing is deleted: a repeated import just keeps a null
                    // hash, which the unique index allows any number of times.
                    isset($firstIds[$hash]) => [
                        'status' => 'skipped',
                        'status_reason' => "Same link as item #{$firstIds[$hash]}.",
                        'news_post_id' => $postIds[$hash] ?? null,
                    ],
                    isset($postIds[$hash]) => [
                        'url_hash' => $hash,
                        'status' => 'processed',
                        'news_post_id' => $postIds[$hash],
                    ],
                    $row->created_at < $recent => [
                        'url_hash' => $hash,
                        'status' => 'skipped',
                        'status_reason' => 'Imported before items were tracked, now too old to rewrite.',
                    ],
                    default => ['url_hash' => $hash],
                });

                $firstIds[$hash] ??= $row->id;
            }
        });
    }

    /** Copy of News::hashUrl() — a migration must keep working if the model changes later. */
    private function hash(string $url): string
    {
        $parts = parse_url(trim($url));

        if ($parts === false || empty($parts['host'])) {
            return sha1(trim($url));
        }

        parse_str($parts['query'] ?? '', $query);
        $query = array_filter(
            $query,
            fn (string|int $key) => ! preg_match('/^(utm_.+|fbclid|gclid|mc_cid|mc_eid)$/i', (string) $key),
            ARRAY_FILTER_USE_KEY
        );

        return sha1('https://'.strtolower($parts['host']).rtrim($parts['path'] ?? '', '/').($query ? '?'.http_build_query($query) : ''));
    }
};
