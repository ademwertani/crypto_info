{{-- Hero of the homepage (page 1, no search) --}}
@php
    $mcap   = !empty($stats['total_market_cap'])   ? '$' . number_format($stats['total_market_cap'] / 1e12, 2) . 'T'  : '—';
    $vol    = !empty($stats['total_volume_24h'])    ? '$' . number_format($stats['total_volume_24h'] / 1e9, 1)  . 'B'  : '—';
    $btcD   = !empty($stats['btc_dominance'])       ? number_format($stats['btc_dominance'], 1) . '%' : '—';
    $coins  = !empty($stats['active_cryptocurrencies']) ? number_format($stats['active_cryptocurrencies']) : '250+';
    $fng    = $stats['fng_value'] ?? null;
    $fngLbl = $stats['fng_classification'] ?? '';
    $fngColor = \App\Services\GlobalMarketService::fngColor($fng);
    $mcChg  = $stats['market_cap_change_24h'] ?? 0;
    $mcChgColor = $mcChg >= 0 ? 'text-up' : 'text-down';
    $mcChgSign  = $mcChg >= 0 ? '▲' : '▼';
@endphp

<x-hero.stage label="Market overview" class="mb-8">
    <div class="mb-4 flex flex-wrap items-center gap-x-3 gap-y-2">
        <x-ui.badge tone="accent" live>Real-Time Market Data</x-ui.badge>
        <span class="text-xs text-ink-faint">Updated every 10 min</span>
    </div>

    <h1 class="mb-4 text-4xl font-bold leading-[1.08] sm:text-5xl">
        Real-Time Crypto<br>Intelligence
    </h1>
    <p class="max-w-md text-base leading-relaxed text-ink-muted">
        Track live prices, market caps, volume and sentiment for <strong class="font-semibold text-ink">{{ $coins }} cryptocurrencies</strong>.
        Powered by CoinGecko · Free · No registration required.
    </p>

    <div class="mt-6 flex flex-wrap items-center gap-2">
        <span class="me-1 text-xs text-ink-faint">Quick:</span>
        @foreach([
            ['label' => '🔥 Trending',       'route' => 'market.trending'],
            ['label' => '📈 Top Gainers',     'route' => 'market.gainers'],
            ['label' => '📉 Top Losers',      'route' => 'market.losers'],
            ['label' => '🌍 Market Cap',      'route' => 'market.global-cap'],
            ['label' => '⚖️ Compare',         'route' => 'crypto.compare', 'params' => ['slugA' => 'bitcoin', 'slugB' => 'ethereum']],
        ] as $link)
            <a href="{{ route($link['route'], $link['params'] ?? []) }}" class="chip bg-surface">{{ $link['label'] }}</a>
        @endforeach
    </div>

    <x-slot:figures>
        <a href="{{ route('market.global-cap') }}" class="stage-tile" aria-label="Total market cap">
            <p class="label">Market Cap</p>
            <p class="figure mt-1 text-2xl font-bold">{{ $mcap }}</p>
            @if($mcChg != 0)
                <p class="mt-1 text-xs font-medium tabular-nums {{ $mcChgColor }}">{{ $mcChgSign }} {{ abs(round($mcChg, 1)) }}% (24h)</p>
            @endif
        </a>

        <div class="stage-tile">
            <p class="label">24h Volume</p>
            <p class="figure mt-1 text-2xl font-bold">{{ $vol }}</p>
            <p class="mt-1 text-xs text-ink-faint">Global trading</p>
        </div>

        <a href="{{ route('market.bitcoin-dominance') }}" class="stage-tile" aria-label="Bitcoin dominance">
            <p class="label">BTC Dominance</p>
            <p class="figure mt-1 text-2xl font-bold text-btc">{{ $btcD }}</p>
            <div class="mt-2.5 h-1 rounded-full bg-hover" aria-hidden="true">
                <div class="h-1 rounded-full bg-btc" style="width: {{ (float) ($stats['btc_dominance'] ?? 0) }}%"></div>
            </div>
        </a>

        <a href="{{ route('market.fear-greed') }}" class="stage-tile" aria-label="Fear and greed index: {{ $fng ?? 'not available' }}">
            <p class="label">Fear & Greed</p>
            <p class="figure mt-1 text-2xl font-bold {{ $fngColor }}">{{ $fng !== null ? $fng.'/100' : '—' }}</p>
            <p class="mt-1 text-xs font-medium {{ $fngColor }}">{{ $fngLbl }}</p>
        </a>
    </x-slot:figures>
</x-hero.stage>
