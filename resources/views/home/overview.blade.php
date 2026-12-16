{{--
    Market panel under the hero. Two scopes, always named: the coins this
    site tracks ($market) and the whole market as counted by CoinGecko ($stats).
--}}
@php
    $coins = $market->coins();
    $breadth = $market->breadth();
    $sparklines = $cryptos->pluck('sparkline_7d', 'slug');

    $btcShare = (float) ($stats['btc_dominance'] ?? 0);
    $ethShare = (float) ($stats['eth_dominance'] ?? 0);
    $shares = [['BTC', $btcShare, 'share-btc'], ['ETH', $ethShare, 'share-eth'], [__('home.others'), 100 - $btcShare - $ethShare, 'share-rest']];

    $mood = $stats['fng_value'] ?? null;
    $moodLabel = $mood === null ? null : __('fng.'.\Illuminate\Support\Str::snake(\App\Services\GlobalMarketService::fngLabel($mood)));
    $moodColor = \App\Services\GlobalMarketService::fngColor($mood);
@endphp

<section class="market-panel" aria-labelledby="overview-title">
    <header class="panel-head">
        <h2 id="overview-title">{{ __('home.overview_title') }}</h2>
        @if ($updatedAt = $market->updatedAt())
        <p>{{ __('home.updated', ['time' => $updatedAt->diffForHumans()]) }}</p>
        @endif
    </header>

    <div class="panel-cells">
        @foreach (['bitcoin', 'ethereum'] as $slug)
        @continue(! $coin = $coins->firstWhere('slug', $slug))
        <a href="{{ route('crypto.show', $slug) }}" class="panel-cell panel-coin panel-{{ $slug }}" data-live-price
           x-data="priceRow('{{ $slug }}', {{ (float) $coin->current_price }}, {{ $market->change($coin) }})">
            <span class="panel-label"><x-coin-logo :coin="$coin" :size="20" :lazy="false" />{{ $coin->name }}</span>
            <span class="panel-figure" :class="flashClass" x-text="formattedPrice">{{ $coin->formattedPrice() }}</span>
            <span class="panel-note"><x-change :value="$coin->price_change_percentage_24h_in_currency" live /> <span>{{ __('home.day') }}</span></span>
            <x-sparkline :prices="$sparklines[$slug] ?? null" />
            <span class="panel-caption">{{ __('home.past_week') }}</span>
        </a>
        @endforeach

        <div class="panel-cell panel-global">
            <a href="{{ route('market.global-cap') }}" class="panel-label">{{ __('home.global_cap') }}</a>
            <p class="panel-figure"><x-money :value="$stats['total_market_cap'] ?? 0" /></p>
            <p class="panel-note">
                @if (! empty($stats['total_market_cap']))
                <x-change :value="$stats['market_cap_change_24h'] ?? null" /> <span>{{ __('home.day') }}</span>
                @endif
                <span class="ms-auto">{{ __('stats.volume_24h') }} <strong class="figure"><x-money :value="$stats['total_volume_24h'] ?? 0" /></strong></span>
            </p>
            @if ($btcShare > 0)
            <a href="{{ route('market.bitcoin-dominance') }}" class="panel-shares">
                <span class="share-bar" aria-hidden="true">@foreach ($shares as [$name, $share, $class])<span class="{{ $class }}" style="flex-grow: {{ $share }}"></span>@endforeach</span>
                <span class="sr-only">{{ __('home.dominance') }}:</span>
                <span class="share-key">
                    @foreach ($shares as [$name, $share, $class])
                    <span><i class="{{ $class }}" aria-hidden="true"></i>{{ $name }} <b class="figure">{{ number_format($share, 1) }}%</b></span>
                    @endforeach
                </span>
            </a>
            @endif
            <p class="panel-caption">{{ __('home.global_note') }}</p>
        </div>

        <a href="{{ route('market.fear-greed') }}" class="panel-cell panel-mood">
            <span class="panel-label">{{ __('fng.title') }}</span>
            <span class="mood {{ $moodColor }}">
                <svg viewBox="0 0 120 64" aria-hidden="true">
                    @for ($i = 0; $i <= 30; $i++)
                    <path d="M8 60h11" transform="rotate({{ $i * 6 }} 60 60)" @class(['mood-lit' => $mood !== null && $i / 30 * 100 <= $mood]) />
                    @endfor
                </svg>
                <span class="mood-value figure">{{ $mood ?? '—' }}@if ($mood !== null)<span class="sr-only">/100</span>@endif</span>
            </span>
            @if ($moodLabel)
            <span class="mood-label {{ $moodColor }}">{{ $moodLabel }}</span>
            @endif
        </a>
    </div>

    {{-- One bar per tracked coin. Two shapes instead of 250 elements. --}}
    @if ($coins->isNotEmpty())
    @php
        $bars = $coins->values()->map(function ($coin, int $i) use ($market): array {
            $height = round(min(10, abs($market->change($coin))) * 5, 1);

            return ['up' => $market->change($coin) >= 0, 'path' => $market->change($coin) >= 0
                ? 'M'.$i.' '.(50 - $height)."h.7V50h-.7z"
                : 'M'.$i.' 50h.7v'.$height.'h-.7z'];
        })->groupBy(fn (array $bar): string => $bar['up'] ? 'up' : 'down')->map->implode('path', '');
    @endphp
    <div class="pulse">
        <div class="pulse-head">
            <h3>{{ __('home.pulse_title') }}</h3>
            <p class="pulse-count">
                <span class="text-up">{{ __('home.pulse_up', ['count' => $breadth['up']]) }}</span>
                <span class="text-down">{{ __('home.pulse_down', ['count' => $breadth['down']]) }}</span>
                @if ($breadth['flat'])
                <span>{{ __('home.pulse_flat', ['count' => $breadth['flat']]) }}</span>
                @endif
            </p>
        </div>
        <div class="pulse-strip" data-pulse>
            <svg viewBox="0 0 {{ $coins->count() }} 100" preserveAspectRatio="none" role="img"
                 aria-label="{{ __('home.pulse_aria', ['total' => $coins->count(), 'up' => $breadth['up'], 'down' => $breadth['down']]) }}">
                <path class="text-up" fill="currentColor" d="{{ $bars['up'] ?? '' }}"/>
                <path class="text-down" fill="currentColor" d="{{ $bars['down'] ?? '' }}"/>
            </svg>
            <span class="pulse-cursor" data-pulse-cursor hidden></span>
        </div>
        <p class="pulse-note" data-pulse-note>{{ __('home.pulse_note') }}</p>
    </div>
    @endif
</section>
