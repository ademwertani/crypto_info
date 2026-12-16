{{--
    The price table of the homepage, of its next pages and of the search.
    Columns appear as the screen gets wider, so it never scrolls sideways.
    $collapsed: only the first 20 rows show, until "Show all" is pressed.
--}}
<table class="coins" @if ($collapsed) data-collapsed @endif>
    <caption class="sr-only">{{ __('market.today_prices') }}</caption>
    <thead>
        <tr>
            <th scope="col" class="col-star"><span class="sr-only">{{ __('watchlist.column_label') }}</span></th>
            <th scope="col" class="col-rank num"><span aria-hidden="true">#</span><span class="sr-only">{{ __('stats.rank') }}</span></th>
            <th scope="col" class="col-name">{{ __('table.name') }}</th>
            <th scope="col" class="num">{{ __('table.price') }}</th>
            <th scope="col" class="col-1h num">{{ __('table.1h') }}</th>
            <th scope="col" class="num">{{ __('table.24h') }}</th>
            <th scope="col" class="col-7d num">{{ __('table.7d') }}</th>
            <th scope="col" class="col-cap num">{{ __('table.market_cap') }}</th>
            <th scope="col" class="col-volume num">{{ __('table.volume') }}</th>
            <th scope="col" class="col-chart num">{{ __('table.chart_7d') }}</th>
            <th scope="col" class="col-compare num">{{ __('table.compare') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($cryptos as $coin)
        <tr class="coin-row" data-live-price :class="flashClass"
            x-data="priceRow('{{ $coin->slug }}', {{ (float) $coin->current_price }}, {{ (float) $coin->price_change_percentage_24h_in_currency }})">
            <td class="col-star"><x-watchlist-star :crypto-id="$coin->id" :favorited="in_array($coin->id, $watchlistedIds)" size="h-[1.125rem] w-[1.125rem]" /></td>
            <td class="col-rank num">{{ $coin->market_cap_rank ?? '—' }}</td>
            <th scope="row" class="col-name">
                <a href="{{ route('crypto.show', $coin->slug) }}" class="coin-link">
                    <x-coin-logo :coin="$coin" :size="32" />
                    <span>
                        <span class="coin-name">{{ $coin->name }}</span>
                        <span class="coin-sub">{{ strtoupper($coin->symbol) }}<span class="coin-cap"> · <x-money :value="$coin->market_cap" short /></span></span>
                    </span>
                </a>
            </th>
            <td @class(['num coin-price', 'is-long' => strlen($coin->formattedPrice()) > 11]) x-text="formattedPrice">{{ $coin->formattedPrice() }}</td>
            <td class="col-1h num"><x-change :value="$coin->price_change_percentage_1h_in_currency" /></td>
            <td class="num"><x-change :value="$coin->price_change_percentage_24h_in_currency" live class="change-pill" /></td>
            <td class="col-7d num"><x-change :value="$coin->price_change_percentage_7d_in_currency" /></td>
            <td class="col-cap num"><x-money :value="$coin->market_cap" /></td>
            <td class="col-volume num"><x-money :value="$coin->total_volume" /></td>
            <td class="col-chart num"><x-sparkline :prices="$coin->sparkline_7d" :change="$coin->price_change_percentage_7d_in_currency" /></td>
            <td class="col-compare num">
                @if ($coin->slug !== 'bitcoin')
                <a href="{{ route('crypto.compare', ['slugA' => $coin->slug, 'slugB' => 'bitcoin']) }}" class="text-link" aria-label="{{ $coin->name }} {{ __('btn.compare_btc') }}">{{ __('compare.vs') }} BTC</a>
                @endif
            </td>
        </tr>
        @endforeach
    </tbody>
</table>
