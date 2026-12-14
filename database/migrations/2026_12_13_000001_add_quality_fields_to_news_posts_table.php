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
        Schema::table('news_posts', function (Blueprint $table) {
            // null = written by hand, nothing to check. The other values are
            // the QUALITY_* constants on App\Models\NewsPost. quality_issues
            // lists, in plain sentences, why a draft was held back.
            $table->string('quality_status', 20)->nullable()->after('status')->index();
            $table->json('quality_issues')->nullable()->after('quality_status');

            // Same identity rule as news.url_hash, so one story can never
            // become two posts because its link came with other tracking
            // parameters.
            $table->char('source_url_hash', 40)->nullable()->after('source_url');
        });

        $seen = [];

        foreach (DB::table('news_posts')->whereNotNull('source_url')->orderBy('id')->get(['id', 'source_url']) as $post) {
            $hash = $this->hash($post->source_url);

            if (isset($seen[$hash])) {
                continue;
            }

            $seen[$hash] = true;
            DB::table('news_posts')->where('id', $post->id)->update(['source_url_hash' => $hash]);
        }

        Schema::table('news_posts', function (Blueprint $table) {
            $table->unique('source_url_hash');

            // The unique index moves from the raw URL to the hash: on
            // utf8mb4 a unique varchar can't go past 768 characters, and
            // varchar(191) rejected real links. Conditional because down()
            // doesn't bring it back (see there).
            if (Schema::hasIndex('news_posts', ['source_url'], 'unique')) {
                $table->dropUnique(['source_url']);
            }
        });

        Schema::table('news_posts', function (Blueprint $table) {
            $table->string('source_url', 2048)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('news_posts', function (Blueprint $table) {
            $table->dropUnique(['source_url_hash']);
            $table->dropIndex(['quality_status']);
            $table->dropColumn(['quality_status', 'quality_issues', 'source_url_hash']);
        });

        // `source_url` stays wide and without its old unique index: both
        // would fail on links longer than 191 characters.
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
