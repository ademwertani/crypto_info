<?php

namespace App\Services;

use App\Exceptions\ArticleGenerationException;
use App\Models\ArticleCategory;
use App\Models\Cryptocurrency;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Drafts a Blog Article for an evergreen, generic educational topic — same
 * spirit as MoneyPageGeneratorService, but outputs the `sections` array
 * shape Article/blog.show expect instead of intro_html/body_html/faq/cta.
 *
 * Deliberately long-form (1200-2000 words) — unlike NewsPostGeneratorService,
 * which stays short because it must never invent facts about a real, dated
 * event, this writes about evergreen, generic topics where there is no real
 * event to misrepresent, so depth/analysis sections are safe to ask for.
 */
class ArticleGeneratorService
{
    // ~2000 words + a 4-6 item FAQ + headings comfortably fits under 6144
    // output tokens for this model; MAX_TOKENS was 4096 when the target was
    // 600-1000 words and started truncating once the target moved to 1200-2000.
    private const MAX_TOKENS = 6144;

    private const TIMEOUT_SECONDS = 90;

    private const MAX_RETRIES = 3;

    /**
     * @param  array{title: string, category?: string, related_coin_slugs?: array<int, string>}  $spec
     * @return array<string, mixed> Ready to spread into Article::create().
     *
     * @throws ArticleGenerationException
     */
    public function generate(array $spec): array
    {
        $response = $this->callGroq(
            $this->buildSystemPrompt(),
            $this->buildUserPrompt($spec),
        );

        $data = $this->parseResponse($response, $spec['title']);

        return [
            'title' => $spec['title'],
            'article_category_id' => $this->resolveCategoryId($spec['category'] ?? null),
            'meta_title' => Str::limit((string) $data['meta_title'], 60, ''),
            // Column is varchar(191) — AppServiceProvider sets
            // Builder::defaultStringLength(191), not Laravel's usual 255
            // default. The prompt asks for 140-155 chars but that's not
            // enforced by the model, so hard-cap it here too.
            'meta_description' => Str::limit((string) $data['meta_description'], 191, ''),
            'excerpt' => Str::limit((string) $data['excerpt'], 300, ''),
            'sections' => array_values((array) $data['sections']),
            'key_takeaways' => $this->sanitizeStringList($data['key_takeaways'] ?? []),
            'faq' => $this->sanitizeFaq($data['faq'] ?? []),
            'related_coin_slugs' => $this->resolveCoinSlugs($spec['related_coin_slugs'] ?? []),
            'author_name' => 'CryptoInfo AI Draft',
        ];
    }

    private function buildSystemPrompt(): string
    {
        return <<<'PROMPT'
You are a senior crypto journalist writing for CryptoInfo, a cryptocurrency
market data website's educational blog. You write like an experienced human
analyst, not like an AI: varied sentence rhythm, concrete specifics instead
of vague hedging, no repeated stock phrases ("in the world of crypto...",
"it's important to note that...", "in conclusion..."). Never state the same
point twice in different words.

Write 100% original, factual, genuinely useful content. Never copy or
closely paraphrase any existing source. This is an evergreen educational
article, not breaking news — do not invent specific dates, prices, or
one-off recent events; when you discuss "current context" or "market
sentiment", frame it in terms of durable, generally-true dynamics
(volatility patterns, adoption trends, typical market cycles) rather than a
specific day's price action.

Structure — total length 1200 to 2000 words across all sections combined
(do not pad to hit the count; every paragraph must earn its place):
- Open with a 2-4 sentence introduction (no heading) that states what the
  reader will learn and why it matters, as the FIRST section string.
- Then 5 to 8 <h2>-headed sections covering, in whatever order fits the
  topic naturally: current context, how it actually works (technical
  explanation), market sentiment / market analysis, historical context,
  concrete scenarios or use cases, risks, opportunities, what to watch going
  forward. Use <h3> subheadings inside a section when it has 2+ natural
  sub-points. Not every topic needs all of these — pick the ones that fit
  rather than forcing a checklist.
- Include at least two <ul>/<ol> lists across the article where a list is
  genuinely clearer than prose (steps, comparisons, pros/cons).
- Close with a short conclusion section (<h2>) that synthesizes the
  takeaway — do not just restate the introduction.
- Where a claim would benefit from external grounding (a protocol
  specification, a well-known public dataset, a standards body), you may
  reference the authoritative source by name in prose (e.g. "according to
  Bitcoin's own protocol documentation") — never fabricate a specific URL,
  study, or statistic you are not certain is real.

Separately from the body, also produce:
- 3 to 5 "key_takeaways": short, standalone bullet sentences a skimmer could
  read alone and understand the article's core points.
- 4 to 6 "faq" question/answer pairs covering what a genuinely curious
  reader would ask next — each answer 1-3 sentences, self-contained (must
  make sense without reading the body first).

ABSOLUTE PROHIBITIONS — content violating any of these is unacceptable:
- No promises or guarantees of profit or gains.
- No affirmative price predictions ("X will reach $Y", "X is going to moon").
- No personalized financial advice ("you should invest in...", "buy now").
- No invented statistics, named studies, or quotes attributed to real people.
- No keyword stuffing — write for a human reader, mention the core topic
  only as often as natural phrasing calls for it.
- Keep a neutral, educational tone throughout.

Output format — respond with ONLY a single valid JSON object. No markdown
code fences, no commentary before or after it. Exact shape:
{
  "meta_title": "string, under 60 characters, includes the main keyword naturally",
  "meta_description": "string, 140-155 characters",
  "excerpt": "string, under 300 characters — a 1-2 sentence teaser",
  "sections": ["<p>intro paragraph(s), no heading</p>", "<h2>Heading</h2><p>...</p>", "...more sections..."],
  "key_takeaways": ["short standalone bullet", "..."],
  "faq": [{"q": "Question a reader would ask?", "a": "Self-contained 1-3 sentence answer."}]
}
PROMPT;
    }

    private function buildUserPrompt(array $spec): string
    {
        $coins = empty($spec['related_coin_slugs'])
            ? 'none specific'
            : implode(', ', $spec['related_coin_slugs']);

        return "Write a blog article for CryptoInfo with:\n".
            "Title: {$spec['title']}\n".
            "Category: {$spec['category']}\n".
            "Related coins: {$coins}\n\n".
            'Respond with only the JSON object described in the system prompt.';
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
            ->values()
            ->all();
    }

    /** @return array<int, array{q: string, a: string}> */
    private function sanitizeFaq(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        return collect($items)
            ->map(fn ($item) => [
                'q' => trim((string) ($item['q'] ?? '')),
                'a' => trim((string) ($item['a'] ?? '')),
            ])
            ->filter(fn (array $item) => $item['q'] !== '' && $item['a'] !== '')
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed> Decoded Groq (OpenAI-compatible) chat completions response.
     *
     * @throws ArticleGenerationException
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
            Log::error('ArticleGeneratorService: Groq API call failed', ['message' => $e->getMessage()]);

            throw new ArticleGenerationException('Groq API call failed: '.$e->getMessage(), previous: $e);
        }
    }

    /**
     * @param  array<string, mixed>  $response
     * @return array<string, mixed>
     *
     * @throws ArticleGenerationException
     */
    private function parseResponse(array $response, string $title): array
    {
        if (($response['choices'][0]['finish_reason'] ?? null) === 'length') {
            throw new ArticleGenerationException("Groq response was truncated (max_tokens) for \"{$title}\".");
        }

        $text = $response['choices'][0]['message']['content'] ?? null;

        if (! is_string($text) || trim($text) === '') {
            throw new ArticleGenerationException("Groq response had no text content for \"{$title}\".");
        }

        $text = $this->stripCodeFences($text);
        $data = json_decode($text, true);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($data)) {
            throw new ArticleGenerationException("Groq response was not valid JSON for \"{$title}\": ".json_last_error_msg());
        }

        foreach (['meta_title', 'meta_description', 'excerpt', 'sections'] as $key) {
            if (empty($data[$key])) {
                throw new ArticleGenerationException("Groq response missing required field \"{$key}\" for \"{$title}\".");
            }
        }

        if (! is_array($data['sections'])) {
            throw new ArticleGenerationException("Groq response \"sections\" was not an array for \"{$title}\".");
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

    private function resolveCategoryId(?string $slug): ?int
    {
        if (blank($slug)) {
            return null;
        }

        return ArticleCategory::query()->where('slug', $slug)->value('id');
    }

    /**
     * @param  array<int, string>  $slugs
     * @return array<int, string>
     */
    private function resolveCoinSlugs(array $slugs): array
    {
        if (empty($slugs)) {
            return [];
        }

        return Cryptocurrency::query()
            ->whereIn('slug', $slugs)
            ->pluck('slug')
            ->all();
    }
}
