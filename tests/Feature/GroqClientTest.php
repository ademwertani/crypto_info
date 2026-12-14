<?php

namespace Tests\Feature;

use App\Exceptions\GroqApiException;
use App\Services\GroqClient;
use App\Services\IntegrationMonitor;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\Support\FakesGroq;
use Tests\TestCase;

class GroqClientTest extends TestCase
{
    use FakesGroq;

    private function ask(string $role = GroqClient::WRITER, bool $json = true): array
    {
        return app(GroqClient::class)->chat('system prompt', 'user prompt', 500, role: $role, json: $json);
    }

    /** @param array<string, string> $headers */
    private function error(int $status, string $message = 'Something went wrong', ?string $code = null, array $headers = []): mixed
    {
        return Http::response(['error' => ['message' => $message, 'code' => $code]], $status, $headers);
    }

    public function test_sends_the_configured_model_and_reasoning_effort(): void
    {
        config(['services.groq.model' => 'openai/gpt-oss-120b', 'services.groq.reasoning_effort' => 'low']);
        $this->fakeGroq([['ok' => true]]);

        $this->ask();

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer test-key')
            && $request['model'] === 'openai/gpt-oss-120b'
            && $request['reasoning_effort'] === 'low'
            && $request['max_completion_tokens'] === 500
            && $request['response_format'] === ['type' => 'json_object']
            && $request['messages'][0] === ['role' => 'system', 'content' => 'system prompt']);
    }

    public function test_a_blank_reasoning_effort_is_left_out_for_models_without_it(): void
    {
        config(['services.groq.reasoning_effort' => '']);
        $this->fakeGroq([['ok' => true]]);

        $this->ask(json: false);

        Http::assertSent(fn ($request) => ! isset($request['reasoning_effort']) && ! isset($request['response_format']));
    }

    public function test_waits_as_long_as_groq_asks_and_tries_again(): void
    {
        $this->fakeGroq([$this->error(429, headers: ['Retry-After' => '12']), ['ok' => true]]);

        $this->ask();

        $this->assertWrittenTimes(2);
        Sleep::assertSlept(fn ($duration): bool => abs($duration->totalSeconds - 12.5) < 0.1, 1);
        $this->assertTrue(IntegrationMonitor::statuses()['groq']['ok']);
    }

    /** The daily quota answers with a delay of many minutes: waiting would block the scheduler. */
    public function test_does_not_wait_for_a_daily_quota(): void
    {
        $this->fakeGroq([$this->error(429, 'Rate limit reached on tokens per day', headers: ['Retry-After' => '1800'])]);

        try {
            $this->ask();
            $this->fail('An exception was expected.');
        } catch (GroqApiException $e) {
            $this->assertTrue($e->isRateLimited());
            $this->assertTrue($e->shouldStopRun());
        }

        $this->assertWrittenTimes(1);
    }

    public function test_leaves_time_for_the_quota_to_refill_between_two_calls(): void
    {
        config(['services.groq.api_key' => 'test-key']);
        Http::fake(['*' => Http::response($this->groqAnswer(['ok' => true]), 200, ['x-ratelimit-reset-tokens' => '7.5s'])]);
        $client = app(GroqClient::class);

        $client->chat('system', 'user', 500);
        Sleep::assertNeverSlept();

        $client->chat('system', 'user', 500);
        Sleep::assertSlept(fn ($duration): bool => $duration->totalSeconds > 6 && $duration->totalSeconds <= 7.5, 1);
    }

    public function test_tries_again_after_a_server_error_but_not_after_a_refusal(): void
    {
        $this->fakeGroq([$this->error(502), ['ok' => true]]);
        $this->ask();
        $this->assertWrittenTimes(2);

        $this->fakeGroqAgain($this->error(400, 'Bad request'));

        try {
            $this->ask();
            $this->fail('An exception was expected.');
        } catch (GroqApiException $e) {
            // Only this request was wrong: the next item can still work.
            $this->assertFalse($e->shouldStopRun());
        }
    }

    public function test_a_wrong_key_names_the_variable_and_never_shows_the_key(): void
    {
        $this->fakeGroq([$this->error(401, 'Invalid API Key: gsk_abcdef1234567890', 'invalid_api_key')]);

        try {
            $this->ask();
            $this->fail('An exception was expected.');
        } catch (GroqApiException $e) {
            $this->assertTrue($e->isConfigurationProblem());
            $this->assertStringContainsString('Check GROQ_API_KEY.', $e->getMessage());
            $this->assertStringNotContainsString('abcdef1234567890', $e->getMessage());
        }

        $status = IntegrationMonitor::statuses()['groq'];
        $this->assertFalse($status['ok']);
        $this->assertStringNotContainsString('abcdef1234567890', $status['message']);
    }

    public function test_a_retired_review_model_names_its_own_setting(): void
    {
        config(['services.groq.review_model' => 'old-reviewer']);
        $this->fakeGroq([['ok' => true]], [$this->error(404, 'The model does not exist', 'model_not_found')]);

        $this->expectExceptionMessage('Set GROQ_REVIEW_MODEL to a current model (now "old-reviewer").');

        $this->ask(GroqClient::REVIEWER);
    }

    private function fakeGroqAgain(mixed $answer): void
    {
        Http::swap(new Factory);
        $this->fakeGroq([$answer]);
    }
}
