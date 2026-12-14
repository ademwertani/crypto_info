<?php

namespace App\Services;

use App\Exceptions\GroqApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Throwable;

/**
 * The one place that talks to Groq's OpenAI-compatible chat API. The three
 * generators each had their own copy of this code; a parameter the current
 * model needs (reasoning_effort) would have had to be added three times.
 */
class GroqClient
{
    /** Writes news, articles and guides. */
    public const WRITER = 'writer';

    /** Checks what the writer produced — another model, see config/services.php. */
    public const REVIEWER = 'reviewer';

    private const URL = 'https://api.groq.com/openai/v1/chat/completions';

    private const MAX_ATTEMPTS = 4;

    // Groq's quota is counted per minute, so waiting a little over one
    // minute is always enough. Only background commands may wait that long;
    // a person in front of /admin gets the error instead.
    private const MAX_WAIT_SECONDS = 65;

    /** @var array<string, float> When each model's per-minute quota is full again, as reported by its last response. */
    private array $quotaFullAt = [];

    public function isConfigured(): bool
    {
        return filled(config('services.groq.api_key'));
    }

    /**
     * @param  bool  $patient  Wait out the per-minute quota and retry. Ignored in web requests.
     * @param  self::WRITER|self::REVIEWER  $role  Which of the two configured models answers.
     * @param  bool  $json  Make the API guarantee a valid JSON object (the prompt must ask for one).
     * @return array<string, mixed> Decoded chat completion response.
     *
     * @throws GroqApiException
     */
    public function chat(
        string $system,
        string $user,
        int $maxTokens,
        int $timeout = 60,
        bool $patient = true,
        string $role = self::WRITER,
        bool $json = true,
    ): array {
        $patient = $patient && app()->runningInConsole();
        $model = (string) config($role === self::REVIEWER ? 'services.groq.review_model' : 'services.groq.model');
        $effort = config($role === self::REVIEWER ? 'services.groq.review_reasoning_effort' : 'services.groq.reasoning_effort');

        if ($patient) {
            $this->waitForQuota($model);
        }

        try {
            $response = Http::withToken((string) config('services.groq.api_key'))
                ->connectTimeout(10)
                ->timeout($timeout)
                ->retry(
                    $patient ? self::MAX_ATTEMPTS : 1,
                    fn (int $attempt, Throwable $e): int => $this->retryDelayMs($attempt, $e),
                    fn (Throwable $e): bool => $this->isTransient($e),
                )
                ->post(self::URL, array_filter([
                    'model' => $model,
                    'max_completion_tokens' => $maxTokens,
                    'reasoning_effort' => $effort,
                    'response_format' => $json ? ['type' => 'json_object'] : null,
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $user],
                    ],
                ], fn (mixed $value): bool => filled($value)))
                // retry() only throws by itself when it has retries left to make.
                ->throw();
        } catch (ConnectionException $e) {
            throw $this->failed('Could not connect to Groq: '.$e->getMessage(), previous: $e);
        } catch (RequestException $e) {
            throw $this->failed(
                $this->explain($e->response, $model, $role),
                $e->response->status(),
                $e->response->json('error.code'),
                $e,
            );
        }

        $this->rememberQuota($model, $response);
        IntegrationMonitor::success('groq');

        return $response->json() ?? [];
    }

    private function isTransient(Throwable $e): bool
    {
        if ($e instanceof ConnectionException) {
            return true;
        }

        if (! $e instanceof RequestException) {
            return false;
        }

        // A daily quota answers 429 too, with a retry-after of many minutes:
        // no point in holding the run for that.
        if ($e->response->status() === 429) {
            return $this->retryAfter($e->response) <= self::MAX_WAIT_SECONDS;
        }

        return $e->response->status() >= 500;
    }

    private function retryDelayMs(int $attempt, Throwable $e): int
    {
        if ($e instanceof RequestException && $e->response->status() === 429) {
            return (int) ceil(($this->retryAfter($e->response) + 0.5) * 1000);
        }

        return min(1000 * (2 ** ($attempt - 1)), 8000);
    }

    private function retryAfter(Response $response): float
    {
        $header = $response->header('retry-after');

        return is_numeric($header) ? (float) $header : 10.0;
    }

    private function rememberQuota(string $model, Response $response): void
    {
        $this->quotaFullAt[$model] = microtime(true) + $this->seconds($response->header('x-ratelimit-reset-tokens'));
    }

    /**
     * Start each call with a full quota. Some limits (output tokens per
     * minute) are only ever reported in the 429 they cause, so counting
     * what is left isn't enough; the reset time does cover them. Costs a
     * few seconds per call, which a background command can spare.
     */
    private function waitForQuota(string $model): void
    {
        $wait = min(($this->quotaFullAt[$model] ?? 0.0) - microtime(true), self::MAX_WAIT_SECONDS);

        if ($wait > 0) {
            Sleep::for((int) ceil($wait * 1000))->milliseconds();
        }
    }

    /** Groq writes durations as "7.66s", "2m59.56s" or "110ms". */
    private function seconds(string $duration): float
    {
        if (preg_match('/^(\d+(?:\.\d+)?)ms$/', $duration, $m)) {
            return (float) $m[1] / 1000;
        }

        preg_match('/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+(?:\.\d+)?)s)?$/', $duration, $m);

        return (float) ($m[1] ?? 0) * 3600 + (float) ($m[2] ?? 0) * 60 + (float) ($m[3] ?? 0);
    }

    /** Groq's own words, plus what to do about it when that is known. */
    private function explain(Response $response, string $model, string $role): string
    {
        $setting = $role === self::REVIEWER ? 'GROQ_REVIEW_MODEL' : 'GROQ_MODEL';

        $advice = match (true) {
            $response->status() === 401 => ' Check GROQ_API_KEY.',
            $response->status() === 404,
            str_starts_with((string) $response->json('error.code'), 'model_') => " Set {$setting} to a current model (now \"{$model}\").",
            default => '',
        };

        return "Groq answered {$response->status()}: ".($response->json('error.message') ?? 'no details given').$advice;
    }

    private function failed(string $message, ?int $status = null, mixed $code = null, ?Throwable $previous = null): GroqApiException
    {
        IntegrationMonitor::failure('groq', $message);

        return new GroqApiException(IntegrationMonitor::redact($message), $status, is_string($code) ? $code : null, $previous);
    }
}
