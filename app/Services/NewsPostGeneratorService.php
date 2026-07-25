<?php

namespace App\Services;

use App\Exceptions\NewsPostGenerationException;
use App\Models\Cryptocurrency;
use App\Models\NewsPost;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Drafts a NewsPost from a real RSS item (see NewsApiService). Unlike
 * ArticleGeneratorService — which writes about evergreen, generic topics —
 * this deals with real, dated events, so the prompt is deliberately strict:
 * expand ONLY the facts given, never invent additional details, names,
 * figures or quotes. The original RSS title is never rewritten by the AI
 * (see GenerateNewsPosts) — only the body/excerpt/meta/category/takeaways
 * fields are generated. `coin_slugs` is intentionally NOT part of the LLM
 * output — see detectCoinSlugs() — so a post can never claim to be "about"
 * a coin the source material didn't actually name.
 */
class NewsPostGeneratorService
{
    private const MAX_TOKENS = 1536;

    private const TIMEOUT_SECONDS = 60;

    private const MAX_RETRIES = 3;

    // How many top-market-cap coins to check the title/summary against when
    // detecting coin_slugs — bounded so this stays one cheap cached query
    // per batch, not per item, and so an obscure ticker mentioned only in
    // passing doesn't get treated as the post's subject.
    private const COIN_DETECTION_POOL = 150;

    /**
     * @param  array{title: string, summary: ?string, url: string, source: ?string}  $item
     * @return array<string, mixed> Ready to spread into NewsPost::create().
     *
     * @throws NewsPostGenerationException
     */
    public function generate(array $item): array
    {
        $response = $this->callGroq(
            $this->buildSystemPrompt(),
            $this->buildUserPrompt($item),
        );

        $data = $this->parseResponse($response, $item['title']);

        return [
            'excerpt' => Str::limit((string) $data['excerpt'], 300, ''),
            'content' => (string) $data['content_html'],
            'category' => $this->sanitizeCategory($data['category'] ?? null),
            'key_takeaways' => $this->sanitizeStringList($data['key_takeaways'] ?? []),
            'coin_slugs' => $this->detectCoinSlugs($item['title'].' '.($item['summary'] ?? '')),
            'meta_title' => Str::limit((string) $data['meta_title'], 60, ''),
            // Column is varchar(191) — AppServiceProvider sets
            // Builder::defaultStringLength(191), so every plain string()
            // column here is 191, not Laravel's usual 255 default. The
            // prompt asks for 140-155 chars but that's not enforced by the
            // model, so hard-cap it here too (see the Tesla/CoinDesk
            // incident: a 235-char description crashed the whole batch with
            // a MySQL truncation error — the first fix used 255 and still
            // wasn't enough).
            'meta_description' => Str::limit((string) $data['meta_description'], 191, ''),
        ];
    }

    private function buildSystemPrompt(): string
    {
        $categories = implode(', ', NewsPost::CATEGORIES);

        return <<<PROMPT
You are a crypto news editor for CryptoInfo, a cryptocurrency market data website.

You will be given a title, a short summary and a source name for a real news
item that is already public. Your job is to expand it into a short, neutral
news post — you must NEVER invent facts, figures, quotes, names or events
beyond what is explicitly given below. If the provided summary is too thin to
expand meaningfully, write a SHORT post rather than inventing additional
detail to fill space.

Rules:
- Use ONLY the facts given in the user message. Do not speculate about
  causes, effects, or future outcomes beyond what is stated.
- Do not invent price figures, statistics, or named individuals not present
  in the source material.
- Neutral, factual, journalistic tone — no hype, no financial advice, no
  price predictions.
- 200 to 450 words. If (and only if) the facts support it, you may add one
  short paragraph of general, widely-known background context (e.g. what a
  named protocol/company does) to help an unfamiliar reader — never
  background that implies something new happened beyond what was given.
- Mention once, naturally, that this is based on reporting from the given
  source — do not cite any other source.
- Classify the story into exactly one of these categories: {$categories}.
- Write 2 to 4 "key_takeaways": short bullet sentences that restate facts
  ALREADY in your post — a takeaway must never introduce information the
  body doesn't already contain.

Output format — respond with ONLY a single valid JSON object. No markdown
code fences, no commentary before or after it. Exact shape:
{
  "meta_title": "string, under 60 characters",
  "meta_description": "string, 140-155 characters",
  "excerpt": "string, under 300 characters — a 1-2 sentence teaser",
  "content_html": "the full post body as HTML using <p> tags only",
  "category": "one of: {$categories}",
  "key_takeaways": ["short bullet restating a fact from the body", "..."]
}
PROMPT;
    }

    private function buildUserPrompt(array $item): string
    {
        $summary = $item['summary'] ?: 'No further summary provided by the source.';
        $source = $item['source'] ?: 'an external news source';

        return "Title: {$item['title']}\n".
            "Source: {$source}\n".
            "Source summary: {$summary}\n".
            "Source URL: {$item['url']}\n\n".
            'Respond with only the JSON object described in the system prompt.';
    }

    private function sanitizeCategory(mixed $category): string
    {
        $category = is_string($category) ? strtolower(trim($category)) : '';

        return in_array($category, NewsPost::CATEGORIES, true) ? $category : 'market';
    }

    /** @return array<int, string> */
    private function sanitizeStringList(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        return collect($items)
            ->map(fn ($item) => trim((string) $item))
            ->filter()
            ->take(4)
            ->values()
            ->all();
    }

    /**
     * Deterministic, non-LLM coin detection: whole-word, case-insensitive
     * match of a top-market-cap coin's name against the RSS item's own
     * title+summary. Never asks the model to decide this — an LLM
     * "related coins" field would be exactly the kind of unverifiable claim
     * the rest of this class is built to avoid.
     *
     * @return array<int, string>
     */
    private function detectCoinSlugs(string $text): array
    {
        $pool = Cache::remember('news_coin_detection_pool', 600, function () {
            return Cryptocurrency::query()
                ->whereNotNull('market_cap_rank')
                ->orderBy('market_cap_rank')
                ->limit(self::COIN_DETECTION_POOL)
                ->get(['slug', 'name'])
                ->map(fn ($coin) => ['slug' => $coin->slug, 'name' => $coin->name])
                ->all();
        });

        $matches = [];

        foreach ($pool as $coin) {
            $pattern = '/\b'.preg_quote((string) $coin['name'], '/').'\b/i';

            if (@preg_match($pattern, $text) === 1) {
                $matches[] = $coin['slug'];
            }
        }

        return array_slice($matches, 0, 5);
    }

    /**
     * @return array<string, mixed> Decoded Groq (OpenAI-compatible) chat completions response.
     *
     * @throws NewsPostGenerationException
     */
    private function callGroq(string $system, string $user): array
    {
        try {
            $response = Http::withToken((string) config('services.groq.api_key'))
                ->timeout(self::TIMEOUT_SECONDS)
                ->retry(
                    self::MAX_RETRIES,
                    fn (int $attempt) => min(1000 * (2 ** ($attempt - 1)), 8000),
                    function (\Throwable $exception) {
                        if ($exception instanceof ConnectionException) {
                            return true;
                        }

                        if ($exception instanceof RequestException) {
                            $status = $exception->response->status();

                            return $status === 429 || $status >= 500;
                        }

                        return false;
                    }
                )
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model' => config('services.groq.model'),
                    'max_tokens' => self::MAX_TOKENS,
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $user],
                    ],
                ]);

            $response->throw();

            return $response->json() ?? [];
        } catch (ConnectionException|RequestException $e) {
            Log::error('NewsPostGeneratorService: Groq API call failed', ['message' => $e->getMessage()]);

            throw new NewsPostGenerationException('Groq API call failed: '.$e->getMessage(), previous: $e);
        }
    }

    /**
     * @param  array<string, mixed>  $response
     * @return array<string, mixed>
     *
     * @throws NewsPostGenerationException
     */
    private function parseResponse(array $response, string $title): array
    {
        if (($response['choices'][0]['finish_reason'] ?? null) === 'length') {
            throw new NewsPostGenerationException("Groq response was truncated (max_tokens) for \"{$title}\".");
        }

        $text = $response['choices'][0]['message']['content'] ?? null;

        if (! is_string($text) || trim($text) === '') {
            throw new NewsPostGenerationException("Groq response had no text content for \"{$title}\".");
        }

        $text = $this->stripCodeFences($text);
        $data = json_decode($text, true);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($data)) {
            throw new NewsPostGenerationException("Groq response was not valid JSON for \"{$title}\": ".json_last_error_msg());
        }

        foreach (['meta_title', 'meta_description', 'excerpt', 'content_html'] as $key) {
            if (empty($data[$key])) {
                throw new NewsPostGenerationException("Groq response missing required field \"{$key}\" for \"{$title}\".");
            }
        }

        return $data;
    }

    private function stripCodeFences(string $text): string
    {
        $text = trim($text);

        if (str_starts_with($text, '```')) {
            $text = preg_replace('/^```(?:json)?\s*/', '', $text);
            $text = preg_replace('/\s*```$/', '', (string) $text);
        }

        return trim((string) $text);
    }
}
