@php
    $isRtl = app()->getLocale() === 'ar';
    // Long-form content pages — the newsletter popup never auto-arms itself
    // on these while on mobile (see resources/js/app.js Alpine.store('newsletterPopup')).
    $isArticlePage = request()->routeIs(['blog.show', 'news.show', 'guides.show']);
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
    <meta name="theme-color" content="#0f172a">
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

    {{-- Fonts are self-hosted (resources/css/_fonts.generated.css, built by
         @vite below) — no more fonts.googleapis.com/fonts.gstatic.com
         round trips. Preload the two weights that cover almost every
         visible character on first paint — 400 (body copy, including
         fixed-position elements like the cookie-consent banner: a real
         layout-shifts audit traced part of the homepage's CLS to exactly
         this weight swapping in unpreloaded) and 800 (headings) — for this
         request's direction: Cairo/arabic for RTL, Inter/latin otherwise.
         Stops at two: more than that starts competing with the actual LCP
         resource instead of helping it. --}}
    @if($isRtl)
        <link rel="preload" as="font" type="font/woff2" href="{{ asset('fonts/cairo-400-normal-arabic.woff2') }}" crossorigin>
        <link rel="preload" as="font" type="font/woff2" href="{{ asset('fonts/cairo-800-normal-arabic.woff2') }}" crossorigin>
    @else
        <link rel="preload" as="font" type="font/woff2" href="{{ asset('fonts/inter-400-normal-latin.woff2') }}" crossorigin>
        <link rel="preload" as="font" type="font/woff2" href="{{ asset('fonts/inter-800-normal-latin.woff2') }}" crossorigin>
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @if($isRtl)
    <style>
        body, * { font-family: 'Cairo', 'Segoe UI', sans-serif !important; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        /* Flip padding for RTL nav */
        .rtl-flip { transform: scaleX(-1); }
    </style>
    @endif

    {{-- Google AdSense — site verification and ads. Same publisher ID as public/ads.txt --}}
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-8794687578753451"
         crossorigin="anonymous"></script>

    @stack('head')
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col antialiased"
      x-data="{ mobileMenuOpen: false }"
      x-init="$store.liveprices.init(); $store.consent.init();
              @js(session('newsletter_sent', false)) ? $store.newsletterPopup.subscribed() : $store.newsletterPopup.init(@js($isArticlePage))">

{{-- Cointraffic — Unified code (loads all activated ad formats) --}}

      <script async src="https://appsha-prm.ctengine.io/js/script.js?wkey=fOs22AxjvB"></script>
    
{{-- ── Global ticker bar ─────────────────────────────────────────────────── --}}
@include('partials.global-ticker')

{{-- ── Navbar ─────────────────────────────────────────────────────────────── --}}
<header class="sticky top-0 z-50 border-b border-slate-800/80 bg-slate-950/95 backdrop-blur-md">
    <div class="mx-auto max-w-screen-xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between gap-3">

            {{-- Logo --}}
            <a href="{{ route('crypto.index') }}" class="flex items-center gap-2.5 shrink-0 group">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-blue-700 font-bold text-white text-sm shadow-lg shadow-blue-500/20 group-hover:shadow-blue-500/40 transition-shadow">
                    CI
                </div>
                <div class="flex flex-col leading-none">
                    <span class="text-base font-bold tracking-tight text-white">Crypto<span class="text-blue-400">Info</span></span>
                    <span class="text-[9px] text-slate-500 uppercase tracking-widest font-medium">Live Market Data</span>
                </div>
            </a>

            {{-- Search --}}
            <form method="GET" action="{{ route('crypto.index') }}"
                  class="flex-1 max-w-sm hidden sm:block"
                  role="search"
                  aria-label="{{ __('nav.search_placeholder') }}">
                <div class="relative">
                    <label for="global-search" class="sr-only">{{ __('common.search') }}</label>
                    <svg class="pointer-events-none absolute {{ $isRtl ? 'right-3' : 'left-3' }} top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/>
                    </svg>
                    <input id="global-search" type="search" name="search" value="{{ request('search') }}"
                           placeholder="{{ __('nav.search_placeholder') }}" autocomplete="off"
                           class="w-full rounded-lg border border-slate-700/60 bg-slate-800/60 py-2 {{ $isRtl ? 'pr-10 pl-4' : 'pl-10 pr-4' }} text-sm text-slate-100 placeholder-slate-500 outline-none focus:border-blue-500/80 focus:bg-slate-800 focus:ring-1 focus:ring-blue-500/40 transition-all">
                </div>
            </form>

            {{-- Desktop nav --}}
            <nav class="hidden lg:flex items-center gap-1 text-sm text-slate-400" aria-label="Main navigation">
                <a href="{{ route('crypto.index') }}"
                   class="px-3 py-1.5 rounded-lg hover:bg-slate-800 hover:text-white transition {{ request()->routeIs('crypto.index') ? 'bg-slate-800 text-white' : '' }}">
                    {{ __('nav.market') }}
                </a>
                <a href="{{ route('market.gainers') }}"
                   class="px-3 py-1.5 rounded-lg hover:bg-slate-800 hover:text-white transition {{ request()->routeIs('market.gainers') ? 'bg-slate-800 text-white' : '' }}">
                    {{ __('nav.gainers') }}
                </a>
                <a href="{{ route('market.losers') }}"
                   class="px-3 py-1.5 rounded-lg hover:bg-slate-800 hover:text-white transition {{ request()->routeIs('market.losers') ? 'bg-slate-800 text-white' : '' }}">
                    {{ __('nav.losers') }}
                </a>
                <a href="{{ route('market.trending') }}"
                   class="px-3 py-1.5 rounded-lg hover:bg-slate-800 hover:text-white transition {{ request()->routeIs('market.trending') ? 'bg-slate-800 text-white' : '' }}">
                    {{ __('nav.trending') }}
                </a>
                <a href="{{ route('market.fear-greed') }}"
                   class="px-3 py-1.5 rounded-lg hover:bg-slate-800 hover:text-white transition {{ request()->routeIs('market.fear-greed') ? 'bg-slate-800 text-white' : '' }}">
                    {{ __('nav.fear_greed') }}
                </a>
                <a href="{{ route('crypto.compare.chooser') }}"
                   class="px-3 py-1.5 rounded-lg hover:bg-slate-800 hover:text-white transition {{ request()->routeIs('crypto.compare*') ? 'bg-slate-800 text-white' : '' }}">
                    ⚖️ {{ __('nav.compare') }}
                </a>
                <a href="{{ route('blog.index') }}"
                   class="px-3 py-1.5 rounded-lg hover:bg-slate-800 hover:text-white transition {{ request()->routeIs('blog.*') ? 'bg-slate-800 text-white' : '' }}">
                    {{ __('nav.blog') }}
                </a>
                <a href="{{ route('news.index') }}"
                   class="px-3 py-1.5 rounded-lg hover:bg-slate-800 hover:text-white transition {{ request()->routeIs('news.*') ? 'bg-slate-800 text-white' : '' }}">
                    {{ __('nav.news') }}
                </a>

                {{-- "More" dropdown: groups secondary market pages + company/legal pages that already exist in the footer --}}
                @php
                    $moreActive = request()->routeIs(['market.bitcoin-dominance', 'market.global-cap', 'guides.*', 'platforms.compare', 'pages.*']);
                @endphp
                <div class="relative" x-data="{ moreOpen: false }" @click.outside="moreOpen = false" @keydown.escape="moreOpen = false">
                    <button type="button" @click="moreOpen = !moreOpen"
                            class="flex items-center gap-1 px-3 py-1.5 rounded-lg hover:bg-slate-800 hover:text-white transition {{ $moreActive ? 'bg-slate-800 text-white' : '' }}"
                            :aria-expanded="moreOpen.toString()"
                            aria-haspopup="true"
                            aria-label="{{ __('nav.more') }}">
                        {{ __('nav.more') }}
                        <svg class="h-3 w-3 transition-transform" :class="moreOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="moreOpen"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="absolute {{ $isRtl ? 'left-0' : 'right-0' }} z-50 mt-2 w-56 rounded-xl border border-slate-800 bg-slate-900 shadow-xl py-2"
                         style="display: none;"
                         role="menu"
                         aria-label="{{ __('nav.more') }}">
                        <a href="{{ route('market.bitcoin-dominance') }}" role="menuitem" class="block px-4 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white transition">{{ __('footer.btc_dominance') }}</a>
                        <a href="{{ route('market.global-cap') }}" role="menuitem" class="block px-4 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white transition">{{ __('footer.market_cap') }}</a>
                        <div class="my-1.5 border-t border-slate-800"></div>
                        <a href="{{ route('guides.index') }}" role="menuitem" class="block px-4 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white transition">{{ __('footer.guides') }}</a>
                        <a href="{{ route('platforms.compare') }}" role="menuitem" class="block px-4 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white transition">{{ __('footer.compare_platforms') }}</a>
                        <div class="my-1.5 border-t border-slate-800"></div>
                        <a href="{{ route('pages.about') }}" role="menuitem" class="block px-4 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white transition">{{ __('footer.about') }}</a>
                        <a href="{{ route('advertise.show') }}" role="menuitem" class="block px-4 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white transition">{{ __('footer.advertise') }}</a>
                        <div class="my-1.5 border-t border-slate-800"></div>
                        <a href="{{ route('pages.privacy') }}" role="menuitem" class="block px-4 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white transition">{{ __('footer.privacy') }}</a>
                        <a href="{{ route('pages.terms') }}" role="menuitem" class="block px-4 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white transition">{{ __('footer.terms') }}</a>
                    </div>
                </div>
            </nav>

            {{-- Right side: Live badge + lang switcher + mobile menu --}}
            <div class="flex items-center gap-2 shrink-0">

                {{-- LIVE indicator --}}
                <div class="flex items-center gap-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/20 px-2.5 py-1 text-xs font-semibold text-emerald-400">
                    <span class="relative flex h-1.5 w-1.5">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-emerald-500"></span>
                    </span>
                    {{ __('common.live') }}
                </div>

                {{-- Theme toggle --}}
                <button @click="$store.theme.toggle()"
                        class="p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition"
                        :aria-label="$store.theme.dark ? 'Switch to light mode' : 'Switch to dark mode'"
                        title="Toggle dark/light mode">
                    <svg x-show="$store.theme.dark" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707M17.657 17.657l-.707-.707M6.343 6.343l-.707-.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <svg x-show="!$store.theme.dark" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                </button>

                {{-- Watchlist — same URL for guests and members alike (see WatchlistController::index) --}}
                <a href="{{ route('watchlist.index') }}"
                   class="hidden sm:flex items-center gap-1.5 p-2 rounded-lg transition {{ request()->routeIs('watchlist.index') ? 'text-amber-400 bg-slate-800' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}"
                   title="{{ __('nav.watchlist') }}">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.562.562 0 00-.586 0L6.982 21.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                    </svg>
                </a>

                {{-- Language switcher --}}
                @include('partials.language-switcher')

                {{-- Member account (guard: 'member' — fully separate from Filament's admin login) --}}
                @guest('member')
                    <a href="{{ route('login') }}"
                       class="hidden sm:block px-3 py-1.5 rounded-lg text-sm text-slate-400 hover:text-white hover:bg-slate-800 transition">
                        {{ __('nav.login') }}
                    </a>
                @else
                    <a href="{{ route('account.show') }}"
                       class="hidden sm:flex items-center gap-1.5 p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition"
                       title="{{ __('nav.account') }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </a>
                @endguest

                {{-- Mobile menu toggle --}}
                <button @click="mobileMenuOpen = !mobileMenuOpen"
                        class="lg:hidden p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition"
                        :aria-expanded="mobileMenuOpen"
                        aria-label="{{ __('nav.toggle_menu') }}">
                    <svg x-show="!mobileMenuOpen" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <svg x-show="mobileMenuOpen" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Mobile menu --}}
    <div x-show="mobileMenuOpen"
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="lg:hidden border-t border-slate-800 bg-slate-950 px-4 py-3">

        {{-- Mobile search --}}
        <form method="GET" action="{{ route('crypto.index') }}" class="mb-3"
              role="search" aria-label="{{ __('nav.search_placeholder') }}">
            <label for="mobile-search" class="sr-only">{{ __('common.search') }}</label>
            <input id="mobile-search" type="search" name="search" value="{{ request('search') }}"
                   placeholder="{{ __('nav.search_placeholder') }}"
                   class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder-slate-500 outline-none focus:border-blue-500">
        </form>

        <nav class="grid grid-cols-2 gap-1 text-sm mb-3" aria-label="Mobile navigation">
            <a href="{{ route('crypto.index') }}"      class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('nav.market') }}</a>
            <a href="{{ route('market.gainers') }}"    class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('nav.gainers') }}</a>
            <a href="{{ route('market.losers') }}"     class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('nav.losers') }}</a>
            <a href="{{ route('market.trending') }}"   class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('nav.trending') }}</a>
            <a href="{{ route('market.fear-greed') }}" class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('nav.fear_greed') }}</a>
            <a href="{{ route('market.bitcoin-dominance') }}" class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('footer.btc_dominance') }}</a>
            <a href="{{ route('market.global-cap') }}" class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('footer.market_cap') }}</a>
            <a href="{{ route('crypto.compare.chooser') }}" class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">⚖️ {{ __('nav.compare') }}</a>
            <a href="{{ route('blog.index') }}" class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('nav.blog') }}</a>
            <a href="{{ route('news.index') }}" class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('nav.news') }}</a>
            <a href="{{ route('watchlist.index') }}" class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">⭐ {{ __('nav.watchlist') }}</a>
        </nav>

        {{-- Mobile: resources & legal links (kept out of the main grid so it doesn't get too dense) --}}
        <div class="border-t border-slate-800 pt-3 mb-3">
            <p class="text-[10px] uppercase tracking-widest text-slate-600 mb-2 px-1">{{ __('nav.resources') }}</p>
            <div class="grid grid-cols-2 gap-1 text-sm mb-3">
                <a href="{{ route('guides.index') }}"      class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('footer.guides') }}</a>
                <a href="{{ route('platforms.compare') }}" class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('footer.compare_platforms') }}</a>
                <a href="{{ route('pages.about') }}"       class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('footer.about') }}</a>
                <a href="{{ route('advertise.show') }}"    class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('footer.advertise') }}</a>
            </div>
            <p class="text-[10px] uppercase tracking-widest text-slate-600 mb-2 px-1">{{ __('nav.legal') }}</p>
            <div class="grid grid-cols-2 gap-1 text-sm">
                <a href="{{ route('pages.privacy') }}"        class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('footer.privacy') }}</a>
                <a href="{{ route('pages.terms') }}"          class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('footer.terms') }}</a>
            </div>
        </div>

        {{-- Mobile account (guard: 'member') --}}
        <div class="border-t border-slate-800 pt-3 mb-3">
            <p class="text-[10px] uppercase tracking-widest text-slate-600 mb-2 px-1">{{ __('nav.account') }}</p>
            @guest('member')
                <div class="grid grid-cols-2 gap-1 text-sm">
                    <a href="{{ route('login') }}"    class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('nav.login') }}</a>
                    <a href="{{ route('register') }}" class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('nav.register') }}</a>
                </div>
            @else
                <div class="grid grid-cols-2 gap-1 text-sm">
                    <a href="{{ route('account.show') }}" class="px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('nav.account') }}</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-start px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">{{ __('nav.logout') }}</button>
                    </form>
                </div>
            @endguest
        </div>

        {{-- Mobile theme toggle --}}
        <div class="border-t border-slate-800 pt-3 mb-3">
            <button @click="$store.theme.toggle()"
                    class="flex items-center gap-2 w-full px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300 text-sm transition">
                <svg x-show="$store.theme.dark" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707M17.657 17.657l-.707-.707M6.343 6.343l-.707-.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                <svg x-show="!$store.theme.dark" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                <span x-text="$store.theme.dark ? 'Switch to Light Mode' : 'Switch to Dark Mode'"></span>
            </button>
        </div>

        {{-- Mobile language switcher --}}
        <div class="border-t border-slate-800 pt-3">
            <p class="text-[10px] uppercase tracking-widest text-slate-600 mb-2 px-1">{{ __('lang.label') }}</p>
            <div class="flex flex-wrap gap-1.5">
                @foreach(['en'=>['gb','EN','English'],'fr'=>['fr','FR','Fran?ais'],'ar'=>['sa','AR','???????'],'es'=>['es','ES','Espa?ol'],'de'=>['de','DE','Deutsch'],'pt'=>['br','PT','Portugu?s']] as $code=>[$flag,$short,$label])
                <a href="{{ route('locale.switch', $code) }}"
                   class="flex items-center gap-1 rounded-lg border px-2.5 py-1 text-xs font-medium transition
                          {{ app()->getLocale() === $code
                             ? 'border-blue-600 bg-blue-600/20 text-blue-400'
                             : 'border-slate-700 text-slate-400 hover:border-slate-500 hover:text-white' }}">
                    <img
                        src="https://flagcdn.com/w20/{{ $flag }}.png"
                        srcset="https://flagcdn.com/w40/{{ $flag }}.png 2x"
                        alt="{{ $label }}"
                        class="h-3.5 w-5 rounded-sm object-cover"
                        width="20"
                        height="14">
                    <span>{{ $short }}</span>
                </a>
                @endforeach
            </div>
        </div>
    </div>
</header>

{{-- ── Main ────────────────────────────────────────────────────────────────── --}}
<main class="flex-1 mx-auto w-full max-w-screen-xl px-4 sm:px-6 lg:px-8 py-6 lg:py-8">
    @yield('content')
</main>

{{-- ── Footer ─────────────────────────────────────────────────────────────── --}}
<footer class="border-t border-slate-800/60 bg-slate-950 pt-10 pb-6 text-slate-500">
    <div class="mx-auto max-w-screen-xl px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 md:grid-cols-5 gap-8 mb-8">

            {{-- Brand --}}
            <div class="col-span-2 md:col-span-1">
                <a href="{{ route('crypto.index') }}" class="flex items-center gap-2 mb-3">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-blue-500 to-blue-700 font-bold text-white text-sm">CI</div>
                    <span class="font-bold text-white">CryptoInfo</span>
                </a>
                <p class="text-xs leading-relaxed mb-3">{{ __('footer.tagline') }}</p>
                <div class="flex items-center gap-1.5 text-xs text-emerald-400">
                    <span class="relative flex h-1.5 w-1.5">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-emerald-500"></span>
                    </span>
                    {{ __('footer.live_data') }}
                </div>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">{{ __('footer.market') }}</p>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('market.gainers') }}"           class="hover:text-white transition">{{ __('footer.top_gainers') }}</a></li>
                    <li><a href="{{ route('market.losers') }}"            class="hover:text-white transition">{{ __('footer.top_losers') }}</a></li>
                    <li><a href="{{ route('market.trending') }}"          class="hover:text-white transition">{{ __('footer.trending') }}</a></li>
                    <li><a href="{{ route('market.fear-greed') }}"        class="hover:text-white transition">{{ __('footer.fear_greed') }}</a></li>
                    <li><a href="{{ route('market.bitcoin-dominance') }}" class="hover:text-white transition">{{ __('footer.btc_dominance') }}</a></li>
                    <li><a href="{{ route('market.global-cap') }}"        class="hover:text-white transition">{{ __('footer.market_cap') }}</a></li>
                </ul>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">{{ __('footer.content') }}</p>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('blog.index') }}" class="hover:text-white transition">{{ __('footer.blog') }}</a></li>
                    <li><a href="{{ route('news.index') }}" class="hover:text-white transition">{{ __('footer.crypto_news') }}</a></li>
                    <li><a href="{{ route('guides.index') }}" class="hover:text-white transition">{{ __('footer.guides') }}</a></li>
                    <li><a href="{{ route('platforms.compare') }}" class="hover:text-white transition">{{ __('footer.compare_platforms') }}</a></li>
                </ul>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">{{ __('footer.company') }}</p>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('pages.about') }}"       class="hover:text-white transition">{{ __('footer.about') }}</a></li>
                    <li><a href="{{ route('advertise.show') }}"    class="hover:text-white transition">{{ __('footer.advertise') }}</a></li>
                    <li><a href="{{ route('pages.privacy') }}"     class="hover:text-white transition">{{ __('footer.privacy') }}</a></li>
                    <li><a href="{{ route('pages.terms') }}"       class="hover:text-white transition">{{ __('footer.terms') }}</a></li>
                </ul>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">{{ __('footer.trade') }}</p>
                <ul class="space-y-2 text-sm">
                    <li><x-affiliate-link href="https://www.binance.com/en/register?ref=CRYPTOINFO" network="binance" placement="footer" class="hover:text-yellow-400 transition">Binance ↗</x-affiliate-link></li>
                    <li><x-affiliate-link href="https://www.bybit.com/en/register?affiliate_id=CRYPTOINFO" network="bybit" placement="footer" class="hover:text-orange-400 transition">Bybit ↗</x-affiliate-link></li>
                    <li><x-affiliate-link href="https://www.okx.com/join/CRYPTOINFO" network="okx" placement="footer" class="hover:text-blue-400 transition">OKX ↗</x-affiliate-link></li>
                </ul>
            </div>
        </div>

        {{-- Newsletter signup --}}
        <div class="border-t border-slate-800/60 pt-6 mb-2">
            <div class="max-w-lg mx-auto text-center">
                <p class="text-sm font-bold text-white mb-1">{{ __('newsletter.title') }}</p>
                <p class="text-xs text-slate-500 mb-3">{{ __('newsletter.desc') }}</p>
                <x-newsletter-signup-form placement="footer" />
            </div>
        </div>

        {{-- Trust badges --}}
        <div class="border-t border-slate-800/60 pt-6 mb-4">
            <div class="flex flex-wrap justify-center gap-4 text-xs text-slate-600">
                <span class="flex items-center gap-1.5"><span class="text-emerald-500">✓</span> {{ __('trust.realtime') }}</span>
                <span class="flex items-center gap-1.5"><span class="text-emerald-500">✓</span> {{ __('trust.coingecko') }}</span>
                <span class="flex items-center gap-1.5"><span class="text-emerald-500">✓</span> {{ __('trust.coins') }}</span>
                <span class="flex items-center gap-1.5"><span class="text-emerald-500">✓</span> {{ __('trust.free') }}</span>
                <span class="flex items-center gap-1.5"><span class="text-emerald-500">✓</span> {{ __('trust.transparent') }}</span>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row justify-between items-center gap-2 text-xs text-slate-600">
            <p>
                {{ __('footer.data_by') }}
                <a href="https://www.coingecko.com" target="_blank" rel="noopener" class="text-blue-500 hover:text-blue-400">CoinGecko</a>
                &amp;
                <a href="https://alternative.me" target="_blank" rel="noopener" class="text-blue-500 hover:text-blue-400">Alternative.me</a>
                &nbsp;·&nbsp;
                {{ str_replace(':year', date('Y'), __('footer.copyright')) }}
                {{ __('footer.not_financial') }}.
            </p>
            <p>
                <a href="/sitemap.xml" class="hover:text-slate-400">{{ __('footer.sitemap') }}</a>
                &nbsp;·&nbsp;
                <a href="/robots.txt" class="hover:text-slate-400">{{ __('footer.robots') }}</a>
                &nbsp;·&nbsp;
                <button type="button" @click="$store.consent.open()" class="hover:text-slate-400">{{ __('footer.cookies') }}</button>
            </p>
        </div>
    </div>
</footer>

<x-cookie-consent />
<x-newsletter-popup />
<x-analytics />

@stack('scripts')
</body>
</html>
