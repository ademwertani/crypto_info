{{-- Three facts worked out from the coins we track, each with the picture that fits it. --}}
@php
    $coins = $market->coins();
    $bitcoin = $coins->firstWhere('slug', 'bitcoin');
    $high = (float) $bitcoin?->ath;
    $reached = $high > 0 ? min(100, (float) $bitcoin->current_price / $high * 100) : null;
    $ahead = $market->aheadOfBitcoin();
    $topTen = $market->topTenShare();
@endphp

@if ($reached !== null && $ahead !== null && $topTen !== null)
<section class="home-section" aria-labelledby="insights-title">
    <header class="section-head"><h2 id="insights-title">{{ __('home.insights_title') }}</h2></header>

    <div class="insights">
        <a href="{{ route('crypto.show', 'bitcoin') }}" class="insight">
            <strong class="figure"><bdi dir="ltr">{{ $reached < 100 ? '−'.number_format(100 - $reached, 1) : '0.0' }}%</bdi></strong>
            <span class="insight-picture insight-climb" style="--reached: {{ round($reached, 1) }}%" aria-hidden="true"><i></i></span>
            <span>{{ __('home.insight_ath', ['price' => "\u{2066}$".number_format($high, 0)."\u{2069}"]) }}</span>
        </a>
        <a href="{{ route('market.gainers') }}" class="insight">
            <strong class="figure">{{ __('home.insight_ahead', ['count' => $ahead, 'total' => $coins->count()]) }}</strong>
            <span class="insight-picture insight-crowd" aria-hidden="true">@for ($i = 0; $i < 50; $i++)<i @class(['on' => $i < round($ahead / $coins->count() * 50)])></i>@endfor</span>
            <span>{{ __('home.insight_ahead_text') }}</span>
        </a>
        <a href="#prices" class="insight">
            <strong class="figure">{{ number_format($topTen, 1) }}%</strong>
            <span class="insight-picture insight-weight" aria-hidden="true">
                @foreach ($coins->sortByDesc(fn ($coin): float => (float) $coin->market_cap)->take(10) as $coin)<i style="flex-grow: {{ round((float) $coin->market_cap / 1e9, 1) }}"></i>@endforeach
                <i class="rest" style="flex-grow: {{ round($coins->sortByDesc(fn ($coin): float => (float) $coin->market_cap)->skip(10)->sum(fn ($coin): float => (float) $coin->market_cap) / 1e9, 1) }}"></i>
            </span>
            <span>{{ __('home.insight_top_ten') }}</span>
        </a>
    </div>
</section>
@endif
