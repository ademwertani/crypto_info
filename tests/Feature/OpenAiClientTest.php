<?php

namespace Tests\Feature;

use App\Exceptions\OpenAiApiException;
use App\Services\IntegrationMonitor;
use App\Services\OpenAiClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Sleep;
use OpenAI\Exceptions\ErrorException;
use OpenAI\Exceptions\RateLimitException;
use OpenAI\Exceptions\ServerException;
use OpenAI\Exceptions\TransporterException;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Resources\Chat;
use OpenAI\Responses\Chat\CreateResponse;
use Tests\TestCase;

class OpenAiClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['openai.api_key' => 'sk-test-key', 'openai.model' => 'test-model', 'openai.reasoning_effort' => 'low']);
    }

    private function answer(string $text, string $finishReason = 'stop'): CreateResponse
    {
        return CreateResponse::fake(['choices' => [['message' => ['content' => $text], 'finish_reason' => $finishReason]]]);
    }

    private function refusal(int $status, string $message, string $code): ErrorException
    {
        return new ErrorException(['message' => $message, 'type' => 'invalid_request_error', 'code' => $code], new Response($status));
    }

    private function ask(): string
    {
        return app(OpenAiClient::class)->chat('system prompt', 'user prompt', 300);
    }

    private function failure(): OpenAiApiException
    {
        try {
            $this->ask();
        } catch (OpenAiApiException $e) {
            return $e;
        }

        $this->fail('An exception was expected.');
    }

    /** config/openai.php was missing: the key in .env never reached the client. */
    public function test_the_key_and_model_come_from_the_configuration_file(): void
    {
        $config = require config_path('openai.php');

        foreach (['api_key', 'organization', 'project', 'base_uri', 'request_timeout', 'model', 'reasoning_effort'] as $key) {
            $this->assertArrayHasKey($key, $config);
        }

        $this->assertStringNotContainsString('sk-', (string) file_get_contents(config_path('openai.php')));
    }

    public function test_sends_the_configured_model_and_returns_the_text(): void
    {
        OpenAI::fake([$this->answer("  An answer.\n")]);

        $this->assertSame('An answer.', $this->ask());

        OpenAI::assertSent(Chat::class, fn (string $method, array $parameters): bool => $method === 'create'
            && $parameters['model'] === 'test-model'
            && $parameters['reasoning_effort'] === 'low'
            && $parameters['max_completion_tokens'] === 300
            && ! isset($parameters['temperature'], $parameters['max_tokens']));
        $this->assertTrue(IntegrationMonitor::statuses()['openai']['ok']);
    }

    public function test_a_blank_reasoning_effort_is_left_out(): void
    {
        config(['openai.reasoning_effort' => null]);
        OpenAI::fake([$this->answer('An answer.')]);

        $this->ask();

        OpenAI::assertSent(Chat::class, fn (string $method, array $parameters): bool => ! array_key_exists('reasoning_effort', $parameters));
    }

    public function test_without_a_key_nothing_is_called(): void
    {
        $fake = OpenAI::fake();

        foreach ([null, '', 'sk-YOUR_KEY_HERE'] as $key) {
            config(['openai.api_key' => $key]);

            $this->assertFalse(app(OpenAiClient::class)->isConfigured());
            $this->assertSame('OPENAI_API_KEY is not set.', $this->failure()->getMessage());
        }

        $fake->assertNothingSent();
    }

    public function test_tries_again_after_a_temporary_problem(): void
    {
        OpenAI::fake([
            new ServerException(new Response(503)),
            new TransporterException(new ConnectException('Connection timed out', new Request('POST', 'https://api.openai.com'))),
            $this->answer('Third time lucky.'),
        ]);

        $this->assertSame('Third time lucky.', $this->ask());
        Sleep::assertSleptTimes(2);
    }

    public function test_waits_as_long_as_openai_asks(): void
    {
        OpenAI::fake([new RateLimitException(new Response(429, ['Retry-After' => '7'])), $this->answer('Done.')]);

        $this->ask();

        Sleep::assertSlept(fn ($duration): bool => abs($duration->totalSeconds - 7.5) < 0.1, 1);
    }

    public function test_a_refused_key_is_reported_without_showing_it_and_pauses_the_calls(): void
    {
        OpenAI::fake([$this->refusal(401, 'Incorrect API key provided: sk-proj-abcd1234efgh.', 'invalid_api_key')]);

        $message = $this->failure()->getMessage();

        $this->assertStringContainsString('Set a valid OPENAI_API_KEY.', $message);
        $this->assertStringNotContainsString('abcd1234', $message);
        $this->assertStringNotContainsString('abcd1234', (string) IntegrationMonitor::statuses()['openai']['message']);
        $this->assertFalse(app(OpenAiClient::class)->isAvailable());
        Sleep::assertNeverSlept();

        // A corrected key is used at once, not after the pause.
        config(['openai.api_key' => 'sk-another-key']);
        $this->assertTrue(app(OpenAiClient::class)->isAvailable());
    }

    public function test_the_pause_ends_after_an_hour(): void
    {
        OpenAI::fake([$this->refusal(404, 'The model does not exist', 'model_not_found')]);

        $this->assertStringContainsString('Set OPENAI_MODEL to a model this key can use (now "test-model").', $this->failure()->getMessage());
        $this->assertFalse(app(OpenAiClient::class)->isAvailable());

        $this->travel(61)->minutes();
        $this->assertTrue(app(OpenAiClient::class)->isAvailable());
    }

    /** OpenAI answers 429 for this as well, but waiting doesn't help. */
    public function test_an_empty_balance_is_not_mistaken_for_too_many_requests(): void
    {
        OpenAI::fake([new RateLimitException(new Response(429, [], json_encode([
            'error' => ['message' => 'You exceeded your current quota', 'code' => 'insufficient_quota'],
        ])))]);

        $this->assertStringContainsString('Add credit to the account behind OPENAI_API_KEY.', $this->failure()->getMessage());
        $this->assertFalse(app(OpenAiClient::class)->isAvailable());
        Sleep::assertNeverSlept();
    }

    public function test_an_answer_lost_to_reasoning_says_which_setting_to_lower(): void
    {
        OpenAI::fake([$this->answer('', 'length')]);

        $this->assertStringContainsString('Lower OPENAI_REASONING_EFFORT.', $this->failure()->getMessage());
        $this->assertTrue(app(OpenAiClient::class)->isAvailable());
    }
}
