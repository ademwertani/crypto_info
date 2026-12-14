<?php

namespace App\Services;

use App\Exceptions\OpenAiApiException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;
use OpenAI\Exceptions\ErrorException;
use OpenAI\Exceptions\RateLimitException;
use OpenAI\Exceptions\ServerException;
use OpenAI\Exceptions\TransporterException;
use OpenAI\Laravel\Facades\OpenAI;
use Throwable;

/**
 * The one place that talks to OpenAI. Key, model and timeout come from
 * config/openai.php.
 */
class OpenAiClient
{
    // A refused key or an empty balance stays that way until someone acts;
    // asking again for every coin page and news item would only waste time.
    private const PAUSE_MINUTES = 60;

    /** What .env.example and the hosting template have carried as a reminder to fill in. */
    private const PLACEHOLDER_KEYS = ['your-openai-key-here', 'sk-YOUR_KEY_HERE'];

    public function isConfigured(): bool
    {
        $key = config('openai.api_key');

        return is_string($key) && trim($key) !== '' && ! in_array($key, self::PLACEHOLDER_KEYS, true);
    }

    /** Configured, and not refused by OpenAI within the last hour. */
    public function isAvailable(): bool
    {
        return $this->isConfigured() && ! Cache::has($this->pauseKey());
    }

    /**
     * @return string The model's answer, never empty.
     *
     * @throws OpenAiApiException
     */
    public function chat(string $system, string $user, int $maxTokens): string
    {
        if (! $this->isConfigured()) {
            throw new OpenAiApiException('OPENAI_API_KEY is not set.');
        }

        // A visitor may be waiting in a web request; a command can take its time.
        [$attempts, $longestWait] = app()->runningInConsole() ? [3, 30] : [2, 2];

        for ($attempt = 1; ; $attempt++) {
            try {
                $answer = $this->ask($system, $user, $maxTokens);

                break;
            } catch (Throwable $e) {
                $failure = $this->toException($e);
                $wait = $this->retryDelay($e, $failure, $attempt);

                if ($wait === null || $wait > $longestWait || $attempt >= $attempts) {
                    throw $this->failed($failure);
                }

                Sleep::for((int) ceil($wait * 1000))->milliseconds();
            }
        }

        Cache::forget($this->pauseKey());
        IntegrationMonitor::success('openai');

        return $answer;
    }

    private function ask(string $system, string $user, int $maxTokens): string
    {
        $response = OpenAI::chat()->create(array_filter([
            'model' => (string) config('openai.model'),
            // Current models refuse the older max_tokens and, when they
            // reason, any temperature other than the default.
            'max_completion_tokens' => $maxTokens,
            'reasoning_effort' => config('openai.reasoning_effort'),
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
        ], fn (mixed $value): bool => filled($value)));

        $choice = $response->choices[0] ?? null;
        $answer = trim((string) $choice?->message->content);

        if ($answer === '') {
            throw new OpenAiApiException($choice?->finishReason === 'length'
                ? "The model used all {$maxTokens} tokens before answering. Lower OPENAI_REASONING_EFFORT."
                : 'OpenAI sent an empty answer.', 200);
        }

        return $answer;
    }

    /** Seconds to wait before trying again, or null when that is pointless. */
    private function retryDelay(Throwable $e, OpenAiApiException $failure, int $attempt): ?float
    {
        if ($failure->needsAttention()) {
            return null;
        }

        if ($e instanceof RateLimitException) {
            $header = $e->response->getHeaderLine('retry-after');

            return is_numeric($header) ? (float) $header + 0.5 : 2.0 ** $attempt;
        }

        return $e instanceof TransporterException || $e instanceof ServerException ? 0.5 * 2 ** $attempt : null;
    }

    private function toException(Throwable $e): OpenAiApiException
    {
        if ($e instanceof OpenAiApiException) {
            return $e;
        }

        if ($e instanceof TransporterException) {
            return new OpenAiApiException('Could not connect to OpenAI: '.$e->getMessage(), previous: $e);
        }

        $status = match (true) {
            $e instanceof ErrorException => $e->getStatusCode(),
            $e instanceof RateLimitException, $e instanceof ServerException => $e->response->getStatusCode(),
            default => null,
        };

        // RateLimitException drops the body, the only place that tells "too
        // fast" (429, waits a minute) from "no credit left" (429 as well).
        $error = match (true) {
            $e instanceof RateLimitException => (array) (json_decode((string) $e->response->getBody(), true)['error'] ?? []),
            $e instanceof ErrorException => ['code' => $e->getErrorCode(), 'message' => $e->getMessage()],
            default => [],
        };

        $code = isset($error['code']) ? (string) $error['code'] : null;
        $message = $error['message'] ?? $e->getMessage();

        return new OpenAiApiException(
            ($status ? "OpenAI answered {$status}: " : 'OpenAI: ').$message.$this->advice($status, $code),
            $status, $code, $e,
        );
    }

    private function advice(?int $status, ?string $code): string
    {
        return match (true) {
            $code === 'insufficient_quota' => ' Add credit to the account behind OPENAI_API_KEY.',
            $code === 'unsupported_parameter', $code === 'unknown_parameter', $code === 'unsupported_value' => ' Leave OPENAI_REASONING_EFFORT empty if the model in OPENAI_MODEL does not support it.',
            $code === 'model_not_found', $status === 404 => ' Set OPENAI_MODEL to a model this key can use (now "'.config('openai.model').'").',
            $status === 401 => ' Set a valid OPENAI_API_KEY.',
            $status === 403 => ' Check what the project behind OPENAI_API_KEY is allowed to do.',
            default => '',
        };
    }

    private function failed(OpenAiApiException $failure): OpenAiApiException
    {
        IntegrationMonitor::failure('openai', $failure->getMessage());

        if ($failure->needsAttention()) {
            Cache::put($this->pauseKey(), true, now()->addMinutes(self::PAUSE_MINUTES));
        }

        return new OpenAiApiException(
            IntegrationMonitor::redact($failure->getMessage()), $failure->status, $failure->errorCode, $failure->getPrevious(),
        );
    }

    /** Tied to the key and model, so correcting either ends the pause at once. */
    private function pauseKey(): string
    {
        return 'openai_paused:'.sha1(config('openai.api_key').'|'.config('openai.model').'|'.config('openai.reasoning_effort'));
    }
}
