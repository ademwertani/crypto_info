<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\MoneyPage;
use App\Models\NewsPost;
use App\Services\GlobalMarketService;
use App\Services\HomeMarketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/** The files AI agents and crawlers look for. People use the pages. */
class AgentController extends Controller
{
    /**
     * What we allow: showing pages in search results, not training AI models
     * on them. See https://contentsignals.org.
     */
    public function robots(): Response
    {
        return $this->text(implode("\n", [
            'User-agent: *',
            'Content-Signal: search=yes, ai-train=no',
            'Disallow: /lang/',
            'Disallow: /api/',
            '',
            'Sitemap: '.url('/sitemap.xml'),
            '',
        ]));
    }

    /** The site in one page of links: https://llmstxt.org. */
    public function llms(): Response
    {
        return $this->text(view('agents.llms', [
            'tracked' => HomeMarketService::trackedCount(),
            'guides' => rescue(fn () => MoneyPage::query()->published()->latest('published_at')->limit(20)->get(['h1', 'slug']), collect()),
            'articles' => rescue(fn () => Article::query()->published()->latest('published_at')->limit(20)->get(['title', 'slug', 'excerpt']), collect()),
            'email' => config('services.organization.email'),
            'md' => self::escape(...),
        ])->render());
    }

    /** The homepage as Markdown: /index.md, or / with "Accept: text/markdown". */
    public function home(HomeMarketService $market, GlobalMarketService $global): Response
    {
        return $this->text(view('agents.home', [
            'market' => $market,
            'stats' => $global->getGlobalStats(),
            'news' => rescue(fn () => NewsPost::query()->published()->latest('published_at')->limit(5)->get(['title', 'slug', 'published_at']), collect()),
            'articles' => rescue(fn () => Article::query()->published()->latest('published_at')->limit(5)->get(['title', 'slug']), collect()),
            'md' => self::escape(...),
        ])->render(), 'text/markdown');
    }

    /**
     * Describes POST /mcp. The first fields follow the current format
     * (SEP-2127); serverInfo, transport and capabilities are those of the
     * earlier draft (SEP-1649), which many tools still look for.
     */
    public function serverCard(): JsonResponse
    {
        return $this->json([
            '$schema' => 'https://static.modelcontextprotocol.io/schemas/v1/server-card.schema.json',
            'name' => McpController::NAME,
            'title' => McpController::TITLE,
            'description' => McpController::DESCRIPTION,
            'version' => McpController::VERSION,
            'websiteUrl' => route('crypto.index'),
            'remotes' => [['type' => 'streamable-http', 'url' => route('mcp'), 'supportedProtocolVersions' => McpController::VERSIONS]],
            'serverInfo' => McpController::serverInfo(),
            'transport' => ['type' => 'streamable-http', 'endpoint' => route('mcp')],
            'capabilities' => McpController::capabilities(),
        ], 'application/json');
    }

    /** Where clients look for the card above, since SEP-2127. */
    public function catalog(): JsonResponse
    {
        return $this->json([
            'specVersion' => '1.0',
            'entries' => [[
                'identifier' => 'urn:air:cryptoinfo.business:mcp:market-data',
                'type' => 'application/mcp-server-card+json',
                'url' => route('agents.server-card'),
            ]],
        ], 'application/ai-catalog+json');
    }

    /** Titles come from the database: keep them from breaking a link or a table. */
    private static function escape(?string $text): string
    {
        return str_replace(['\\', '[', ']', '|', "\r", "\n"], ['\\\\', '\[', '\]', '\|', '', ' '], (string) $text);
    }

    private function text(string $body, string $type = 'text/plain'): Response
    {
        return response($body, 200, ['Content-Type' => $type.'; charset=UTF-8']);
    }

    /** @param array<string, mixed> $body */
    private function json(array $body, string $type): JsonResponse
    {
        return response()->json($body, 200, ['Content-Type' => $type, 'Access-Control-Allow-Origin' => '*'], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}
