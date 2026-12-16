{{-- Losers and gainers on one scale, either side of zero; the most traded coins next to them. --}}
@php
    $gainers = $market->gainers();
    $losers = $market->losers();
    $scale = max(1, $gainers->concat($losers)->max(fn ($coin): float => abs($market->change($coin))) ?? 1);
    $sides = [
        ['down', __('nav.losers'), route('market.losers'), $losers],
        ['up', __('nav.gainers'), route('market.gainers'), $gainers],
    ];
@endphp

<section class="home-section movers" aria-labelledby="movers-title">
    <div>
        <header class="section-head">
            <h2 id="movers-title">{{ __('home.movers_title') }}</h2>
            <p>{{ __('home.movers_note', ['count' => $market->coins()->count()]) }}</p>
        </header>

        <div class="ladder">
            @foreach ($sides as [$side, $title, $url, $coins])
            <div class="ladder-side ladder-{{ $side }}">
                <h3><a href="{{ $url }}">{{ $title }}<x-ui.icon name="arrow-right" class="rtl-flip" /></a></h3>
                <ol>
                    @foreach ($coins as $coin)
                    <li>
                        <a href="{{ route('crypto.show', $coin->slug) }}" style="--size: {{ round(abs($market->change($coin)) / $scale * 100, 1) }}%">
                            <x-coin-logo :coin="$coin" :size="24" />
                            <span class="ladder-name"><span>{{ $coin->name }}</span> <small>{{ strtoupper($coin->symbol) }}</small></span>
                            <x-change :value="$coin->price_change_percentage_24h_in_currency" />
                        </a>
                    </li>
                    @endforeach
                </ol>
            </div>
            @endforeach
        </div>
    </div>

    <div class="traded">
        <header class="section-head">
            <h2><a href="{{ route('market.trending') }}">{{ __('nav.trending') }}<x-ui.icon name="arrow-right" class="rtl-flip" /></a></h2>
            <p>{{ __('home.by_volume') }}</p>
        </header>
        <ol>
            @foreach ($market->mostTraded() as $coin)
            <li>
                <a href="{{ route('crypto.show', $coin->slug) }}">
                    <span class="figure traded-rank" aria-hidden="true">{{ $loop->iteration }}</span>
                    <span class="traded-name">{{ $coin->name }}</span>
                    <span class="figure"><x-money :value="$coin->total_volume" /></span>
                </a>
            </li>
            @endforeach
        </ol>
    </div>
</section>
