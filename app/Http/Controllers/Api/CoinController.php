<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cryptocurrency;
use App\Services\CoinExplanationService;
use App\Services\HomeMarketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CoinController extends Controller
{
    private const CACHE_TTL = 60;

    public function index(Request $request): JsonResponse
    {
        $page    = max(1, (int) $request->get('page', 1));
        $perPage = min(100, max(10, (int) $request->get('per_page', 50)));

        $cacheKey = "api_coins_{$page}_{$perPage}";

        $result = Cache::remember($cacheKey, self::CACHE_TTL, function () use ($perPage, $page) {
            $paginator = DB::table('cryptocurrencies')
                ->where('is_active', true)
                ->orderBy('market_cap_rank')
                ->paginate($perPage, ['*'], 'page', $page);

            return [
                'items' => $paginator->items(),
                'page'       => $paginator->currentPage(),
                'per_page'   => $paginator->perPage(),
                'total'      => $paginator->total(),
                'last_page'  => $paginator->lastPage(),
            ];
        });

        return response()->json([
            'data' => $result['items'],
            'meta' => [
                'page'       => $result['page'],
                'per_page'   => $result['per_page'],
                'total'      => $result['total'],
                'last_page'  => $result['last_page'],
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $coin = Cache::remember("api_coin_{$slug}", self::CACHE_TTL, fn () =>
            DB::table('cryptocurrencies')->where('slug', $slug)->first()
        );

        if (! $coin) {
            return response()->json(['error' => 'Coin not found'], 404);
        }

        return response()->json(['data' => $coin]);
    }

    /**
     * The "AI Analysis" of a coin page, written on demand. The page calls
     * this once it has loaded; null means there is nothing to show.
     */
    public function explanation(string $slug, CoinExplanationService $explanations): JsonResponse
    {
        $coin = Cryptocurrency::query()->firstWhere('slug', $slug);

        if (! $coin) {
            return response()->json(['error' => 'Coin not found'], 404);
        }

        $explanation = $explanations->generate($coin);

        return response()->json(['data' => $explanation ? [
            'text' => $explanation['text'],
            'generated_at' => $explanation['generated_at']->toIso8601String(),
        ] : null]);
    }

    public function gainers(): JsonResponse
    {
        $data = Cache::remember('api_gainers', self::CACHE_TTL, fn () =>
            DB::table('cryptocurrencies')
                ->where('is_active', true)
                ->whereNotNull('price_change_percentage_24h_in_currency')
                ->orderByDesc('price_change_percentage_24h_in_currency')
                ->limit(50)
                ->get()
        );

        return response()->json(['data' => $data]);
    }

    public function losers(): JsonResponse
    {
        $data = Cache::remember('api_losers', self::CACHE_TTL, fn () =>
            DB::table('cryptocurrencies')
                ->where('is_active', true)
                ->whereNotNull('price_change_percentage_24h_in_currency')
                ->orderBy('price_change_percentage_24h_in_currency')
                ->limit(50)
                ->get()
        );

        return response()->json(['data' => $data]);
    }

    /** Every tracked coin, largest first, as [slug, name, symbol, 24h change, logo]. */
    public function tracked(HomeMarketService $market): JsonResponse
    {
        return response()->json($market->coins()->map(fn (Cryptocurrency $coin): array => [
            $coin->slug, $coin->name, strtoupper($coin->symbol),
            $coin->price_change_percentage_24h_in_currency === null ? null : round($market->change($coin), 2),
            $coin->displayImageUrl(),
        ])->values(), 200, ['Cache-Control' => 'public, max-age=60'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function trending(): JsonResponse
    {
        $data = Cache::remember('api_trending', self::CACHE_TTL, fn () =>
            DB::table('cryptocurrencies')
                ->where('is_active', true)
                ->whereNotNull('total_volume')
                ->orderByDesc('total_volume')
                ->limit(20)
                ->get()
        );

        return response()->json(['data' => $data]);
    }
}
