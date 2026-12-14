<?php

namespace App\Services;

use App\Exceptions\GroqApiException;
use App\Exceptions\NewsPostGenerationException;
use App\Models\Cryptocurrency;
use App\Models\NewsPost;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Drafts a NewsPost from a real RSS item (see NewsApiService). Unlike
 * ArticleGeneratorService — which writes about evergreen, generic topics —
 * this deals with real, dated events, so the prompt is deliberately strict:
 * expand ONLY the facts given, never invent additional details, names,
 * figures or quotes. The original RSS title is never rewritten by the AI
 * (see NewsPipelineService) — only the body/excerpt/meta/category/takeaways
 * fields are generated. Whether the result may be published is decided
 * elsewhere, by NewsPipelineService. `coin_slugs` is intentionally NOT part of the LLM
 * output — see detectCoinSlugs() — so a post can never claim to be "about"
 * a coin the source material didn't actually name.
 */
class NewsPostGeneratorService
{
    private const MAX_TOKENS = 1536;

    private const TIMEOUT_SECONDS = 60;

    // How many top-market-cap coins to check the title/summary against when
    // detecting coin_slugs — bounded so this stays one cheap cached query
    // per batch, not per item, and so an obscure ticker mentioned only in
    // passing doesn't get treated as the post's subject.
    private const COIN_DETECTION_POOL = 150;

    public function __construct(private GroqClient $groq) {}

    /**
     * @param  array{title: string, summary: ?string, url: string, source: ?string}  $item
     * @param  bool  $patient  Wait for Groq's per-minute quota instead of failing (background runs).
     * @return array<string, mixed> Ready to spread into NewsPost::create().
     *
     * @throws NewsPostGenerationException This item can't be written; the next one may.
     * @throws GroqApiException Groq itself is failing.
     */
    public function generate(array $item, bool $patient = true): array
    {
        return $this->write($item, $this->buildUserPrompt($item), $patient);
    }

    /**
     * One more try at a post the checks rejected, told exactly what was
     * wrong with it.
     *
     * @param  array{title: string, summary: ?string, url: string, source: ?string}  $item
     * @param  array<string, mixed>  $draft  What generate() returned.
     * @param  array<int, string>  $issues
     * @return array<string, mixed>
     *
     * @throws NewsPostGenerationException
     * @throws GroqApiException
     */
    public function revise(array $item, array $draft, array $issues, bool $patient = true): array
    {
        $previous = json_encode([
            'meta_title' => $draft['meta_title'],
            'content_html' => $draft['content'],
            'category' => $draft['category'],
            'key_takeaways' => $draft['key_takeaways'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $problems = collect($issues)->map(fn (string $issue): string => '- '.$issue)->implode("\n");

        return $this->write(
            $item,
            $this->buildUserPrompt($item)."\n\nYour previous version:\n{$previous}\n\n".
                "An editor compared it with the title and the summary and rejected it for these reasons:\n{$problems}\n\n".
                'Write it again. Delete each rejected statement everywhere it appears, or bring it back to exactly what '.
                'the title or the summary says. Do not replace it with another claim. A shorter post is fine.',
            $patient,
        );
    }

    /**
     * @param  array{title: string, summary: ?string, url: string, source: ?string}  $item
     * @return array<string, mixed>
     *
     * @throws NewsPostGenerationException
     * @throws GroqApiException
     */
    private function write(array $item, string $userPrompt, bool $patient): array
    {
        $response = $this->groq->chat($this->buildSystemPrompt(), $userPrompt, self::MAX_TOKENS, self::TIMEOUT_SECONDS, $patient);

        $data = $this->parseResponse($response, $item['title']);
        $content = AiHtmlSanitizer::news((string) $data['content_html']);
        $text = AiHtmlSanitizer::toText($content);

        if ($text === '') {
            throw new NewsPostGenerationException("Groq response had no usable text for \"{$item['title']}\".");
        }

        return [
            // The teaser and the description are the opening of the post,
            // not separate AI fields as before: every extra version of the
            // same facts was one more place to get them wrong, and most of
            // the statements the fact check rejected were in those two.
            'excerpt' => $this->opening($text, 300),
            'content' => $this->withAttribution($content, $text, $item['source'] ?? null),
            'category' => $this->sanitizeCategory($data['category'] ?? null),
            'key_takeaways' => $this->sanitizeStringList($data['key_takeaways'] ?? []),
            'coin_slugs' => $this->detectCoinSlugs($item['title'].' '.($item['summary'] ?? '')),
            // Whole words: a plain cut at 60 gave titles like "...preferred cu".
            'meta_title' => Str::limit((string) $data['meta_title'], 60, '', preserveWords: true),
            // Search engines show about 155 characters. The column takes 191
            // (AppServiceProvider sets Builder::defaultStringLength), and a
            // longer value once crashed a whole batch.
            'meta_description' => $this->opening($text, 155),
        ];
    }

    /** As many whole sentences as fit; the first one cut at a word if even that is too long. */
    private function opening(string $text, int $limit): string
    {
        $opening = '';

        foreach (preg_split('/(?<=[.!?])\s+(?=\S)/u', $text) ?: [] as $sentence) {
            if (mb_strlen($opening.' '.$sentence) > $limit) {
                break;
            }

            $opening = trim($opening.' '.$sentence);
        }

        return $opening !== '' ? $opening : Str::limit($text, $limit - 1, '…', preserveWords: true);
    }

    /** The model is asked to credit the publisher once; when it forgets, do it here. */
    private function withAttribution(string $content, string $text, ?string $source): string
    {
        return blank($source) || Str::contains($text, $source, ignoreCase: true)
            ? $content
            : $content.'<p>Based on reporting from '.e($source).'.</p>';
    }

    private function buildSystemPrompt(): string
    {
        $categories = implode(', ', NewsPost::CATEGORIES);

        return <<<PROMPT
You are a crypto news editor for CryptoInfo, a cryptocurrency market data website.

You will be given a title, a short summary and a source name for a real news
item that is already public. Write a short, neutral news post from them. The
title and the summary are ALL you know about the event: you must NEVER invent
facts, figures, quotes, names or events beyond what they say.

Rules:
- Every sentence about the event must restate something the title or the
  summary says. Two or three short paragraphs, 40 to 150 words in total: the
  length follows from the facts, so never repeat a fact or add one to fill
  space.
- Keep every figure exactly as given, and tied to the same period and the
  same subject: if the title and the summary give different periods, never
  mix them in one sentence.
- When two different periods are given, name the subject again in a new
  sentence for the second one ("Over 17 days, deposits fell 92%"). Never link
  them with "the drop", "this" or "which".
- When their wording leaves open what exactly happened, who did it or who it
  is meant for, keep that wording instead of explaining it: someone who
  "scoops up" money did not "recover" it, and a "bounty to recover funds" is
  not "a bounty for anyone who finds them".
- Headlines leave out small words. "Crypto venture faces a reckoning" is
  about a whole sector, not "a crypto venture": when one company or a group
  could be meant, keep the noun as it is.
- Do not add causes, motives, reactions, consequences, places, job titles or
  first names. "With" and "as" are not causes: do not turn them into "driven
  by" or "due to". If only a surname is given, use only the surname.
- Do not say that someone "told", "reported", "announced" or gave an
  interview unless that is stated. Something that "sees" or "has" a decline
  did not "report" one.
- Do not end with what the news "shows", "highlights", "underscores",
  "illustrates" or "suggests".
- You may add ONE sentence of general, widely-known background (what a named
  protocol, company or technology is) if it helps an unfamiliar reader. No
  figure, date or person in it, and nothing that implies something new
  happened. Readers know what Bitcoin,
  Ethereum, crypto and AI are.
- Neutral, factual, journalistic tone — no hype, no financial advice, no
  price predictions of your own.
- Mention once, naturally, that this is based on reporting from the given
  source — do not cite any other source.
- Write for the reader of the site: never mention "the summary", "the
  title", these instructions, or what you were not told.
- Classify the story into exactly one of these categories: {$categories}.
- Write 2 or 3 "key_takeaways": short bullet sentences that restate facts
  ALREADY in your post — a takeaway must never introduce information the
  body doesn't already contain.

Output format — respond with ONLY a single valid JSON object. No markdown
code fences, no commentary before or after it. The rules above apply to every
field. Exact shape:
{
  "meta_title": "string, under 60 characters",
  "content_html": "the full post body as HTML using <p> tags only, starting with a sentence that works on its own as a teaser",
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
                ->active()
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

        foreach (['meta_title', 'content_html'] as $key) {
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
