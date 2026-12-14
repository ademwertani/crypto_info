<?php

namespace App\Services;

use App\Models\News;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Stores new RSS items in the `news` table, each story once. Used by
 * app:fetch-news every 30 minutes and by news:generate just before writing,
 * so both always agree on what is new.
 */
class NewsImportService
{
    public function __construct(private NewsApiService $feeds) {}

    /**
     * @return array{new: Collection<int, News>, known: int, failed: int, feed_errors: array<string, string>}
     */
    public function import(): array
    {
        ['items' => $items, 'errors' => $errors] = $this->feeds->fetch();

        $new = new Collection;
        $failed = 0;

        foreach ($this->unknown($items) as $item) {
            // One row the database refuses must not cost the rest of the
            // feed: that is how long links used to stop the whole import.
            try {
                $new->push(News::create($item));
            } catch (UniqueConstraintViolationException) {
                // The other command imported it a moment ago.
            } catch (QueryException $e) {
                $failed++;
                Log::error('News import: one item could not be saved.', ['url' => $item['url'], 'error' => $e->getMessage()]);
            }
        }

        return [
            'new' => $new,
            'known' => count($items) - $new->count() - $failed,
            'failed' => $failed,
            'feed_errors' => $errors,
        ];
    }

    /**
     * What of these items isn't in the database yet. A story is known by its
     * link; the headline counts too, because the same text under another
     * link is a republication.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    public function unknown(array $items): array
    {
        $items = collect($items)
            ->map(fn (array $item): array => [...$item, 'url_hash' => News::hashUrl($item['url'])])
            ->unique('url_hash')
            ->unique('slug');

        $knownHashes = News::whereIn('url_hash', $items->pluck('url_hash'))->pluck('url_hash')->flip();
        $knownSlugs = News::whereIn('slug', $items->pluck('slug'))->pluck('slug')->flip();

        return $items
            ->reject(fn (array $item): bool => $knownHashes->has($item['url_hash']) || $knownSlugs->has($item['slug']))
            ->values()
            ->all();
    }
}
