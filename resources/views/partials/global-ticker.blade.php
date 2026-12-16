{{--
    Global market ticker bar — injected at the very top of every page.
    $trackedCount is the number of coins this site follows; CoinGecko's own
    count of every coin in existence is not shown here, it read like ours.
--}}
@php
    $ticker = Cache::remember('global_ticker_stats', 300, function () {
        try {
            return app(\App\Services\GlobalMarketService::class)->getGlobalStats();
        } catch (\Throwable $e) {
            return [];
        }
    });
@endphp

<div class="border-b border-line bg-surface text-xs text-ink-muted">
    <div class="page-width flex h-8 items-center gap-x-5">
        @if ($trackedCount)
        <span class="whitespace-nowrap text-ink-soft">{{ __('home.tracked', ['count' => $trackedCount]) }}</span>
        @endif
        @if (! empty($ticker['total_market_cap']))
        <span class="hidden whitespace-nowrap sm:inline">{{ __('home.global_cap') }} <span class="figure font-semibold text-ink-soft"><x-money :value="$ticker['total_market_cap']" /></span></span>
        @endif
        <span class="ms-auto whitespace-nowrap font-medium text-up sm:hidden">{{ __('common.live') }}</span>
    </div>
</div>
