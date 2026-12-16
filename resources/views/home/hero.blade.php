{{--
    Top of the homepage (page 1, no search): what the site does, the search,
    and the globe.

    The globe is a still picture made by CSS. resources/js/home.js draws a 3D
    scene over it, from the same angle, on devices that can run it; phones,
    visitors who asked for less motion and browsers without WebGL keep the
    picture. Everything in [data-globe] is decoration.
--}}
@php
    $coins = $market->coins();
    // The orbit of each coin, where it starts on it, and that same point in percent of the globe for the still picture.
    $orbits = ['bitcoin' => [0, .25, 58, 23.9], 'ethereum' => [1, .18, 96.6, 21.9], 'solana' => [0, 0, 105.7, 67], 'binancecoin' => [1, .33, 15.2, 4.6]];
    $leaders = $coins->whereIn('slug', array_keys($orbits))->keyBy('slug');
@endphp

<section class="hero" aria-labelledby="hero-title">
    <div class="hero-stage" data-globe aria-hidden="true">
        <div class="hero-globe">
            <div class="globe-still" data-globe-still></div>
            @foreach ($leaders as $slug => $coin)
            <span class="hero-coin" data-live-price
                  x-data="priceRow('{{ $slug }}', {{ (float) $coin->current_price }}, {{ $market->change($coin) }})"
                  data-orbit="{{ $orbits[$slug][0] }}" data-start="{{ $orbits[$slug][1] }}" style="--x: {{ $orbits[$slug][2] }}%; --y: {{ $orbits[$slug][3] }}%">
                <x-coin-logo :coin="$coin" :size="22" :lazy="false" />
                {{ strtoupper($coin->symbol) }}
                <x-change :value="$coin->price_change_percentage_24h_in_currency" live />
            </span>
            @endforeach
        </div>
    </div>

    <div class="hero-inner">
        <div class="hero-text" data-hero-text>
            <p class="hero-eyebrow"><span class="live-dot" aria-hidden="true"></span>{{ __('home.eyebrow') }}</p>

            <h1 id="hero-title">{{ __('home.headline') }}</h1>

            <p class="hero-intro">{{ $coins->isEmpty() ? __('footer.tagline') : __('home.intro', ['count' => $coins->count()]) }}</p>

            <form class="hero-search" method="GET" action="{{ route('crypto.index') }}" role="search" data-coin-search>
                <label for="hero-search" class="sr-only">{{ __('home.search_label') }}</label>
                <x-ui.icon name="search" class="hero-search-icon" />
                <input id="hero-search" type="search" name="search" placeholder="{{ __('home.search_placeholder') }}" autocomplete="off" enterkeyhint="search">
                <x-ui.button type="submit">{{ __('common.search') }}</x-ui.button>
                <ul id="hero-results" class="popover hero-results" role="listbox" aria-label="{{ __('home.search_label') }}" hidden></ul>
                <p class="popover hero-results hero-no-result" role="status" data-empty="{{ __('home.search_empty') }}" hidden></p>
            </form>

            @if ($leaders->isNotEmpty())
            <p class="hero-try">
                {{ __('home.search_try') }}
                @foreach ($leaders->take(4) as $coin)
                <a href="{{ route('crypto.show', $coin->slug) }}">{{ $coin->name }}</a>
                @endforeach
            </p>
            @endif

            <div class="hero-actions">
                <x-ui.button href="#prices" size="lg">{{ __('home.cta_market') }}</x-ui.button>
                <x-ui.button :href="route('watchlist.index')" variant="secondary" size="lg">
                    <x-ui.icon name="star" />
                    {{ __('home.cta_watchlist') }}
                </x-ui.button>
            </div>
        </div>

        <button type="button" class="btn btn-secondary btn-icon hero-motion" data-globe-toggle hidden
                aria-label="{{ __('home.motion_pause') }}" data-pause="{{ __('home.motion_pause') }}" data-play="{{ __('home.motion_play') }}">
            <x-ui.icon name="pause" /><x-ui.icon name="play" />
        </button>
    </div>
</section>

{{-- The tracked coins, for the search and for the strip of the market panel: slug, name, symbol, 24h change, logo. --}}
<script type="application/json" id="tracked-coins">{!! json_encode($coins->map(fn ($coin): array => [
    $coin->slug, $coin->name, strtoupper($coin->symbol),
    $coin->price_change_percentage_24h_in_currency === null ? null : round($market->change($coin), 2),
    $coin->displayImageUrl(),
])->values(), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
