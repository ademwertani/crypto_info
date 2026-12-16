@php
    $coins = $market->coins();
    $breadth = $market->breadth();
    $percent = fn ($value): string => $value === null ? 'n/a' : sprintf('%+.2f%%', (float) $value);
    $amount = fn ($value): string => (float) $value > 0 ? '$'.number_format((float) $value) : 'n/a';
    $row = fn ($coin): string => '['.$md($coin->name).']('.route('crypto.show', $coin->slug).') ('.$md(strtoupper($coin->symbol)).')';
@endphp
# CryptoInfo: live cryptocurrency prices

CryptoInfo is a free website with live prices for {{ $coins->count() ?: 'about 250' }} cryptocurrencies, the news behind the moves and guides in plain language.

## The market right now

@if ($updatedAt = $market->updatedAt())
Prices synced at {{ $updatedAt->utc()->format('Y-m-d H:i') }} UTC, from CoinGecko. Amounts in US dollars.

@endif
@if (! empty($stats['total_market_cap']))
- Global crypto market cap: {{ $amount($stats['total_market_cap']) }} ({{ $percent($stats['market_cap_change_24h'] ?? null) }} in 24 hours)
- Global volume over 24 hours: {{ $amount($stats['total_volume_24h'] ?? 0) }}
- Market share: Bitcoin {{ $stats['btc_dominance'] }}%, Ethereum {{ $stats['eth_dominance'] }}%
@endif
@if (($stats['fng_value'] ?? null) !== null)
- Fear & Greed Index: {{ $stats['fng_value'] }}/100 ({{ $stats['fng_classification'] }})
@endif
@if ($coins->isNotEmpty())
- Coins we track: {{ $breadth['up'] }} up, {{ $breadth['down'] }} down, {{ $breadth['flat'] }} unchanged over 24 hours

## Largest cryptocurrencies

| # | Coin | Price | 24 h | Market cap | Volume 24 h |
| --- | --- | --- | --- | --- | --- |
@foreach ($coins->take(20)->values() as $i => $coin)
| {{ $i + 1 }} | {!! $row($coin) !!} | {{ $coin->formattedPrice() }} | {{ $percent($coin->price_change_percentage_24h_in_currency) }} | {{ $amount($coin->market_cap) }} | {{ $amount($coin->total_volume) }} |
@endforeach

## Biggest moves in 24 hours

- Gainers: {!! $market->gainers()->map(fn ($coin): string => $row($coin).' '.$percent($market->change($coin)))->implode(', ') ?: 'none' !!}
- Losers: {!! $market->losers()->map(fn ($coin): string => $row($coin).' '.$percent($market->change($coin)))->implode(', ') ?: 'none' !!}
@endif
@if ($news->isNotEmpty())

## Latest news

@foreach ($news as $post)
- [{!! $md($post->title) !!}]({{ route('news.show', $post->slug) }}) ({{ $post->published_at->format('Y-m-d') }})
@endforeach
@endif
@if ($articles->isNotEmpty())

## Learn

@foreach ($articles as $article)
- [{!! $md($article->title) !!}]({{ route('blog.show', $article->slug) }})
@endforeach
@endif

## More

- [All pages for agents]({{ route('agents.llms') }}), including an MCP server with the price of every tracked coin
- [Top gainers]({{ route('market.gainers') }}), [top losers]({{ route('market.losers') }}), [trending]({{ route('market.trending') }}), [Fear & Greed Index]({{ route('market.fear-greed') }})
- [About]({{ route('pages.about') }}), [contact]({{ route('pages.contact') }}), [privacy]({{ route('pages.privacy') }}), [terms]({{ route('pages.terms') }})

Market data for information only, not financial advice.
