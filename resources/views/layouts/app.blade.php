@php
    $isRtl = app()->getLocale() === 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      class="dark"
      @if($isRtl) dir="rtl" @endif>
<head>
    <script>if(localStorage.getItem('theme')==='light'){document.documentElement.classList.remove('dark');document.documentElement.classList.add('light');}else{document.documentElement.classList.add('dark');}</script>
    @if(config('services.search_console.verification'))
        <meta name="google-site-verification" content="{{ config('services.search_console.verification') }}" />
    @endif
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#090d1a">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">

    @isset($seo)
        <title>{{ $seo->title }}</title>
        <meta name="description" content="{{ $seo->description }}">
        <meta name="robots" content="{{ $seo->robots ?? 'index,follow,max-image-preview:large' }}">
        <meta name="author" content="CryptoInfo">
        @if($seo->canonical)
            <link rel="canonical" href="{{ $seo->canonical }}">
        @endif
        @foreach(($seo->alternateLanguages ?? []) as $lang => $href)
            <link rel="alternate" hreflang="{{ $lang }}" href="{{ $href }}">
        @endforeach
        <meta property="og:type"        content="{{ $seo->og_type ?? 'website' }}">
        <meta property="og:locale"     content="{{ $seo->locale ?? str_replace('_', '-', app()->getLocale()) }}">
        <meta property="og:title"       content="{{ $seo->title }}">
        <meta property="og:description" content="{{ $seo->description }}">
        <meta property="og:url"         content="{{ $seo->canonical ?? request()->url() }}">
        <meta property="og:image"       content="{{ $seo->image ?? asset('images/og-default.svg') }}">
        <meta property="og:image:alt"   content="{{ $seo->title }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:site_name"   content="CryptoInfo">
        <meta name="twitter:card"        content="summary_large_image">
        <meta name="twitter:title"       content="{{ $seo->title }}">
        <meta name="twitter:description" content="{{ $seo->description }}">
        <meta name="twitter:image"       content="{{ $seo->image ?? asset('images/og-default.svg') }}">
        @if(!empty($seo->jsonld))
            <script type="application/ld+json">{!! json_encode($seo->jsonld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endif
        @if($breadcrumbJsonLd = $seo->breadcrumbListJsonLd())
            <script type="application/ld+json">{!! json_encode($breadcrumbJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endif
    @else
        <title>@yield('title', 'Crypto Info') — Live Cryptocurrency Prices</title>
        <meta name="description" content="Real-time cryptocurrency prices, market cap, volume and analytics. Track Bitcoin, Ethereum and 250+ coins with live WebSocket updates.">
        <meta name="robots" content="index,follow,max-image-preview:large">
        <meta property="og:locale" content="{{ str_replace('_', '-', app()->getLocale()) }}">
        <meta property="og:image" content="{{ asset('images/og-default.svg') }}">
        <meta property="og:image:alt" content="CryptoInfo market overview">
    @endisset

    {{-- The two files used by the first screen: body text and headings. --}}
    @if($isRtl)
        <link rel="preload" as="font" type="font/woff2" href="{{ asset('fonts/cairo-arabic.woff2') }}" crossorigin>
    @else
        <link rel="preload" as="font" type="font/woff2" href="{{ asset('fonts/inter-latin.woff2') }}" crossorigin>
        <link rel="preload" as="font" type="font/woff2" href="{{ asset('fonts/mona-sans-latin.woff2') }}" crossorigin>
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Google AdSense — site verification and ads. Same publisher ID as public/ads.txt --}}
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-8794687578753451"
         crossorigin="anonymous"></script>

    @stack('head')
</head>
<body class="min-h-screen flex flex-col antialiased"
      x-data="{ mobileMenuOpen: false }"
      x-init="$store.liveprices.init(); $store.consent.init()">

{{-- Cointraffic — Unified code (loads all activated ad formats) --}}

      <script async src="https://appsha-prm.ctengine.io/js/script.js?wkey=fOs22AxjvB"></script>
    
{{-- ── Global ticker bar ─────────────────────────────────────────────────── --}}
@include('partials.global-ticker')

{{-- ── Header ─────────────────────────────────────────────────────────────── --}}
@php
    $is = fn (string|array $routes): bool => request()->routeIs($routes);

    $mainLinks = [
        [route('crypto.index'),           __('nav.market'),     $is('crypto.index')],
        [route('market.gainers'),         __('nav.gainers'),    $is('market.gainers')],
        [route('market.losers'),          __('nav.losers'),     $is('market.losers')],
        [route('market.trending'),        __('nav.trending'),   $is('market.trending')],
        [route('market.fear-greed'),      __('nav.fear_greed'), $is('market.fear-greed')],
        [route('crypto.compare.chooser'), __('nav.compare'),    $is('crypto.compare*')],
        [route('blog.index'),             __('nav.blog'),       $is('blog.*')],
        [route('news.index'),             __('nav.news'),       $is('news.*')],
    ];
    $marketLinks = [
        [route('market.bitcoin-dominance'), __('footer.btc_dominance'), $is('market.bitcoin-dominance')],
        [route('market.global-cap'),        __('footer.market_cap'),    $is('market.global-cap')],
    ];
    $resourceLinks = [
        [route('guides.index'),      __('footer.guides'),            $is('guides.*')],
        [route('platforms.compare'), __('footer.compare_platforms'), $is('platforms.compare')],
        [route('pages.about'),       __('footer.about'),             $is('pages.about')],
        [route('advertise.show'),    __('footer.advertise'),         $is('advertise.show')],
    ];
    $legalLinks = [
        [route('pages.privacy'), __('footer.privacy'), $is('pages.privacy')],
        [route('pages.terms'),   __('footer.terms'),   $is('pages.terms')],
    ];
    $moreLinks  = [$marketLinks, $resourceLinks, $legalLinks];
    $moreActive = collect($moreLinks)->flatten(1)->contains(fn (array $link): bool => $link[2]);
@endphp

{{-- On wide screens only the row of links stays on screen when scrolling. --}}
<header class="horizon sticky top-0 lg:-top-16 z-50 border-b border-line bg-canvas">
    <div class="mx-auto max-w-screen-xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center gap-3 lg:gap-8">

            <x-brand tagline />

            {{-- Search --}}
            <form method="GET" action="{{ route('crypto.index') }}"
                  class="relative hidden flex-1 sm:block lg:max-w-xl"
                  role="search"
                  aria-label="{{ __('nav.search_placeholder') }}">
                <label for="global-search" class="sr-only">{{ __('common.search') }}</label>
                <x-ui.icon name="search" class="pointer-events-none absolute start-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                <input id="global-search" type="search" name="search" value="{{ request('search') }}"
                       placeholder="{{ __('nav.search_placeholder') }}" autocomplete="off"
                       class="field border-line-strong ps-10">
            </form>

            <div class="ms-auto flex shrink-0 items-center gap-1 sm:gap-2">

                <x-ui.badge tone="up" live class="me-1 hidden sm:inline-flex">{{ __('common.live') }}</x-ui.badge>

                {{-- Theme toggle --}}
                <x-ui.button variant="ghost" size="icon" @click="$store.theme.toggle()"
                             x-bind:aria-label="$store.theme.dark ? 'Switch to light mode' : 'Switch to dark mode'"
                             aria-label="Toggle dark/light mode"
                             title="Toggle dark/light mode">
                    <x-ui.icon name="sun" class="hidden h-4 w-4 dark:block" />
                    <x-ui.icon name="moon" class="h-4 w-4 dark:hidden" />
                </x-ui.button>

                {{-- Watchlist — same URL for guests and members alike (see WatchlistController::index) --}}
                <x-ui.button :href="route('watchlist.index')" variant="ghost" size="icon"
                             class="hidden sm:inline-flex {{ $is('watchlist.index') ? 'text-warn' : '' }}"
                             aria-label="{{ __('nav.watchlist') }}"
                             title="{{ __('nav.watchlist') }}">
                    <x-ui.icon name="star" />
                </x-ui.button>

                @include('partials.language-switcher')

                {{-- Member account (guard: 'member' — fully separate from Filament's admin login) --}}
                @guest('member')
                    <x-ui.button :href="route('login')" variant="secondary" size="sm" class="ms-1 hidden sm:inline-flex">
                        {{ __('nav.login') }}
                    </x-ui.button>
                @else
                    <x-ui.button :href="route('account.show')" variant="ghost" size="icon" class="hidden sm:inline-flex"
                                 aria-label="{{ __('nav.account') }}"
                                 title="{{ __('nav.account') }}">
                        <x-ui.icon name="user" />
                    </x-ui.button>
                @endguest

                {{-- Mobile menu toggle --}}
                <x-ui.button variant="ghost" size="icon" class="lg:hidden"
                             @click="mobileMenuOpen = !mobileMenuOpen"
                             x-bind:aria-expanded="mobileMenuOpen.toString()"
                             aria-controls="mobile-menu"
                             aria-label="{{ __('nav.toggle_menu') }}">
                    <x-ui.icon name="menu" class="h-5 w-5" x-show="!mobileMenuOpen" />
                    <x-ui.icon name="close" class="h-5 w-5" x-show="mobileMenuOpen" x-cloak />
                </x-ui.button>
            </div>
        </div>
    </div>

    {{-- Desktop nav --}}
    <nav class="hidden border-t border-line lg:block" aria-label="Main navigation">
        <div class="mx-auto flex max-w-screen-xl items-center gap-5 px-8 xl:gap-7">
            @foreach($mainLinks as [$url, $label, $active])
                <x-ui.nav-link as="tab" :href="$url" :active="$active">{{ $label }}</x-ui.nav-link>
            @endforeach

            {{-- "More": secondary market pages, then the resources and legal pages of the footer --}}
            <div class="relative ms-auto" x-data="{ moreOpen: false }" @click.outside="moreOpen = false" @keydown.escape="if (moreOpen) { moreOpen = false; $refs.trigger.focus() }">
                <button type="button" class="nav-tab" x-ref="trigger" @click="moreOpen = !moreOpen"
                        @if($moreActive) aria-current="true" @endif
                        :aria-expanded="moreOpen.toString()">
                    {{ __('nav.more') }}
                    <x-ui.icon name="chevron-down" class="h-3.5 w-3.5 transition-transform" x-bind:class="moreOpen && 'rotate-180'" />
                </button>
                <div x-show="moreOpen" x-cloak x-transition.opacity.duration.100ms
                     class="popover absolute end-0 z-50 w-60 divide-y divide-line px-1.5">
                    @foreach($moreLinks as $group)
                    <div class="py-1.5">
                        @foreach($group as [$url, $label, $active])
                            <x-ui.nav-link :href="$url" :active="$active">{{ $label }}</x-ui.nav-link>
                        @endforeach
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </nav>

    {{-- Mobile menu --}}
    <div id="mobile-menu" x-show="mobileMenuOpen" x-cloak x-transition.opacity.duration.100ms
         class="max-h-[calc(100dvh-6.25rem)] overflow-y-auto border-t border-line bg-canvas px-4 py-4 lg:hidden">

        <form method="GET" action="{{ route('crypto.index') }}" class="mb-4 sm:hidden"
              role="search" aria-label="{{ __('nav.search_placeholder') }}">
            <label for="mobile-search" class="sr-only">{{ __('common.search') }}</label>
            <input id="mobile-search" type="search" name="search" value="{{ request('search') }}"
                   placeholder="{{ __('nav.search_placeholder') }}" class="field">
        </form>

        <nav class="space-y-4" aria-label="Mobile navigation">
            <div class="grid grid-cols-2 gap-1">
                @foreach([...$mainLinks, ...$marketLinks, [route('watchlist.index'), __('nav.watchlist'), $is('watchlist.index')]] as [$url, $label, $active])
                    <x-ui.nav-link :href="$url" :active="$active">{{ $label }}</x-ui.nav-link>
                @endforeach
            </div>

            @foreach([__('nav.resources') => $resourceLinks, __('nav.legal') => $legalLinks] as $heading => $group)
            <div class="border-t border-line pt-4">
                <p class="label mb-1 px-3">{{ $heading }}</p>
                <div class="grid grid-cols-2 gap-1">
                    @foreach($group as [$url, $label, $active])
                        <x-ui.nav-link :href="$url" :active="$active">{{ $label }}</x-ui.nav-link>
                    @endforeach
                </div>
            </div>
            @endforeach

            {{-- Account (guard: 'member') --}}
            <div class="border-t border-line pt-4">
                <p class="label mb-1 px-3">{{ __('nav.account') }}</p>
                <div class="grid grid-cols-2 gap-1">
                @guest('member')
                    <x-ui.nav-link :href="route('login')" :active="$is('login')">{{ __('nav.login') }}</x-ui.nav-link>
                    <x-ui.nav-link :href="route('register')" :active="$is('register')">{{ __('nav.register') }}</x-ui.nav-link>
                @else
                    <x-ui.nav-link :href="route('account.show')" :active="$is('account.show')">{{ __('nav.account') }}</x-ui.nav-link>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="menu-item">{{ __('nav.logout') }}</button>
                    </form>
                @endguest
                </div>
            </div>

            <div class="border-t border-line pt-4">
                <p class="label mb-2 px-3">{{ __('lang.label') }}</p>
                @include('partials.language-switcher', ['inline' => true])
            </div>
        </nav>
    </div>
</header>

{{-- ── Main ────────────────────────────────────────────────────────────────── --}}
<main class="flex-1 mx-auto w-full max-w-screen-xl px-4 sm:px-6 lg:px-8 py-6 lg:py-8">
    @yield('content')
</main>

{{-- ── Footer ─────────────────────────────────────────────────────────────── --}}
<footer class="mt-8 border-t border-line pt-12 pb-8 text-ink-muted">
    <div class="mx-auto max-w-screen-xl px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 md:grid-cols-5 gap-8 mb-8">

            {{-- Brand --}}
            <div class="col-span-2 md:col-span-1">
                <x-brand class="mb-4" />
                <p class="mb-3 max-w-xs text-sm leading-relaxed">{{ __('footer.tagline') }}</p>
                <p class="flex items-center gap-2 text-xs text-up">
                    <span class="live-dot" aria-hidden="true"></span>
                    {{ __('footer.live_data') }}
                </p>
            </div>

            <div>
                <p class="label mb-3">{{ __('footer.market') }}</p>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('market.gainers') }}"           class="transition hover:text-ink">{{ __('footer.top_gainers') }}</a></li>
                    <li><a href="{{ route('market.losers') }}"            class="transition hover:text-ink">{{ __('footer.top_losers') }}</a></li>
                    <li><a href="{{ route('market.trending') }}"          class="transition hover:text-ink">{{ __('footer.trending') }}</a></li>
                    <li><a href="{{ route('market.fear-greed') }}"        class="transition hover:text-ink">{{ __('footer.fear_greed') }}</a></li>
                    <li><a href="{{ route('market.bitcoin-dominance') }}" class="transition hover:text-ink">{{ __('footer.btc_dominance') }}</a></li>
                    <li><a href="{{ route('market.global-cap') }}"        class="transition hover:text-ink">{{ __('footer.market_cap') }}</a></li>
                </ul>
            </div>

            <div>
                <p class="label mb-3">{{ __('footer.content') }}</p>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('blog.index') }}" class="transition hover:text-ink">{{ __('footer.blog') }}</a></li>
                    <li><a href="{{ route('news.index') }}" class="transition hover:text-ink">{{ __('footer.crypto_news') }}</a></li>
                    <li><a href="{{ route('guides.index') }}" class="transition hover:text-ink">{{ __('footer.guides') }}</a></li>
                    <li><a href="{{ route('platforms.compare') }}" class="transition hover:text-ink">{{ __('footer.compare_platforms') }}</a></li>
                </ul>
            </div>

            <div>
                <p class="label mb-3">{{ __('footer.company') }}</p>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('pages.about') }}"       class="transition hover:text-ink">{{ __('footer.about') }}</a></li>
                    <li><a href="{{ route('advertise.show') }}"    class="transition hover:text-ink">{{ __('footer.advertise') }}</a></li>
                    <li><a href="{{ route('pages.privacy') }}"     class="transition hover:text-ink">{{ __('footer.privacy') }}</a></li>
                    <li><a href="{{ route('pages.terms') }}"       class="transition hover:text-ink">{{ __('footer.terms') }}</a></li>
                </ul>
            </div>

            <div>
                <p class="label mb-3">{{ __('footer.trade') }}</p>
                <ul class="space-y-2 text-sm">
                    <li><x-affiliate-link href="https://www.binance.com/en/register?ref=CRYPTOINFO" network="binance" placement="footer" class="transition hover:text-ink">Binance ↗</x-affiliate-link></li>
                    <li><x-affiliate-link href="https://www.bybit.com/en/register?affiliate_id=CRYPTOINFO" network="bybit" placement="footer" class="transition hover:text-ink">Bybit ↗</x-affiliate-link></li>
                    <li><x-affiliate-link href="https://www.okx.com/join/CRYPTOINFO" network="okx" placement="footer" class="transition hover:text-ink">OKX ↗</x-affiliate-link></li>
                </ul>
            </div>
        </div>

        {{-- Newsletter signup --}}
        <div class="mb-6 border-t border-line pt-8">
            <div class="mx-auto max-w-lg text-center">
                <p class="mb-1 text-base font-bold text-ink">{{ __('newsletter.title') }}</p>
                <p class="mb-4 text-sm">{{ __('newsletter.desc') }}</p>
                <x-newsletter-signup-form placement="footer" />
            </div>
        </div>

        {{-- Trust badges --}}
        <div class="mb-6 border-t border-line pt-6">
            <div class="flex flex-wrap justify-center gap-x-5 gap-y-2 text-xs">
                <span class="flex items-center gap-1.5"><x-ui.icon name="check" class="h-3.5 w-3.5 text-up" /> {{ __('trust.realtime') }}</span>
                <span class="flex items-center gap-1.5"><x-ui.icon name="check" class="h-3.5 w-3.5 text-up" /> {{ __('trust.coingecko') }}</span>
                <span class="flex items-center gap-1.5"><x-ui.icon name="check" class="h-3.5 w-3.5 text-up" /> {{ __('trust.coins') }}</span>
                <span class="flex items-center gap-1.5"><x-ui.icon name="check" class="h-3.5 w-3.5 text-up" /> {{ __('trust.free') }}</span>
                <span class="flex items-center gap-1.5"><x-ui.icon name="check" class="h-3.5 w-3.5 text-up" /> {{ __('trust.transparent') }}</span>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row justify-between items-center gap-2 text-xs text-ink-faint">
            <p>
                {{ __('footer.data_by') }}
                <a href="https://www.coingecko.com" target="_blank" rel="noopener" class="text-link">CoinGecko</a>
                &amp;
                <a href="https://alternative.me" target="_blank" rel="noopener" class="text-link">Alternative.me</a>
                &nbsp;·&nbsp;
                {{ str_replace(':year', date('Y'), __('footer.copyright')) }}
                {{ __('footer.not_financial') }}.
            </p>
            <p>
                <a href="/sitemap.xml" class="cursor-pointer transition hover:text-ink">{{ __('footer.sitemap') }}</a>
                &nbsp;·&nbsp;
                <a href="/robots.txt" class="cursor-pointer transition hover:text-ink">{{ __('footer.robots') }}</a>
                &nbsp;·&nbsp;
                <button type="button" @click="$store.consent.open()" class="cursor-pointer transition hover:text-ink">{{ __('footer.cookies') }}</button>
            </p>
        </div>
    </div>
</footer>

<x-cookie-consent />
<x-analytics />

@stack('scripts')
</body>
</html>
