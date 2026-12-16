<?php

namespace App\Http\Controllers;

use App\Services\MarketTools;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;

/**
 * A small MCP server (https://modelcontextprotocol.io): lets AI agents read
 * the market data of this site. Tools only, read-only, no account, no
 * session; each POST gets one JSON answer.
 *
 * Speaks the current protocol, where every request carries its version, and
 * the two before it, which open with "initialize".
 */
class McpController extends Controller
{
    public const NAME = 'business.cryptoinfo/market-data';

    public const TITLE = 'CryptoInfo market data';

    public const VERSION = '1.0.0';

    public const DESCRIPTION = 'Live prices, rankings, market overview and news for about 250 cryptocurrencies. Read-only, free.';

    private const CURRENT = '2026-07-28';

    private const EARLIER = ['2025-11-25', '2025-06-18'];

    public const VERSIONS = [self::CURRENT, ...self::EARLIER];

    private const INSTRUCTIONS = 'Amounts are in US dollars and changes in percent. Prices are synced from CoinGecko about every 10 minutes; "as_of" says when. Only about 250 cryptocurrencies are tracked, so a coin that is not found may still exist. This is market data, not financial advice.';

    private const META = 'io.modelcontextprotocol/';

    private const CACHE_HINTS = ['ttlMs' => 3600000, 'cacheScope' => 'public'];

    public function __invoke(Request $request, MarketTools $tools): JsonResponse|Response
    {
        // Required by the protocol: no calls from the pages of other sites.
        $origin = $request->header('Origin');
        if ($origin !== null && parse_url($origin, PHP_URL_HOST) !== $request->getHost()) {
            return $this->error(null, -32600, 'This origin is not allowed.', 403);
        }

        $message = json_decode($request->getContent(), true);
        if ($message === null) {
            return $this->error(null, -32700, 'The body is not valid JSON.', 400);
        }
        if (! is_array($message) || ($message['jsonrpc'] ?? null) !== '2.0' || ! is_string($message['method'] ?? null) || ! is_array($message['params'] ?? [])) {
            return $this->error(null, -32600, 'The body must be one JSON-RPC 2.0 request.', 400);
        }

        // A notification: nothing to answer.
        if (! array_key_exists('id', $message)) {
            return response('', 202);
        }

        $id = $message['id'];
        $method = $message['method'];
        $params = $message['params'] ?? [];
        $meta = is_array($params['_meta'] ?? null) ? $params['_meta'] : [];
        $isCurrent = isset($meta[self::META.'protocolVersion']) || $request->header('MCP-Protocol-Version') === self::CURRENT;

        if ($problem = $isCurrent ? $this->checkCurrent($request, $id, $method, $params, $meta) : $this->checkEarlier($request, $id)) {
            return $problem;
        }

        if ($method === 'tools/call') {
            return $this->callTool($tools, $id, $params, $isCurrent);
        }

        $result = match ($method) {
            'initialize' => [
                'protocolVersion' => in_array($params['protocolVersion'] ?? null, self::EARLIER, true) ? $params['protocolVersion'] : self::EARLIER[0],
                'capabilities' => self::capabilities(),
                'serverInfo' => self::serverInfo(),
                'instructions' => self::INSTRUCTIONS,
            ],
            'server/discover' => ['supportedVersions' => self::VERSIONS, 'capabilities' => self::capabilities(), 'instructions' => self::INSTRUCTIONS, ...self::CACHE_HINTS],
            'tools/list' => ['tools' => MarketTools::definitions(), ...self::CACHE_HINTS],
            'ping' => [],
            default => null,
        };

        return $result === null
            ? $this->error($id, -32601, 'Method not found', $isCurrent ? 404 : 200)
            : $this->result($id, $result, $isCurrent);
    }

    /** @return array<string, object> */
    public static function capabilities(): array
    {
        return ['tools' => (object) []];
    }

    /** @return array<string, string> */
    public static function serverInfo(): array
    {
        return ['name' => self::NAME, 'title' => self::TITLE, 'version' => self::VERSION];
    }

    /** @param array<string, mixed> $params */
    private function callTool(MarketTools $tools, mixed $id, array $params, bool $isCurrent): JsonResponse
    {
        $name = $params['name'] ?? null;
        $arguments = $params['arguments'] ?? [];

        if (! is_string($name) || ! MarketTools::exists($name)) {
            return $this->error($id, -32602, 'Unknown tool', $isCurrent ? 400 : 200);
        }
        if (! is_array($arguments)) {
            return $this->error($id, -32602, '"arguments" must be an object', $isCurrent ? 400 : 200);
        }

        // A wrong argument is an answer for the agent, which can then correct it.
        try {
            $text = json_encode($tools->call($name, $arguments), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $failed = false;
        } catch (InvalidArgumentException $exception) {
            $text = $exception->getMessage();
            $failed = true;
        }

        return $this->result($id, ['content' => [['type' => 'text', 'text' => $text]], 'isError' => $failed], $isCurrent);
    }

    /**
     * The current protocol repeats the version, the method and the tool name
     * in the headers; they must match the body.
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $meta
     */
    private function checkCurrent(Request $request, mixed $id, string $method, array $params, array $meta): ?JsonResponse
    {
        $version = $meta[self::META.'protocolVersion'] ?? null;

        if (! is_string($version) || ! is_array($meta[self::META.'clientCapabilities'] ?? null)) {
            return $this->error($id, -32602, '"_meta" must give '.self::META.'protocolVersion and '.self::META.'clientCapabilities.', 400);
        }

        $expected = ['MCP-Protocol-Version' => $version, 'Mcp-Method' => $method];
        if ($method === 'tools/call') {
            $expected['Mcp-Name'] = $params['name'] ?? null;
        }

        foreach ($expected as $header => $value) {
            $sent = $request->header($header);
            if ($header === 'Mcp-Name' && preg_match('/^=\?base64\?(.*)\?=$/', (string) $sent, $encoded)) {
                $sent = base64_decode($encoded[1]);
            }
            if ($sent !== $value) {
                return $this->error($id, -32020, "Header mismatch: {$header} is missing or does not match the body.", 400);
            }
        }

        return $version === self::CURRENT ? null : $this->unsupported($id, $version);
    }

    /** Without the header, the request comes from a client older than it. */
    private function checkEarlier(Request $request, mixed $id): ?JsonResponse
    {
        $version = $request->header('MCP-Protocol-Version');

        return $version === null || in_array($version, [...self::EARLIER, '2025-03-26'], true) ? null : $this->unsupported($id, $version);
    }

    private function unsupported(mixed $id, string $version): JsonResponse
    {
        return $this->error($id, -32022, 'Unsupported protocol version', 400, ['supported' => self::VERSIONS, 'requested' => $version]);
    }

    /** @param array<string, mixed> $result */
    private function result(mixed $id, array $result, bool $isCurrent): JsonResponse
    {
        if ($isCurrent) {
            $result = ['resultType' => 'complete', ...$result, '_meta' => [self::META.'serverInfo' => self::serverInfo()]];
        }

        return $this->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => (object) $result]);
    }

    /** @param array<string, mixed>|null $data */
    private function error(mixed $id, int $code, string $message, int $status, ?array $data = null): JsonResponse
    {
        return $this->json(['jsonrpc' => '2.0', 'id' => $id, 'error' => array_filter(compact('code', 'message', 'data'), fn ($part): bool => $part !== null)], $status);
    }

    /** @param array<string, mixed> $body */
    private function json(array $body, int $status = 200): JsonResponse
    {
        return response()->json($body, $status, options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
