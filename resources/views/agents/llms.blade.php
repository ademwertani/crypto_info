# CryptoInfo

> Free website with live cryptocurrency prices, rankings, comparisons, news and beginner guides. It tracks {{ $tracked ?: 'about 250' }} cryptocurrencies, the largest by market cap.

Prices and market caps come from CoinGecko and are synced about every 10 minutes; the Fear & Greed Index comes from Alternative.me. This is information, not financial advice. The site is available in English, French, Arabic, Spanish, German and Portuguese; news and guides are in English.

## For AI agents

- [Homepage in Markdown]({{ route('agents.home') }}): the state of the market, the largest coins and the latest news. Also served at {{ route('crypto.index') }} with "Accept: text/markdown"
- [MCP server card]({{ route('agents.server-card') }}): describes the read-only MCP server at {{ route('mcp') }} (no account needed), which returns prices, rankings, the market overview and news as JSON
- [Sitemap]({{ route('sitemap') }}): every public page

## Market data

- [Live prices]({{ route('crypto.index') }}): all tracked coins by market cap
- Page of a coin: {{ url('/currencies') }}/{id}, for example [Bitcoin]({{ route('crypto.show', 'bitcoin') }}) or [Ethereum]({{ route('crypto.show', 'ethereum') }})
- [Top gainers]({{ route('market.gainers') }}) and [top losers]({{ route('market.losers') }}) over 24 hours
- [Trending]({{ route('market.trending') }}): the most traded coins over 24 hours
- [Fear & Greed Index]({{ route('market.fear-greed') }})
- [Bitcoin dominance]({{ route('market.bitcoin-dominance') }})
- [Global market cap]({{ route('market.global-cap') }})
- [Compare two coins]({{ route('crypto.compare.chooser') }}), for example [Bitcoin and Ethereum]({{ route('crypto.compare', ['slugA' => 'bitcoin', 'slugB' => 'ethereum']) }})

## News and guides

- [News]({{ route('news.index') }})
- [Blog]({{ route('blog.index') }}): articles for beginners
- [Guides]({{ route('guides.index') }}): exchanges, wallets and how to buy
- [Compare platforms]({{ route('platforms.compare') }})
@foreach ($articles as $article)
- [{!! $md($article->title) !!}]({{ route('blog.show', $article->slug) }})@if ($article->excerpt): {!! $md($article->excerpt) !!}@endif

@endforeach
@foreach ($guides as $guide)
- [{!! $md($guide->h1) !!}]({{ route('guides.show', $guide->slug) }})
@endforeach

## About

- [About CryptoInfo]({{ route('pages.about') }}): data sources and method
- [Contact]({{ route('pages.contact') }}): {{ $email }}
- [Advertise]({{ route('advertise.show') }})
- [Privacy policy]({{ route('pages.privacy') }})
- [Terms of service]({{ route('pages.terms') }}): no bulk scraping, no commercial redistribution without a licence
