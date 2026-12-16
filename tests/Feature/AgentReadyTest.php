<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Cryptocurrency;
use App\Models\MoneyPage;
use App\Models\NewsPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** What AI agents and crawlers read: robots.txt, llms.txt, Markdown, structured data and the MCP server. */
class AgentReadyTest extends TestCase
{
    use RefreshDatabase;

    private const META = [
        'io.modelcontextprotocol/protocolVersion' => '2026-07-28',
        'io.modelcontextprotocol/clientCapabilities' => [],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([['bitcoin', 'btc', 50000, -2.5], ['ethereum', 'eth', 1400, 1.25], ['solana', 'sol', 55.5, 8], ['sparse', 'spr', 0.0000012, null]] as $i => [$slug, $symbol, $price, $change]) {
            Cryptocurrency::create([
                'name' => ucfirst($slug), 'symbol' => $symbol, 'slug' => $slug, 'market_cap_rank' => $i + 1, 'current_price' => $price,
                'market_cap' => 1e9 / ($i + 1), 'total_volume' => 1e6 * ($i + 1), 'price_change_percentage_24h_in_currency' => $change,
            ]);
        }
        Cryptocurrency::create(['name' => 'Gone', 'symbol' => 'gone', 'slug' => 'gone', 'market_cap_rank' => 9, 'current_price' => 1, 'is_active' => false]);
    }

    /** @return array<mixed> The nodes of the structured data of a page, by type. */
    private function graph(TestResponse $response): array
    {
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $found);
        $data = json_decode($found[1], true, flags: JSON_THROW_ON_ERROR);

        return collect($data['@graph'] ?? [$data])->keyBy('@type')->all();
    }

    /** @param array<string, mixed> $params */
    private function earlier(string $method, array $params = []): TestResponse
    {
        return $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params], ['MCP-Protocol-Version' => '2025-11-25']);
    }

    /**
     * @param  array<string, mixed>  $params
     * @param  array<string, string>  $headers
     */
    private function current(string $method, array $params = [], array $headers = []): TestResponse
    {
        return $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 'a', 'method' => $method, 'params' => [...$params, '_meta' => self::META]], [
            'MCP-Protocol-Version' => '2026-07-28', 'Mcp-Method' => $method, ...(isset($params['name']) ? ['Mcp-Name' => $params['name']] : []), ...$headers,
        ]);
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function tool(string $name, array $arguments = []): array
    {
        $response = $this->earlier('tools/call', ['name' => $name, 'arguments' => $arguments])->assertOk()->assertJsonPath('result.isError', false);

        return json_decode($response->json('result.content.0.text'), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_robots_says_how_the_content_may_be_used(): void
    {
        $response = $this->get('/robots.txt')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertStringStartsWith('text/plain', $response->headers->get('Content-Type'));
        $this->assertSame("User-agent: *\nContent-Signal: search=yes, ai-train=no\nDisallow: /lang/\nDisallow: /api/\n\nSitemap: ".url('/sitemap.xml')."\n", $response->getContent());
        $this->assertEmpty($response->headers->getCookies());
    }

    public function test_llms_txt_links_the_key_pages(): void
    {
        Article::create(['title' => 'Wallets [a guide]', 'slug' => 'wallets', 'excerpt' => 'Keep it safe.', 'sections' => [], 'status' => 'published', 'published_at' => now()->subDay()]);
        Article::create(['title' => 'A draft', 'slug' => 'a-draft', 'sections' => [], 'status' => 'draft']);

        MoneyPage::create(['slug' => 'best-exchanges', 'type' => 'best_list', 'cluster' => 'exchanges', 'h1' => 'Best exchanges', 'intro_html' => '<p>Intro</p>', 'body_html' => '<p>Text</p>', 'status' => 'published', 'published_at' => now()->subDay()]);

        $response = $this->get('/llms.txt')->assertOk()
            ->assertSee('[Best exchanges]('.route('guides.show', 'best-exchanges').')', false)
            ->assertSee('# CryptoInfo', false)
            ->assertSee('It tracks 4 cryptocurrencies')
            ->assertSee('[Wallets \[a guide\]]('.route('blog.show', 'wallets').'): Keep it safe.', false)
            ->assertSee(route('mcp'), false)
            ->assertDontSee('A draft');

        preg_match_all('/\]\((http[^)]+)\)/', $response->getContent(), $links);
        $this->assertGreaterThan(15, count($links[1]));
        foreach (array_unique($links[1]) as $link) {
            $this->get($link)->assertOk();
        }
    }

    public function test_the_homepage_is_served_as_markdown_to_those_who_ask(): void
    {
        NewsPost::create(['title' => 'Big | news', 'content' => 'Text', 'category' => 'market', 'status' => 'published', 'published_at' => now()->subHour()]);

        foreach ([['/', ['Accept' => 'text/markdown']], ['/', ['Accept' => 'text/markdown, text/html;q=0.8']], ['/index.md', []]] as [$url, $headers]) {
            $response = $this->get($url, $headers)->assertOk()
                ->assertSee('| 1 | [Bitcoin]('.route('crypto.show', 'bitcoin').') (BTC) | $50,000.00 | -2.50% |', false)
                ->assertSee('Big \| news', false)
                ->assertSee('Fear & Greed Index: 30/100 (Fear)', false)
                ->assertDontSee('/currencies/gone', false)
                ->assertDontSee('<', false);

            $this->assertStringStartsWith('text/markdown', $response->headers->get('Content-Type'));
            $this->assertLessThan(12000, strlen($response->getContent()));
        }
    }

    public function test_browsers_still_get_the_page(): void
    {
        foreach (['text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8', '*/*', 'text/html, text/markdown;q=0.5'] as $accept) {
            $this->get('/', ['Accept' => $accept])->assertOk()->assertSee('<!DOCTYPE html>', false);
        }

        // The Markdown version is the homepage, not a page of results.
        $this->get('/?search=bitcoin', ['Accept' => 'text/markdown'])->assertOk()->assertSee('<!DOCTYPE html>', false);
    }

    public function test_the_homepage_advertises_the_files_for_agents(): void
    {
        foreach (['text/html', 'text/markdown'] as $accept) {
            $response = $this->get('/', ['Accept' => $accept])->assertOk();
            $this->assertContains('Accept', $response->baseResponse->getVary());

            preg_match_all('/<([^>]+)>; rel="[a-z-]+"; type="([a-z\/]+)"/', $response->headers->get('Link'), $links, PREG_SET_ORDER);
            $this->assertCount(3, $links);
            foreach ($links as [, $url, $type]) {
                $this->assertStringStartsWith($type, $this->get($url)->assertOk()->headers->get('Content-Type'));
            }
        }
    }

    public function test_the_structured_data_describes_the_organization_the_site_and_the_list(): void
    {
        config(['services.organization.email' => 'hello@example.com', 'services.organization.same_as' => []]);
        $graph = $this->graph($this->get('/'));

        $this->assertEqualsCanonicalizing(['Organization', 'WebSite', 'CollectionPage', 'WebApplication', 'ItemList'], array_keys($graph));
        $this->assertSame('hello@example.com', $graph['Organization']['email']);
        $this->assertSame(route('pages.contact'), $graph['Organization']['contactPoint']['url']);
        $this->assertSame($graph['Organization']['@id'], $graph['WebSite']['publisher']['@id']);
        $this->assertSame(['Bitcoin', 'Ethereum', 'Solana', 'Sparse'], array_column($graph['ItemList']['itemListElement'], 'name'));

        // No profile is declared unless the .env file names one.
        $this->assertArrayNotHasKey('sameAs', $graph['Organization']);
        config(['services.organization.same_as' => ['https://x.com/example']]);
        $this->assertSame(['https://x.com/example'], $this->graph($this->get('/'))['Organization']['sameAs']);
    }

    public function test_the_contact_page_is_linked_and_gives_the_address(): void
    {
        config(['services.organization.email' => 'hello@example.com']);

        $this->get('/')->assertSee('href="'.route('pages.contact').'"', false);
        $this->get('/sitemap.xml')->assertSee(route('pages.contact'), false);

        foreach (['en', 'fr', 'ar', 'es', 'de', 'pt'] as $locale) {
            $this->get("/lang/{$locale}");
            $page = $this->get('/contact')->assertOk()
                ->assertSee('href="mailto:hello@example.com"', false)
                ->assertSee(__('contact.title', [], $locale))
                ->assertSee(route('pages.privacy'), false);
            $this->assertDoesNotMatchRegularExpression('/>\s*(contact|footer|pages)\.[a-z_]+\s*</', $page->getContent(), $locale);
        }
    }

    public function test_the_homepage_stays_light(): void
    {
        foreach (range(10, 60) as $rank) {
            Cryptocurrency::create([
                'name' => "Coin {$rank}", 'symbol' => "c{$rank}", 'slug' => "coin-{$rank}", 'market_cap_rank' => $rank, 'current_price' => 1.5,
                'market_cap' => 1e6, 'total_volume' => 1e6, 'price_change_percentage_24h_in_currency' => 1, 'price_change_percentage_1h_in_currency' => 1, 'price_change_percentage_7d_in_currency' => 1,
                'sparkline_7d' => array_map(fn (int $i): float => 1.5 + sin($i), range(1, 168)),
            ]);
        }

        // About four characters per token: 50 rows in at most 35,000 tokens. It was 128,000.
        $this->assertLessThan(140000, strlen($this->get('/')->assertOk()->getContent()));
    }

    public function test_the_search_gets_its_list_of_coins(): void
    {
        $this->getJson('/api/tracked-coins')->assertOk()->assertJsonCount(4)
            ->assertJsonPath('0', ['bitcoin', 'Bitcoin', 'BTC', -2.5, null])
            ->assertJsonPath('3.3', null);
    }

    public function test_the_server_card_matches_the_server(): void
    {
        $card = $this->get('/.well-known/mcp/server-card.json')->assertOk()->assertHeader('Access-Control-Allow-Origin', '*')->json();
        $discovered = $this->current('server/discover')->assertOk()->json('result');

        $this->assertSame(route('mcp'), $card['remotes'][0]['url']);
        $this->assertSame(route('mcp'), $card['transport']['endpoint']);
        $this->assertSame($discovered['supportedVersions'], $card['remotes'][0]['supportedProtocolVersions']);
        $this->assertSame($discovered['_meta']['io.modelcontextprotocol/serverInfo'], $card['serverInfo']);
        $this->assertSame([$card['serverInfo']['name'], $card['serverInfo']['version']], [$card['name'], $card['version']]);
        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9.-]+\/[a-zA-Z0-9._-]+$/', $card['name']);
        $this->assertLessThanOrEqual(100, strlen($card['description']));

        $this->get('/.well-known/ai-catalog.json')->assertOk()->assertJsonPath('entries.0.url', route('agents.server-card'));
    }

    public function test_a_client_of_the_earlier_protocol_can_connect(): void
    {
        $this->earlier('initialize', ['protocolVersion' => '2025-06-18', 'capabilities' => [], 'clientInfo' => ['name' => 'test', 'version' => '1']])
            ->assertOk()->assertJsonPath('result.protocolVersion', '2025-06-18')->assertJsonPath('result.serverInfo.version', '1.0.0')->assertJsonMissingPath('result.resultType');
        $this->earlier('initialize', ['protocolVersion' => '2030-01-01'])->assertJsonPath('result.protocolVersion', '2025-11-25');
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'])->assertStatus(202)->assertContent('');

        $tools = $this->earlier('tools/list')->assertOk();
        $this->assertSame(['search_coins', 'get_coin', 'list_coins', 'get_market_overview', 'get_latest_news'], array_column($tools->json('result.tools'), 'name'));
        $this->assertStringContainsString('"capabilities":{"tools":{}}', $this->earlier('initialize')->getContent());
        $this->assertSame('{"jsonrpc":"2.0","id":1,"result":{}}', $this->earlier('ping')->getContent());
        $this->earlier('resources/list')->assertOk()->assertJsonPath('error.code', -32601);
    }

    public function test_a_client_of_the_current_protocol_can_connect(): void
    {
        $this->current('tools/list')->assertOk()->assertJsonPath('result.resultType', 'complete')->assertJsonPath('result.cacheScope', 'public')->assertJsonCount(5, 'result.tools');
        $this->current('tools/call', ['name' => 'get_coin', 'arguments' => ['coin' => 'btc']])->assertOk()->assertJsonPath('result.isError', false);
        $this->current('tools/call', ['name' => 'get_coin', 'arguments' => ['coin' => 'btc']], ['Mcp-Name' => '=?base64?'.base64_encode('get_coin').'?='])->assertOk();

        $this->current('tools/call', ['name' => 'get_coin'], ['Mcp-Name' => 'list_coins'])->assertStatus(400)->assertJsonPath('error.code', -32020);
        $this->current('tools/list', headers: ['Mcp-Method' => 'ping'])->assertStatus(400)->assertJsonPath('error.code', -32020);
        $this->current('resources/list')->assertNotFound()->assertJsonPath('error.code', -32601);
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], ['MCP-Protocol-Version' => '1900-01-01'])
            ->assertStatus(400)->assertJsonPath('error.code', -32022)->assertJsonPath('error.data.supported.0', '2026-07-28');
    }

    public function test_bad_requests_get_a_clear_answer(): void
    {
        $this->call('POST', '/mcp', content: '{oops')->assertStatus(400)->assertJsonPath('error.code', -32700);
        $this->postJson('/mcp', [['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping']])->assertStatus(400)->assertJsonPath('error.code', -32600);
        $this->earlier('tools/call', ['name' => 'drop_table'])->assertJsonPath('error.code', -32602);
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'], ['Origin' => 'https://elsewhere.example'])->assertForbidden();
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'], ['Origin' => url('/')])->assertOk();
        $this->get('/mcp')->assertStatus(405);

        foreach ([['get_coin', ['coin' => 'gone']], ['get_coin', []], ['search_coins', ['query' => ' ']], ['list_coins', ['sort' => 'luck']], ['list_coins', ['limit' => 5000]], ['get_latest_news', ['limit' => 'all']]] as [$name, $arguments]) {
            $this->earlier('tools/call', compact('name', 'arguments'))->assertOk()->assertJsonPath('result.isError', true);
        }
    }

    public function test_the_tools_answer_with_the_figures_of_the_database(): void
    {
        NewsPost::create(['title' => 'Fresh', 'excerpt' => 'Short', 'content' => 'Text', 'category' => 'market', 'status' => 'published', 'published_at' => now()->subHour()]);
        NewsPost::create(['title' => 'Draft', 'content' => 'Text', 'category' => 'market', 'status' => 'draft']);

        $bitcoin = $this->tool('get_coin', ['coin' => 'BTC']);
        $this->assertSame(['bitcoin', 'Bitcoin', 'BTC', 1], [$bitcoin['id'], $bitcoin['name'], $bitcoin['symbol'], $bitcoin['rank']]);
        $this->assertEquals([50000, -2.5, null], [$bitcoin['price_usd'], $bitcoin['change_24h_percent'], $bitcoin['max_supply']]);

        $slugs = fn (array $answer): array => array_column($answer['coins'], 'id');
        $this->assertSame(['solana'], $slugs($this->tool('search_coins', ['query' => 'Sol'])));
        $this->assertSame([], $slugs($this->tool('search_coins', ['query' => 'gone'])));
        $this->assertSame(['bitcoin', 'ethereum'], $slugs($this->tool('list_coins', ['limit' => 2])));
        $this->assertSame(['solana', 'ethereum', 'bitcoin'], $slugs($this->tool('list_coins', ['sort' => 'gainers'])));
        $this->assertSame(['bitcoin', 'ethereum', 'solana'], $slugs($this->tool('list_coins', ['sort' => 'losers'])));
        $this->assertSame('sparse', $slugs($this->tool('list_coins', ['sort' => 'volume']))[0]);

        $overview = $this->tool('get_market_overview');
        $this->assertEquals([2.0e12, 30, 4, 2, 1], [$overview['global_market_cap_usd'], $overview['fear_and_greed_index'], $overview['tracked_coins'], $overview['tracked_coins_up_24h'], $overview['tracked_coins_down_24h']]);

        $this->assertSame(['Fresh'], array_column($this->tool('get_latest_news')['articles'], 'title'));
    }
}
