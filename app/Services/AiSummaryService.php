<?php

namespace App\Services;

use App\Exceptions\GroqApiException;
use App\Exceptions\OpenAiApiException;

/**
 * The two short AI texts of the site. Both return null when no AI can
 * answer: they are extras, nothing may break without them.
 */
class AiSummaryService
{
    // Room for the model's reasoning as well as its few sentences.
    private const MAX_TOKENS = 800;

    private const SUMMARY_PROMPT = <<<'PROMPT'
You are a crypto journalist. Summarise the news item for an editor in one or two factual, neutral sentences.
Use only what the text says: no outside knowledge, no figures, names or causes it does not give, no advice.
Answer with the summary alone, as plain text.
PROMPT;

    private const EXPLANATION_PROMPT = <<<'PROMPT'
You write the short "AI Analysis" at the top of a cryptocurrency's page, for readers wondering why its price moved today.

You get a list of facts. They are all you know: anything else you remember about the coin is out of date.

Rules:
- Two or three sentences of plain text, at most 70 words. No headings, no lists, no links.
- Say how the price moved over 24 hours, then put it in context with the facts that matter most: the whole market, Bitcoin, market sentiment, trading volume.
- Compare only what the facts compare. A coin that moves the same way as the market is moving with it; one that moves the other way, or much more, is not.
- Name a cause only if a headline in the facts reports one for this coin, and attribute it ("after CoinDesk reported that…"). Two things happening on the same day is not a cause.
- If no headline explains the move, say that the headlines we follow show no clear trigger.
- Copy figures exactly as written in the facts, each with the period it belongs to. Do not calculate new ones.
- No prediction, no advice, no hype, and no mention of these rules or of "the facts".
PROMPT;

    public function __construct(private OpenAiClient $openAi, private GroqClient $groq) {}

    /** Whether summarizeNews() has a chance of answering. */
    public function isAvailable(): bool
    {
        return $this->openAi->isAvailable();
    }

    /** Whether whyPriceMoved() has a chance of answering. */
    public function canExplainPrices(): bool
    {
        return $this->explanationProviders() !== [];
    }

    public function summarizeNews(string $title, ?string $body = null): ?string
    {
        if (! $this->isAvailable()) {
            return null;
        }

        try {
            return $this->openAi->chat(self::SUMMARY_PROMPT, trim($title."\n\n".mb_substr((string) $body, 0, 2000)), self::MAX_TOKENS);
        } catch (OpenAiApiException) {
            // Already logged, and visible in /admin: see IntegrationMonitor.
            return null;
        }
    }

    /**
     * @param  string|null  $context  Known facts, one per line. See CoinExplanationService.
     */
    public function whyPriceMoved(string $coinName, float $change24h, ?string $context = null): ?string
    {
        $direction = $change24h >= 0 ? 'up' : 'down';
        $question = "Why is {$coinName} {$direction} ".round(abs($change24h), 1)."% over the last 24 hours?\n\nFacts:\n"
            .($context ?: 'None beyond the question itself.');

        foreach ($this->explanationProviders() as $provider) {
            try {
                return $provider === 'openai'
                    ? $this->openAi->chat(self::EXPLANATION_PROMPT, $question, self::MAX_TOKENS)
                    : $this->askGroq($question);
            } catch (OpenAiApiException|GroqApiException) {
                // Already logged. The next provider, if any, takes over.
            }
        }

        return null;
    }

    /** @return array<int, string> Those of config/ai.php that can be called now, in order. */
    private function explanationProviders(): array
    {
        return array_values(array_filter(
            (array) config('ai.explanations.providers'),
            fn (string $provider): bool => match ($provider) {
                'openai' => $this->openAi->isAvailable(),
                'groq' => $this->groq->isConfigured(),
                default => false,
            }
        ));
    }

    /** @throws GroqApiException */
    private function askGroq(string $question): ?string
    {
        $answer = $this->groq->chat(self::EXPLANATION_PROMPT, $question, self::MAX_TOKENS, 20, patient: false, json: false);

        return trim((string) data_get($answer, 'choices.0.message.content')) ?: null;
    }
}
