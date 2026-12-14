<?php

namespace App\Services;

use App\Exceptions\GroqApiException;
use App\Exceptions\NewsPostGenerationException;
use App\Models\News;
use App\Models\NewsPost;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Turns one imported RSS item into an article on /news:
 *
 *   write → check → (rewrite once → check) → publish, or keep as a draft
 *
 * Nothing goes online unless both checks agree: AiContentChecker's rules and
 * NewsFactChecker's second model. Used by news:generate and by the buttons
 * on the RSS feed screen in /admin.
 */
class NewsPipelineService
{
    /** How far back an article can be about the same event. */
    private const SAME_EVENT_DAYS = 3;

    private const MAX_SIMILAR = 8;

    // Too common in our headlines to say anything about the event.
    private const COMMON_WORDS = [
        'about', 'after', 'amid', 'bitcoin', 'blockchain', 'coin', 'could', 'crypto', 'cryptocurrency', 'from', 'have', 'into', 'just', 'market',
        'markets', 'million', 'billion', 'more', 'over', 'price', 'prices', 'report', 'says', 'than', 'that', 'their', 'this', 'token', 'tokens',
        'trading', 'what', 'when', 'will', 'with', 'year',
    ];

    public function __construct(
        private NewsPostGeneratorService $writer,
        private AiContentChecker $rules,
        private NewsFactChecker $factChecker,
    ) {}

    /** @return Collection<int, News> Newest first. */
    public function waitingItems(): Collection
    {
        return News::query()
            ->where('status', News::STATUS_PENDING)
            ->where('created_at', '>=', $this->oldestAllowed())
            ->latest('published_at')
            ->get();
    }

    /** Items that waited too long stay on /news as headlines, but are no longer rewritten. */
    public function expireOldItems(): int
    {
        return News::query()
            ->where('status', News::STATUS_PENDING)
            ->where('created_at', '<', $this->oldestAllowed())
            ->update([
                'status' => News::STATUS_SKIPPED,
                'status_reason' => 'Waited more than '.config('news.max_age_hours').' hours, no longer news.',
            ]);
    }

    /** Why this item shouldn't become an article, or null when it can. */
    public function skipReason(News $item): ?string
    {
        foreach ((array) config('news.exclude_titles') as $pattern) {
            if (preg_match($pattern, $item->title)) {
                return 'Not a story of its own (round-up, price prediction or promotion).';
            }
        }

        if (mb_strlen((string) $item->summary) < (int) config('news.min_summary_length')) {
            return 'The feed gives too little information to write from.';
        }

        return null;
    }

    public function skip(News $item, string $reason): void
    {
        $item->update(['status' => News::STATUS_SKIPPED, 'status_reason' => $reason, 'processed_at' => now()]);
    }

    /** Counts a failed attempt; the item is tried again on the next run until none are left. */
    public function recordFailure(News $item, Throwable $e): void
    {
        $attempts = $item->attempts + 1;

        $item->update([
            'attempts' => $attempts,
            'status' => $attempts >= (int) config('news.max_attempts') ? News::STATUS_FAILED : News::STATUS_PENDING,
            'status_reason' => Str::limit(IntegrationMonitor::redact($e->getMessage()), 490),
        ]);
    }

    /**
     * @param  bool  $patient  Wait for Groq's quota (background runs) instead of failing.
     * @return News The same item, with its outcome: status, status_reason and post.
     *
     * @throws NewsPostGenerationException This item can't be written; the next one may.
     * @throws GroqApiException Groq itself is failing.
     */
    public function process(News $item, bool $patient = true): News
    {
        if ($existing = NewsPost::where('source_url_hash', $item->url_hash)->first()) {
            return $this->finish($item, News::STATUS_PROCESSED, null, $existing);
        }

        $source = [
            'title' => $item->title,
            'summary' => $item->summary,
            'url' => $item->url,
            'source' => $item->source,
        ];

        $similar = $this->similarPosts($item);
        $draft = $this->writer->generate($source, $patient);
        $review = $this->check($source, $draft, $similar, $patient);

        // Not while someone waits in /admin: two more calls would take long
        // and often hit the quota. They get the draft with its issues.
        if ($patient && $review['issues'] !== [] && $review['same_event_as'] === null) {
            $draft = $this->writer->revise($source, $draft, $review['issues'], $patient);
            $review = $this->check($source, $draft, $similar, $patient);
        }

        $duplicate = $review['same_event_as'] === null ? null : $similar->firstWhere('title', $review['same_event_as']);

        if ($duplicate !== null) {
            return $this->finish($item, News::STATUS_SKIPPED, "Same event as “{$duplicate->title}”.", $duplicate);
        }

        $passed = $review['issues'] === [];
        $publish = $passed && config('news.auto_publish');

        return DB::transaction(fn (): News => $this->finish($item, News::STATUS_PROCESSED, null, NewsPost::create([
            ...$draft,
            // title and slug are varchar(191). Headlines have stayed well
            // under that, but one that didn't would crash the batch.
            'title' => Str::limit($item->title, 191, ''),
            'status' => $publish ? 'published' : 'draft',
            'quality_status' => $publish ? NewsPost::QUALITY_PASSED : NewsPost::QUALITY_NEEDS_REVIEW,
            'quality_issues' => $passed ? null : $review['issues'],
            'published_at' => $item->published_at ?? now(),
            'source_url' => News::normalizeUrl($item->url),
            'source_name' => $item->source,
        ])));
    }

    /**
     * @param  array<string, mixed>  $source
     * @param  array<string, mixed>  $draft
     * @param  Collection<int, NewsPost>  $similar
     * @return array{issues: array<int, string>, same_event_as: ?string}
     */
    private function check(array $source, array $draft, Collection $similar, bool $patient): array
    {
        $issues = $this->rules->newsIssues($source, $draft);

        if (! config('news.ai_fact_check')) {
            return ['issues' => $issues, 'same_event_as' => null];
        }

        $review = $this->factChecker->review($source, $draft, $similar->pluck('title')->all(), $patient);

        return ['issues' => [...$issues, ...$review['issues']], 'same_event_as' => $review['same_event_as']];
    }

    /**
     * Two publishers often report one event under different headlines. The
     * fact checker decides whether it is the same; this only preselects
     * what is worth asking about.
     *
     * @return Collection<int, NewsPost>
     */
    private function similarPosts(News $item): Collection
    {
        $words = $this->significantWords($item->title);

        return NewsPost::query()
            ->where('published_at', '>=', ($item->published_at ?? now())->copy()->subDays(self::SAME_EVENT_DAYS))
            ->latest('published_at')
            ->limit(200)
            ->get(['id', 'title'])
            ->map(fn (NewsPost $post): array => ['post' => $post, 'shared' => count(array_intersect($words, $this->significantWords($post->title)))])
            ->filter(fn (array $row): bool => $row['shared'] >= 2)
            ->sortByDesc('shared')
            ->take(self::MAX_SIMILAR)
            ->pluck('post')
            ->values();
    }

    /** @return array<int, string> */
    private function significantWords(string $title): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(str_replace(['’s', "'s"], '', $title)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_diff(
            array_filter($words, fn (string $word): bool => mb_strlen($word) > 3 || preg_match('/\d/', $word)),
            self::COMMON_WORDS
        )));
    }

    private function finish(News $item, string $status, ?string $reason, ?NewsPost $post): News
    {
        $item->update([
            'status' => $status,
            'status_reason' => $reason,
            'processed_at' => now(),
            'news_post_id' => $post?->id,
        ]);

        return $item->setRelation('post', $post);
    }

    private function oldestAllowed(): \DateTimeInterface
    {
        return now()->subHours((int) config('news.max_age_hours'));
    }
}
