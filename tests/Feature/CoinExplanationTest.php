<?php

namespace Tests\Feature;

use App\Models\Cryptocurrency;
use App\Models\News;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use OpenAI\Exceptions\ErrorException;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Resources\Chat;
use OpenAI\Responses\Chat\CreateResponse;
use Tests\Support\FakesGroq;
use Tests\TestCase;

/** "AI Analysis" on coin pages. */
class CoinExplanationTest extends TestCase
{
    use FakesGroq, RefreshDatabase;

    private const GOOD = 'Solana is up 8% over the last 24 hours while the whole crypto market is down 1.5%, and the headlines we follow show no clear trigger.';

    private Cryptocurrency $coin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['openai.api_key' => 'sk-test-key']);
        $this->coin = $this->coin('Solana', 'SOL', 8.0);
    }

    private function coin(string $name, string $symbol, float $change): Cryptocurrency
    {
        static $rank = 0;

        return Cryptocurrency::create([
            'name' => $name, 'symbol' => $symbol, 'slug' => strtolower($name), 'current_price' => 150, 'market_cap' => 8e10, 'total_volume' => 4e9,
            'market_cap_rank' => ++$rank, 'price_change_percentage_24h_in_currency' => $change,
        ]);
    }

    private function answer(string $text): CreateResponse
    {
        return CreateResponse::fake(['choices' => [['message' => ['content' => $text]]]]);
    }

    private function explanation(string $slug = 'solana'): ?array
    {
        return $this->getJson("/api/coins/{$slug}/explanation")->assertOk()->json('data');
    }

    public function test_the_page_itself_never_waits_for_an_ai(): void
    {
        $fake = OpenAI::fake();

        $this->get('/currencies/solana')->assertOk()->assertSee('api/coins/solana/explanation', false);

        $fake->assertNothingSent();
    }

    public function test_an_explanation_is_written_once_and_then_shown_to_everyone(): void
    {
        OpenAI::fake([$this->answer(self::GOOD)]);

        $this->assertSame(self::GOOD, $this->explanation()['text']);
        $this->assertSame(self::GOOD, $this->explanation()['text']);

        OpenAI::assertSent(Chat::class, 1);
        $this->get('/currencies/solana')->assertOk()->assertSee(self::GOOD)->assertDontSee('api/coins/solana/explanation', false);
    }

    public function test_the_ai_only_gets_facts_from_our_own_data(): void
    {
        $this->coin('Bitcoin', 'BTC', -2.0);
        News::create(['title' => 'Solana network upgrade goes live', 'slug' => 's', 'url' => 'https://a.example/s', 'source' => 'CoinDesk', 'published_at' => now()->subHour()]);
        News::create(['title' => 'Hidden Solana story', 'slug' => 'h', 'url' => 'https://a.example/h', 'source' => 'CoinDesk', 'published_at' => now()->subHour(), 'status' => News::STATUS_HIDDEN]);
        News::create(['title' => 'Old Solana story', 'slug' => 'o', 'url' => 'https://a.example/o', 'source' => 'CoinDesk', 'published_at' => now()->subDays(4)]);
        OpenAI::fake([$this->answer(self::GOOD)]);

        $this->explanation();

        OpenAI::assertSent(Chat::class, function (string $method, array $parameters): bool {
            $facts = $parameters['messages'][1]['content'];

            return str_contains($facts, 'Solana (SOL) is up 8% over the last 24 hours')
                && str_contains($facts, 'Bitcoin (BTC) is down 2% over the last 24 hours.')
                && str_contains($facts, 'The value of the whole crypto market is down 1.5%')
                && str_contains($facts, 'is at 30 out of 100 (Fear)')
                && str_contains($facts, '- CoinDesk: Solana network upgrade goes live')
                && ! str_contains($facts, 'Hidden Solana story')
                && ! str_contains($facts, 'Old Solana story');
        });
    }

    public function test_a_text_with_invented_facts_gets_one_more_chance(): void
    {
        OpenAI::fake([$this->answer('Solana is up 8% over the last 24 hours after Visa announced a partnership worth $400 million.'), $this->answer(self::GOOD)]);

        $this->assertSame(self::GOOD, $this->explanation()['text']);

        OpenAI::assertSent(Chat::class, fn (string $method, array $parameters): bool => str_contains($parameters['messages'][1]['content'], 'It was refused.')
            && str_contains($parameters['messages'][1]['content'], 'Figure not in the source: “$400 million”.'));
    }

    public function test_nothing_is_shown_when_the_second_text_is_no_better(): void
    {
        $bad = $this->answer('Solana is up 8% over the last 24 hours and will reach a new record. Investors should buy now.');
        OpenAI::fake([$bad, $bad]);

        $this->assertNull($this->explanation());
        $this->assertNull($this->explanation()); // and it isn't paid for again at once

        OpenAI::assertSent(Chat::class, 2);
        $this->get('/currencies/solana')->assertOk()->assertDontSee('Investors should buy now');
    }

    public function test_groq_takes_over_while_openai_refuses_the_key(): void
    {
        OpenAI::fake([new ErrorException(['message' => 'Incorrect API key', 'code' => 'invalid_api_key'], new Response(401))]);
        $this->fakeGroq([Http::response($this->groqAnswer(self::GOOD))]);

        $this->assertSame(self::GOOD, $this->explanation()['text']);
        $this->assertWrittenTimes(1);
    }

    public function test_openai_alone_can_be_required(): void
    {
        config(['ai.explanations.providers' => ['openai'], 'openai.api_key' => null]);
        $this->fakeGroq([Http::response($this->groqAnswer(self::GOOD))]);

        $this->assertNull($this->explanation());
        $this->assertWrittenTimes(0);
    }

    public function test_the_page_works_without_any_ai_key(): void
    {
        config(['openai.api_key' => null, 'services.groq.api_key' => null]);

        $this->get('/currencies/solana')->assertOk()->assertDontSee('api/coins/solana/explanation', false);
        $this->assertNull($this->explanation());
    }

    public function test_small_moves_are_not_explained(): void
    {
        $fake = OpenAI::fake();
        $this->coin('Tether', 'USDT', 0.1);

        $this->assertNull($this->explanation('tether'));
        $fake->assertNothingSent();
    }

    public function test_the_daily_limit_covers_all_coins(): void
    {
        config(['ai.explanations.max_per_day' => 1]);
        OpenAI::fake([$this->answer(self::GOOD)]);
        $this->coin('Cardano', 'ADA', -9.0);

        $this->assertNotNull($this->explanation());
        $this->assertNull($this->explanation('cardano'));
        OpenAI::assertSent(Chat::class, 1);
    }

    public function test_an_explanation_of_a_rise_disappears_when_the_price_falls(): void
    {
        OpenAI::fake([$this->answer(self::GOOD)]);
        $this->explanation();

        $this->coin->update(['price_change_percentage_24h_in_currency' => -4]);

        $this->get('/currencies/solana')->assertOk()->assertDontSee(self::GOOD);
    }

    public function test_unknown_coins_answer_404(): void
    {
        $this->getJson('/api/coins/does-not-exist/explanation')->assertNotFound();
    }
}
