@extends('layouts.app')
@inject('market', 'App\Services\HomeMarketService')
@php
    // The homepage proper: page 1, no search. The other pages are the table alone.
    $isHome = ! empty($stats) && $search === '';
    $heading = $isHome ? 'h2' : 'h1';
@endphp

@push('head')
    @vite(['resources/css/home.css', 'resources/js/home.js'])
@endpush

@if ($isHome)
@section('hero')
    @include('home.hero')
    <div class="page-width">@include('home.overview')</div>
@endsection
@endif

@section('content')

@if ($isHome && $market->coins()->isNotEmpty())
    @include('home.movers')
@endif

<section @class(['home-section' => $isHome]) id="prices" aria-labelledby="prices-title">
    <header class="section-head section-head-link">
        <div>
            <{{ $heading }} id="prices-title">{{ $search === '' ? __('market.today_prices') : __('home.results_for', ['query' => $search]) }}</{{ $heading }}>
            @if ($cryptos->isNotEmpty())
            <p>
                {{ __('market.showing', ['first' => $cryptos->firstItem(), 'last' => $cryptos->lastItem(), 'total' => number_format($cryptos->total())]) }}
                <span aria-hidden="true">·</span>
                <span x-show="$store.liveprices.binanceConnected" x-cloak class="text-up"><span class="live-dot me-1" aria-hidden="true"></span>{{ __('market.live_binance') }}</span>
                <span x-show="!$store.liveprices.binanceConnected && $store.liveprices.reverbConnected" x-cloak class="text-accent">{{ __('common.live') }}</span>
                <span x-show="!$store.liveprices.connected">{{ __('market.synced') }}</span>
            </p>
            @endif
        </div>
        <nav class="table-links" aria-label="{{ __('footer.market') }}">
            @if ($search !== '')
            <a href="{{ route('crypto.index') }}" class="chip"><x-ui.icon name="close" class="h-3.5 w-3.5" />{{ __('btn.clear') }}</a>
            @endif
            <a href="{{ route('market.gainers') }}" class="chip">{{ __('nav.gainers') }}</a>
            <a href="{{ route('market.losers') }}" class="chip">{{ __('nav.losers') }}</a>
            <a href="{{ route('market.trending') }}" class="chip">{{ __('nav.trending') }}</a>
            <a href="{{ route('crypto.compare', ['slugA' => 'bitcoin', 'slugB' => 'ethereum']) }}" class="chip">{{ __('nav.compare') }}</a>
        </nav>
    </header>

    @if ($cryptos->isEmpty())
    <div class="no-coins">
        <p>{{ $search === '' ? __('market.no_results') : __('home.search_empty') }}</p>
        @if ($search !== '')
        <a href="{{ route('crypto.index') }}" class="btn btn-secondary">{{ __('home.view_all') }}</a>
        @elseif (app()->isLocal())
        <p><code>php artisan app:fetch-crypto-data --env=local</code></p>
        @endif
    </div>
    @else
    @php $collapsed = $isHome && $cryptos->count() > 20; @endphp
    @include('home.table', ['collapsed' => $collapsed])

    <div class="table-foot">
        @if ($collapsed)
        <button type="button" class="btn btn-secondary" data-show-rows>{{ __('home.show_rows', ['count' => $cryptos->count()]) }}</button>
        <noscript><style>.coins[data-collapsed] tr { display: table-row !important } [data-show-rows] { display: none }</style></noscript>
        @endif
        @if ($cryptos->hasPages())
        {{ $cryptos->appends(['search' => $search])->links() }}
        @endif
    </div>
    @endif
</section>

@if ($isHome && ! empty($homeSections))
    @include('home.insights')
    @include('home.news', $homeSections)
    @include('home.learn', $homeSections)
@endif

@endsection

@push('scripts')
<script>
// A price that follows the live feed. Defined here, not in home.js: Alpine
// looks for it as soon as it starts.
function priceRow(slug, price, change24h) {
    return {
        price,
        change24h,
        flashClass: '',
        _timer: null,

        init() {
            // This row's own key only: a deep watcher on the whole store ran
            // every row on every tick and froze the page. Brackets because
            // slugs contain hyphens.
            this.$watch(`$store.liveprices.prices['${slug}']`, (live) => {
                if (!live || live.price === this.price) return;
                clearTimeout(this._timer);
                this.flashClass = live.price > this.price ? 'flash-up' : 'flash-down';
                this._timer = setTimeout(() => { this.flashClass = ''; }, 1100);
                this.price = live.price;
                this.change24h = live.change_24h;
            });
        },

        // Same rules as Cryptocurrency::formattedPrice() and components/change.blade.php.
        get formattedPrice() {
            const p = this.price;
            const decimals = p === 0 || p >= 1 ? 2 : p >= 0.01 ? 4 : p >= 0.00001 ? 6 : 10;
            return '$' + p.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
        },
        get rounded() { return Math.round(this.change24h * 100) / 100; },
        get changeTone() { return { 'tone-up': this.rounded > 0, 'tone-down': this.rounded < 0, 'tone-neutral': this.rounded === 0 }; },
        get changeSign() { return this.rounded > 0 ? '+' : this.rounded < 0 ? '−' : ''; },
        get changeLabel() { return Math.abs(this.rounded).toFixed(2) + '%'; },
    };
}
</script>
@endpush
