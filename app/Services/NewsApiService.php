<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use SimpleXMLElement;
use Throwable;

/** Reads the publishers' RSS feeds listed in config/news.php. Saves nothing — see NewsImportService. */
class NewsApiService
{
    private const TIMEOUT_SECONDS = 15;

    // How long to leave a feed alone after it answered "too many requests"
    // without saying when to come back.
    private const DEFAULT_PAUSE_SECONDS = 900;

    /**
     * Everything the feeds currently hold, newest first. One feed being
     * down never hides the other.
     *
     * @return array{items: array<int, array<string, mixed>>, errors: array<string, string>}
     */
    public function fetch(): array
    {
        $items = [];
        $errors = [];

        foreach ((array) config('news.feeds') as $source => $url) {
            $integration = Str::slug($source);

            try {
                $items = [...$items, ...$this->parseRss($this->download($source, $url), $source)];
                IntegrationMonitor::success($integration);
            } catch (Throwable $e) {
                $errors[$source] = IntegrationMonitor::redact($e->getMessage());
                IntegrationMonitor::failure($integration, $e->getMessage());
            }
        }

        usort($items, fn (array $a, array $b): int => $b['published_at'] <=> $a['published_at']);

        return ['items' => $items, 'errors' => $errors];
    }

    private function download(string $source, string $url): string
    {
        $pausedUntil = Cache::get($this->pauseKey($url));

        if ($pausedUntil !== null && $pausedUntil > now()->timestamp) {
            throw new \RuntimeException('Paused until '.Carbon::createFromTimestamp($pausedUntil)->format('H:i').' UTC because it asked for fewer requests.');
        }

        try {
            return Http::timeout(self::TIMEOUT_SECONDS)
                ->connectTimeout(10)
                // Once more for a dropped connection or a server error. Never
                // for a 429: asking again at once only makes it last longer.
                ->retry(2, 2000, fn (Throwable $e): bool => $e instanceof ConnectionException
                    || ($e instanceof RequestException && $e->response->status() >= 500))
                ->get($url)
                ->throw()
                ->body();
        } catch (RequestException $e) {
            $status = $e->response->status();

            if ($status === 429) {
                $wait = $e->response->header('retry-after');
                $seconds = is_numeric($wait) ? min((int) $wait, 6 * 3600) : self::DEFAULT_PAUSE_SECONDS;
                Cache::put($this->pauseKey($url), now()->timestamp + $seconds, $seconds);
            }

            throw new \RuntimeException("The {$source} feed answered {$status}.", previous: $e);
        }
    }

    private function pauseKey(string $url): string
    {
        return 'news_feed_paused:'.sha1($url);
    }

    /** @return array<int, array<string, mixed>> */
    private function parseRss(string $xml, string $source): array
    {
        $previous = libxml_use_internal_errors(true);
        $feed = simplexml_load_string($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        // Publishers sometimes serve a web page in place of their feed, with
        // a 200 status. That has to count as a failure: an empty result
        // would look like a quiet news day.
        if ($feed === false || ! isset($feed->channel)) {
            throw new \RuntimeException("The {$source} feed didn't return RSS.");
        }

        $items = [];

        foreach ($feed->channel->item as $item) {
            $title = $this->plainText((string) $item->title);
            $url = $this->link($item);

            if ($title === '' || $url === null) {
                continue;
            }

            $summary = $this->plainText((string) $item->description);

            $items[] = [
                'title' => Str::limit($title, 191, ''),
                'slug' => $this->slug($title, $url),
                'summary' => $summary !== '' ? Str::limit($summary, 500, '…', preserveWords: true) : null,
                'url' => $url,
                'source' => $source,
                'image_url' => null,
                'coin_slugs' => null,
                'sentiment' => 'neutral',
                'published_at' => $this->publishedAt((string) $item->pubDate),
            ];
        }

        return $items;
    }

    /** Feeds mix HTML and entities into text fields. */
    private function plainText(string $value): string
    {
        $text = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return Str::squish(mb_scrub($text, 'UTF-8'));
    }

    /** Only web links: this ends up in an href on a public page. */
    private function link(SimpleXMLElement $item): ?string
    {
        foreach ([(string) $item->link, (string) $item->guid] as $url) {
            $url = trim($url);

            if (filter_var($url, FILTER_VALIDATE_URL) && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
                return $url;
            }
        }

        return null;
    }

    private function slug(string $title, string $url): string
    {
        $slug = Str::slug($title);

        return $slug === '' || strlen($slug) > 191
            ? ltrim(substr($slug, 0, 180).'-'.substr(md5($url), 0, 8), '-')
            : $slug;
    }

    private function publishedAt(string $date): string
    {
        try {
            $published = filled($date) ? Carbon::parse($date)->setTimezone(config('app.timezone')) : now();
        } catch (Throwable) {
            $published = now();
        }

        // A publisher's clock running ahead would keep the item off the
        // site until then: every public query asks for published_at <= now.
        return $published->min(now())->toDateTimeString();
    }
}
