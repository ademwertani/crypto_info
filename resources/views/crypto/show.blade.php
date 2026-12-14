@extends('layouts.app')

@section('content')

<div class="lg:grid lg:grid-cols-[1fr_280px] lg:gap-8">

{{-- ── Main column ──────────────────────────────────────────────────────── --}}
<div class="min-w-0">

    {{-- Breadcrumb --}}
    <nav class="mb-4 flex items-center gap-2 text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('crypto.index') }}" class="hover:text-white transition">Market</a>
        <span aria-hidden="true">/</span>
        <span class="text-slate-300">{{ $crypto->name }}</span>
    </nav>

    {{-- Header: name + live price --}}
    <div class="mb-6 flex flex-wrap items-start gap-4"
         data-live-price
         x-data="coinDetail('{{ $crypto->slug }}', {{ (float)$crypto->current_price }}, {{ (float)($crypto->price_change_percentage_24h_in_currency ?? 0) }})"
         x-init="init()">

        <div class="flex items-center gap-3">
            @if ($crypto->image_url)
                {{-- Eager (no loading="lazy") — this is above the fold. --}}
                <img src="{{ $crypto->displayImageUrl() }}" alt="{{ e($crypto->name) }}" class="h-12 w-12 rounded-full" width="48" height="48">
            @endif
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-2xl font-extrabold text-white">{{ e($crypto->name) }}</h1>
                    <span class="rounded-md bg-slate-800 px-2 py-0.5 text-xs font-bold text-slate-400 uppercase">{{ e($crypto->symbol) }}</span>
                    @if($crypto->market_cap_rank)
                        <span class="rounded-md bg-blue-950/50 border border-blue-800/30 px-2 py-0.5 text-xs font-semibold text-blue-400">#{{ $crypto->market_cap_rank }}</span>
                    @endif
                    <x-watchlist-star :crypto-id="$crypto->id" :favorited="$isFavorited" size="h-5 w-5" />
                </div>
                <div class="flex items-center gap-3 mt-1">
                    {{-- Binance connected indicator --}}
                    <span x-show="$store.liveprices.binanceConnected" x-cloak
                          class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-400">
                        <span class="relative flex h-1.5 w-1.5">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-emerald-500"></span>
                        </span>
                        Live · Binance
                    </span>
                    <a href="{{ route('crypto.compare', ['slugA' => $crypto->slug, 'slugB' => 'bitcoin']) }}"
                       class="text-[10px] text-slate-500 hover:text-blue-400 transition">⚖️ Compare</a>
                </div>
            </div>
        </div>

        {{-- Live price block --}}
        <div class="ml-auto text-right">
            <p class="text-4xl font-black text-white tabular-nums transition-all"
               :class="flashClass"
               x-text="formattedPrice">
            </p>
            <div class="flex items-center justify-end gap-2 mt-1">
                <span :class="change24hColor" class="text-sm font-semibold tabular-nums" x-text="change24hLabel"></span>
                <span class="text-xs text-slate-500">24h</span>
            </div>
            @if($crypto->high_24h && $crypto->low_24h)
            <p class="text-xs text-slate-600 mt-1 tabular-nums">
                H: ${{ number_format((float)$crypto->high_24h, (float)$crypto->high_24h >= 1 ? 2 : 6) }}
                &nbsp;·&nbsp;
                L: ${{ number_format((float)$crypto->low_24h, (float)$crypto->low_24h >= 1 ? 2 : 6) }}
            </p>
            @endif
        </div>
    </div>

    {{-- Left the top 250: say so, or the last known price looks live --}}
    @if ($crypto->is_active === false)
    <p class="mb-6 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200" role="note">
        {{ __('crypto.inactive_notice', ['date' => $crypto->updated_at?->translatedFormat('j F Y') ?? '—']) }}
    </p>
    @endif

    {{-- Compare actions --}}
    <div class="flex flex-wrap gap-2 mb-6">
        <a href="{{ route('crypto.compare', ['slugA' => $crypto->slug, 'slugB' => 'bitcoin']) }}"
           class="flex items-center gap-1.5 rounded-lg border border-slate-700 px-4 py-2 text-sm font-medium text-slate-300 hover:border-blue-500 hover:text-white transition">
            ⚖️ vs Bitcoin
        </a>
        <a href="{{ route('crypto.compare', ['slugA' => $crypto->slug, 'slugB' => 'ethereum']) }}"
           class="flex items-center gap-1.5 rounded-lg border border-slate-700 px-4 py-2 text-sm font-medium text-slate-300 hover:border-blue-500 hover:text-white transition">
            ⚖️ vs Ethereum
        </a>
    </div>

    {{-- Buy guide CTA --}}
    @if ($buyGuide)
    <a href="{{ route('guides.show', $buyGuide->slug) }}"
       class="mb-6 flex items-center justify-between gap-3 rounded-xl border border-blue-800/40 bg-blue-950/30 p-4 hover:border-blue-600/60 transition">
        <span class="text-sm text-slate-300">
            <span class="font-semibold text-white">{{ $buyGuide->h1 }}</span>
        </span>
        <span class="shrink-0 text-sm font-semibold text-blue-400">{{ __('guides.read_guide') }} →</span>
    </a>
    @endif

    {{-- AI explanation. When none is stored yet, the browser asks for one
         after the page has loaded; the card disappears if there is none. --}}
    @if ($aiExplanation || $requestExplanation)
    <div class="mb-6 rounded-xl border border-blue-800/40 bg-blue-950/30 p-4" id="ai-analysis"
        @if ($requestExplanation)
            x-data="aiExplanation('{{ route('api.coins.explanation', $crypto->slug, false) }}')" x-show="! failed"
        @endif>
        <p class="mb-1 text-xs font-semibold uppercase tracking-wider text-blue-400">AI Analysis</p>
        @if ($aiExplanation)
        <p class="text-sm text-slate-300 leading-relaxed">{{ $aiExplanation['text'] }}</p>
        @else
        <div x-show="! text" class="animate-pulse space-y-2 py-1" aria-hidden="true">
            <div class="h-3 w-full rounded bg-slate-800"></div>
            <div class="h-3 w-4/5 rounded bg-slate-800"></div>
        </div>
        <p class="text-sm text-slate-300 leading-relaxed" x-show="text" x-text="text" x-cloak></p>
        @endif
        <p class="mt-2 text-xs text-slate-600">Generated by AI · Not financial advice</p>
    </div>
    @endif

    {{-- ── Chart ─────────────────────────────────────────────────────────── --}}
    <div class="mb-6 rounded-xl border border-slate-800 bg-slate-900 overflow-hidden" id="chart-wrapper">
        {{-- Chart toolbar --}}
        <div class="flex items-center gap-3 border-b border-slate-800 px-4 py-2.5 flex-wrap">
            {{-- Chart type toggle --}}
            <div class="flex rounded-lg overflow-hidden border border-slate-700 text-xs">
                <button id="type-area" onclick="setChartType('area')"
                        class="px-3 py-1.5 bg-blue-600 text-white font-medium transition">{{ __('chart.area') }}</button>
                <button id="type-candle" onclick="setChartType('candle')"
                        class="px-3 py-1.5 text-slate-400 hover:bg-slate-700 hover:text-white transition">{{ __('chart.candle') }}</button>
            </div>

            {{-- Timeframes --}}
            <div class="flex gap-0.5 ml-auto flex-wrap">
                @foreach(['1H','4H','1D','1W','1M','3M','1Y','ALL'] as $tf)
                <button onclick="setTimeframe('{{ $tf }}')" id="tf-{{ $tf }}"
                        class="tf-btn rounded-md px-2.5 py-1 text-xs font-medium text-slate-400 hover:bg-slate-700 hover:text-white transition {{ $tf === '1W' ? 'bg-slate-700 text-white' : '' }}">
                    {{ $tf }}
                </button>
                @endforeach
            </div>
        </div>

        {{-- Crosshair info bar --}}
        <div id="chart-info" class="flex items-center gap-4 px-4 py-1.5 text-xs text-slate-500 border-b border-slate-800/60 min-h-[28px]">
            <span id="info-date"></span>
            <span id="info-price" class="text-slate-300 font-medium tabular-nums"></span>
            <span id="info-change" class="tabular-nums"></span>
            <span id="info-vol" class="ml-auto tabular-nums"></span>
        </div>

        {{-- Price chart --}}
        <div class="relative">
            <p id="chart-note" role="status" class="pointer-events-none absolute start-4 top-3 z-10 max-w-[70%] text-xs text-slate-500"></p>
            <div id="price-chart" class="h-[340px] w-full"></div>
        </div>

        {{-- Volume chart --}}
        <div id="vol-chart" class="h-[80px] w-full border-t border-slate-800/40"></div>
    </div>

    {{-- Affiliate CTA — mobile: compact block right after the chart. Desktop
         equivalent is the sticky sidebar block below; only one is ever
         visible at a time (see components.affiliate-cta). --}}
    <x-affiliate-cta :coin="$crypto" variant="mobile" />

    {{-- Stats grid --}}
    <div class="mb-6 grid grid-cols-2 sm:grid-cols-3 gap-3">
        @php
        $statItems = [
            [__('stats.market_cap'),  $crypto->market_cap           ? '$'.number_format((float)$crypto->market_cap/1e9,2).'B'     : '—'],
            [__('stats.volume_24h'),  $crypto->total_volume         ? '$'.number_format((float)$crypto->total_volume/1e9,2).'B'   : '—'],
            [__('stats.circulating'), $crypto->circulating_supply   ? number_format((float)$crypto->circulating_supply/1e6,2).'M '.e($crypto->symbol) : '—'],
            [__('stats.max_supply'),  $crypto->max_supply           ? number_format((float)$crypto->max_supply/1e6,2).'M'         : '∞'],
            [__('stats.high_24h'),    $crypto->high_24h             ? '$'.number_format((float)$crypto->high_24h, (float)$crypto->high_24h >= 1 ? 2 : 6) : '—'],
            [__('stats.low_24h'),     $crypto->low_24h              ? '$'.number_format((float)$crypto->low_24h, (float)$crypto->low_24h >= 1 ? 2 : 6)  : '—'],
            [__('stats.ath'),         $crypto->ath                  ? '$'.number_format((float)$crypto->ath, (float)$crypto->ath >= 1 ? 2 : 6)           : '—'],
            [__('stats.ath_change'),  $crypto->ath_change_percentage !== null ? number_format((float)$crypto->ath_change_percentage,2).'%' : '—'],
            [__('stats.rank'),        $crypto->market_cap_rank      ? '#'.$crypto->market_cap_rank                                : '—'],
        ];
        @endphp
        @foreach ($statItems as [$label, $value])
        <div class="glass stat-card rounded-xl px-4 py-3">
            <p class="text-xs text-slate-500 mb-0.5">{{ $label }}</p>
            <p class="font-semibold text-white tabular-nums">{{ $value }}</p>
        </div>
        @endforeach
    </div>

    {{-- Price change badges --}}
    <div class="mb-6 glass rounded-xl px-6 py-4">
        <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Price Change</p>
        <div class="grid grid-cols-3 gap-4 text-center">
            @foreach([
                ['1h',  $crypto->price_change_percentage_1h_in_currency],
                ['24h', $crypto->price_change_percentage_24h_in_currency],
                ['7d',  $crypto->price_change_percentage_7d_in_currency]
            ] as [$period, $val])
            <div>
                <p class="text-xs text-slate-500 mb-1.5">{{ $period }}</p>
                @if ($val !== null) <x-percent-badge :value="$val" />
                @else <span class="text-slate-600">—</span> @endif
            </div>
            @endforeach
        </div>
    </div>

    {{-- Description --}}
    @if ($crypto->description)
    <div class="glass rounded-xl px-6 py-5">
        <h2 class="mb-3 font-semibold text-white">About {{ e($crypto->name) }}</h2>
        <div class="text-sm text-slate-400 leading-relaxed line-clamp-[12]" id="coin-desc">
            {!! nl2br(e($crypto->description)) !!}
        </div>
        <button onclick="document.getElementById('coin-desc').classList.toggle('line-clamp-[12]')"
                class="mt-2 text-xs text-blue-400 hover:underline">Show more / less</button>
    </div>
    @endif

    {{-- Similar market cap — plain crawlable links, gives every crypto page
         mutual internal links regardless of whether any guide/article
         happens to mention it (see App\Http\Controllers\CryptoController::show()). --}}
    @if ($relatedCoins->isNotEmpty())
    <div class="mt-6 glass rounded-xl px-6 py-5">
        <h2 class="mb-3 font-semibold text-white">{{ __('crypto.similar_market_cap') }}</h2>
        <div class="flex flex-wrap gap-2">
            @foreach ($relatedCoins as $related)
                <a href="{{ route('crypto.show', $related->slug) }}"
                   class="flex items-center gap-2 rounded-lg border border-slate-700 px-3 py-2 text-sm text-slate-300 hover:border-blue-500 hover:text-white transition">
                    @if ($related->image_url)
                        <img src="{{ $related->displayImageUrl() }}" alt="{{ e($related->name) }}" class="h-5 w-5 rounded-full" width="20" height="20" loading="lazy">
                    @endif
                    {{ $related->name }}
                    <span class="text-xs text-slate-500 uppercase">{{ $related->symbol }}</span>
                </a>
            @endforeach
        </div>
    </div>
    @endif

    <div class="mt-6">
        @include('partials.content-disclaimer')
    </div>

</div>

{{-- ── Sidebar ───────────────────────────────────────────────────────────── --}}
{{-- Sticky as a whole: when only the CTA was, it slid over the links below it. --}}
<aside class="mt-8 lg:mt-0 space-y-4 lg:sticky lg:top-20 lg:self-start">

    {{-- Affiliate CTA — desktop: sidebar block. Mobile equivalent renders
         inline after the chart (see above); only one is ever visible at a
         time. --}}
    <x-affiliate-cta :coin="$crypto" variant="sidebar" />

    {{-- Quick links --}}
    <div class="glass rounded-xl p-4">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">Explore</p>
        <div class="space-y-1.5 text-sm">
            <a href="{{ route('market.gainers') }}" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-400 hover:text-white transition">
                <span>Top Gainers</span><span class="text-emerald-400">→</span>
            </a>
            <a href="{{ route('market.losers') }}" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-400 hover:text-white transition">
                <span>Top Losers</span><span class="text-red-400">→</span>
            </a>
            <a href="{{ route('market.fear-greed') }}" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-400 hover:text-white transition">
                <span>Fear &amp; Greed</span><span class="text-orange-400">→</span>
            </a>
            <a href="{{ route('market.bitcoin-dominance') }}" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-400 hover:text-white transition">
                <span>BTC Dominance</span><span class="text-orange-400">→</span>
            </a>
        </div>
    </div>

</aside>

</div>
@endsection

@push('scripts')
{{-- Bundled via Vite instead of unpkg.com — see resources/js/coin-chart.js.
     It's a module script (deferred by spec), so the classic script below
     waits for its "lightweight-charts-ready" event rather than assuming
     load order. --}}
@vite(['resources/js/coin-chart.js'])
<script>
// ── Live price Alpine component ───────────────────────────────────────────
function coinDetail(slug, initialPrice, initialChange24h) {
    return {
        slug,
        price:      initialPrice,
        change24h:  initialChange24h,
        flashClass: '',
        _timer:     null,

        init() {
            // Watch this coin's own key only — see the identical fix (and
            // full rationale) in crypto/index.blade.php's priceRow(); with
            // 50 rows on the homepage this was severe enough to hang the
            // page, and the same deep-watch-on-a-shared-object cost applies
            // here too, just with a single row instead of fifty.
            this.$watch(`$store.liveprices.prices['${this.slug}']`, (live) => {
                if (!live) return;
                const prev = this.price;
                if (live.price !== prev) {
                    const cls = live.price > prev ? 'flash-up' : 'flash-down';
                    clearTimeout(this._timer);
                    this.flashClass = cls;
                    this._timer = setTimeout(() => { this.flashClass = ''; }, 1100);
                    this.price     = live.price;
                    this.change24h = live.change_24h;
                }
            });
        },

        get formattedPrice() {
            const p = this.price;
            if (!p) return '$0.00';
            if (p < 0.0001) return '$' + p.toFixed(8);
            if (p < 0.01)   return '$' + p.toFixed(6);
            if (p < 1)      return '$' + p.toFixed(4);
            return '$' + p.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        get change24hColor() { return this.change24h >= 0 ? 'text-emerald-400' : 'text-red-400'; },
        get change24hLabel() {
            const sign = this.change24h >= 0 ? '▲' : '▼';
            return `${sign} ${Math.abs(this.change24h).toFixed(2)}%`;
        },
    };
}

// ── AI explanation, written on demand ─────────────────────────────────────
function aiExplanation(url) {
    return {
        text:   '',
        failed: false,

        async init() {
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                this.text = response.ok ? ((await response.json()).data?.text ?? '') : '';
            } catch (_) {
                // Offline or interrupted: same as "nothing to show".
            }
            this.failed = this.text === '';
        },
    };
}

// ── Lightweight Charts setup ──────────────────────────────────────────────
const COIN_SLUG = '{{ $crypto->slug }}';

const TF_MAP = {
    '1H':  { days: 1,     interval: ''       },  // CoinGecko auto 5-min for ≤1 day (minutely unsupported on free tier)
    '4H':  { days: 2,     interval: ''       },  // auto for 2 days
    '1D':  { days: 1,     interval: 'hourly' },
    '1W':  { days: 7,     interval: 'hourly' },
    '1M':  { days: 30,    interval: 'daily'  },
    '3M':  { days: 90,    interval: 'daily'  },
    '1Y':  { days: 365,   interval: 'daily'  },
    'ALL': { days: 'max', interval: 'daily'  },
};

let priceChart, volChart, priceSeries, candleSeries, volSeries;
let currentType = 'area';
let currentTf   = '1W';
let chartRetry  = null;

// Not a top-level const: it reads LightweightCharts.CrosshairMode, and
// LightweightCharts only exists once coin-chart.js's deferred module has
// run — this function is only ever called from inside initCharts(), which
// itself only runs after the "lightweight-charts-ready" event.
function chartOpts() {
    return {
        layout:    { background: { color: '#0f172a' }, textColor: '#64748b' },
        grid:      { vertLines: { color: '#1e293b' }, horzLines: { color: '#1e293b' } },
        crosshair: { mode: LightweightCharts.CrosshairMode.Normal },
        rightPriceScale: { borderColor: '#1e293b', scaleMargins: { top: 0.1, bottom: 0 } },
        timeScale: { borderColor: '#1e293b', timeVisible: true, secondsVisible: false },
        handleScroll: { mouseWheel: true, pressedMouseMove: true },
        handleScale:  { mouseWheel: true, pinch: true },
    };
}

function initCharts() {
    const priceEl = document.getElementById('price-chart');
    const volEl   = document.getElementById('vol-chart');

    priceChart = LightweightCharts.createChart(priceEl, {
        ...chartOpts(),
        width: priceEl.clientWidth, height: 340,
    });

    volChart = LightweightCharts.createChart(volEl, {
        layout:    { background: { color: '#0f172a' }, textColor: '#64748b' },
        grid:      { vertLines: { color: '#1e293b' }, horzLines: { color: '#0f172a' } },
        rightPriceScale: {
            borderColor: '#1e293b',
            scaleMargins: { top: 0.05, bottom: 0 },
            drawTicks: false,
        },
        timeScale: { borderColor: '#1e293b', timeVisible: false, visible: false },
        crosshair: { mode: LightweightCharts.CrosshairMode.Normal },
        width:  volEl.clientWidth,
        height: 80,
        handleScroll: false,
        handleScale:  false,
    });

    // Sync crosshair + time scale between the two charts
    priceChart.timeScale().subscribeVisibleLogicalRangeChange(range => {
        if (range) volChart.timeScale().setVisibleLogicalRange(range);
    });
    volChart.timeScale().subscribeVisibleLogicalRangeChange(range => {
        if (range) priceChart.timeScale().setVisibleLogicalRange(range);
    });

    priceSeries = priceChart.addAreaSeries({
        lineColor:   '#3b82f6',
        topColor:    'rgba(59,130,246,0.18)',
        bottomColor: 'rgba(59,130,246,0)',
        lineWidth: 2,
    });

    candleSeries = priceChart.addCandlestickSeries({
        upColor:   '#10b981', downColor: '#ef4444',
        borderUpColor: '#10b981', borderDownColor: '#ef4444',
        wickUpColor: '#10b981', wickDownColor: '#ef4444',
    });
    candleSeries.applyOptions({ visible: false });

    volSeries = volChart.addHistogramSeries({
        color:    '#3b82f6',
        priceFormat: { type: 'volume' },
    });

    // Crosshair info bar
    priceChart.subscribeCrosshairMove(param => {
        const infoDate  = document.getElementById('info-date');
        const infoPrice = document.getElementById('info-price');
        const infoCh    = document.getElementById('info-change');
        const infoVol   = document.getElementById('info-vol');

        if (!param.time) {
            infoDate.textContent  = '';
            infoPrice.textContent = '';
            infoCh.textContent    = '';
            infoVol.textContent   = '';
            return;
        }

        const d    = new Date(param.time * 1000);
        const dateStr = d.toLocaleString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
        infoDate.textContent = dateStr;

        const priceData  = param.seriesData.get(priceSeries) ?? param.seriesData.get(candleSeries);
        const volData    = param.seriesData.get(volSeries);

        if (priceData) {
            const p = priceData.value ?? priceData.close;
            const o = priceData.open ?? p;
            const chg = o > 0 ? ((p - o) / o * 100) : 0;
            infoPrice.textContent = '$' + p.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 8 });
            infoCh.textContent    = (chg >= 0 ? '▲ +' : '▼ ') + chg.toFixed(2) + '%';
            infoCh.className      = chg >= 0 ? 'text-emerald-400 tabular-nums' : 'text-red-400 tabular-nums';
        }
        if (volData) {
            const v = volData.value;
            infoVol.textContent = 'Vol: $' + (v >= 1e9 ? (v/1e9).toFixed(2)+'B' : v >= 1e6 ? (v/1e6).toFixed(1)+'M' : v.toFixed(0));
        }
    });

    const obs = new ResizeObserver(() => {
        priceChart.applyOptions({ width: priceEl.clientWidth });
        volChart.applyOptions({ width: volEl.clientWidth });
    });
    obs.observe(priceEl);
}

async function setTimeframe(tf) {
    currentTf = tf;
    document.querySelectorAll('.tf-btn').forEach(b => {
        b.classList.remove('bg-slate-700', 'text-white');
        b.classList.add('text-slate-400');
    });
    const btn = document.getElementById('tf-' + tf);
    if (btn) { btn.classList.add('bg-slate-700', 'text-white'); btn.classList.remove('text-slate-400'); }

    const { days, interval } = TF_MAP[tf];
    const type = currentType;
    let history = { prices: [], volumes: [], candles: [] };
    let note    = '';

    clearTimeout(chartRetry);

    try {
        history = await loadPriceHistory(COIN_SLUG, days, { interval, candles: type === 'candle' });
        note    = history.oneYearOnly ? @js(__('chart.one_year')) : (history.source === 'binance' ? @js(__('chart.from_binance')) : '');
    } catch (err) {
        console.warn('[Chart] Fetch error:', err.message);
        note       = @js(__('chart.unavailable'));
        chartRetry = setTimeout(() => setTimeframe(currentTf), 60000);
    }

    // Another button was clicked in the meantime: its data is on the way.
    if (tf !== currentTf || type !== currentType) return;

    document.getElementById('chart-note').textContent = note;

    if (type === 'area') {
        priceSeries.setData(history.prices);
        // Update line color based on overall change
        const up = (history.prices.at(-1)?.value ?? 0) >= (history.prices[0]?.value ?? 0);
        priceSeries.applyOptions({
            lineColor:   up ? '#10b981' : '#ef4444',
            topColor:    up ? 'rgba(16,185,129,0.15)' : 'rgba(239,68,68,0.1)',
            bottomColor: 'rgba(0,0,0,0)',
        });
    } else {
        candleSeries.setData(history.candles);
    }

    volSeries.setData(history.volumes.map(({ time, value, up }) => ({
        time, value, color: up ? 'rgba(16,185,129,0.4)' : 'rgba(239,68,68,0.4)',
    })));
    priceChart.timeScale().fitContent();
    volChart.timeScale().fitContent();
}

function setChartType(type) {
    currentType = type;
    document.getElementById('type-area').className   = type === 'area'   ? 'px-3 py-1.5 bg-blue-600 text-white font-medium transition' : 'px-3 py-1.5 text-slate-400 hover:bg-slate-700 hover:text-white transition';
    document.getElementById('type-candle').className = type === 'candle' ? 'px-3 py-1.5 bg-blue-600 text-white font-medium transition' : 'px-3 py-1.5 text-slate-400 hover:bg-slate-700 hover:text-white transition';
    priceSeries.applyOptions({ visible: type === 'area' });
    candleSeries.applyOptions({ visible: type === 'candle' });
    setTimeframe(currentTf);
}

// Add live price tick to the area series
function pushLiveTick(price) {
    if (currentType !== 'area') return;
    const now = Math.floor(Date.now() / 1000);
    try { priceSeries.update({ time: now, value: price }); } catch (_) {}
}

// coin-chart.js (Vite-bundled) is a module script — always deferred, so it
// hasn't run yet at this point even though its <script> tag comes first in
// the page source. Wait for its ready event instead of assuming load order.
window.addEventListener('lightweight-charts-ready', () => {
    initCharts();
    setTimeframe('1W');

    // Push Binance live ticks into the chart
    (function watchLiveTicks() {
        let lastPush = 0;
        setInterval(() => {
            const store = globalThis.Alpine?.store('liveprices');
            if (!store) return;
            const live = store.prices[COIN_SLUG];
            if (!live || live.ts === lastPush) return;
            lastPush = live.ts;
            pushLiveTick(live.price);
        }, 2000); // push chart tick every 2s max
    })();
}, { once: true });

window.CryptoInfoAnalytics?.trackMoneyPageView({ page_type: 'coin_detail', coin: '{{ $crypto->slug }}' });
</script>
@endpush
