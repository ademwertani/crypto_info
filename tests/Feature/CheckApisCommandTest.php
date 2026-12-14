<?php

namespace Tests\Feature;

use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use OpenAI\Exceptions\ErrorException;
use OpenAI\Laravel\Facades\OpenAI;
use Tests\Support\FakesGroq;
use Tests\Support\FakesNewsFeeds;
use Tests\TestCase;

/** app:check-apis. Binance isn't covered here: that check opens a socket of its own. */
class CheckApisCommandTest extends TestCase
{
    use FakesGroq, FakesNewsFeeds;

    private function check(string $only): string
    {
        $this->exitCode = Artisan::call('app:check-apis', ['--only' => $only]);

        return Artisan::output();
    }

    private int $exitCode = 0;

    public function test_reports_every_service_that_works(): void
    {
        Http::fake([
            'api.coingecko.com/*' => Http::response([['name' => 'Bitcoin', 'current_price' => 48000.5]]),
            'api.alternative.me/*' => Http::response(['data' => [['value' => '30', 'value_classification' => 'Fear']]]),
        ]);
        $this->fakeFeeds([['title' => 'A story', 'link' => 'https://a.example/1']], [['title' => 'Another', 'link' => 'https://a.example/2']]);
        $this->fakeGroq([['status' => 'ok']], [['status' => 'ok']]);

        $output = $this->check('coingecko,alternative-me,rss,groq');

        $this->assertSame(0, $this->exitCode, $output);
        $this->assertSame(6, substr_count($output, '… OK'), $output);
        $this->assertStringContainsString('Bitcoin at $48,000.50', $output);
        $this->assertStringContainsString('Fear & Greed Index: 30 (Fear)', $output);
        $this->assertStringNotContainsString('OpenAI', $output);
    }

    public function test_one_broken_service_does_not_hide_the_others(): void
    {
        Http::fake([
            'coindesk.com/*' => Http::response('', 500),
            'cointelegraph.com/*' => Http::response($this->rss([['title' => 'Another', 'link' => 'https://a.example/2']])),
        ]);

        $output = $this->check('rss');

        $this->assertSame(1, $this->exitCode);
        $this->assertStringContainsString('The CoinDesk feed answered 500.', $output);
        $this->assertStringContainsString('CoinTelegraph RSS… OK', $output);
    }

    public function test_missing_keys_are_named(): void
    {
        $output = $this->check('groq,openai');

        $this->assertSame(1, $this->exitCode);
        $this->assertStringContainsString('GROQ_API_KEY is not set.', $output);
        $this->assertStringContainsString('OPENAI_API_KEY is not set.', $output);
    }

    public function test_a_refused_openai_key_is_reported_without_showing_it(): void
    {
        config(['openai.api_key' => 'sk-proj-abcd1234efgh']);
        OpenAI::fake([new ErrorException(['message' => 'Incorrect API key provided: sk-proj-abcd1234efgh', 'code' => 'invalid_api_key'], new Response(401))]);

        $output = $this->check('openai');

        $this->assertSame(1, $this->exitCode);
        $this->assertStringContainsString('OpenAI answered 401', $output);
        $this->assertStringNotContainsString('abcd1234', $output);
    }
}
