@extends('layouts.app')
@section('content')

{{-- Reading progress bar — sticks right below the header (h-16 = 4rem). --}}
<div class="sticky top-16 z-40 h-0.5 w-full bg-slate-800/50" aria-hidden="true">
    <div id="reading-progress-bar" class="h-full bg-gradient-to-r from-blue-500 to-emerald-500"
         x-data
         x-init="
            const update = () => {
                const article = document.getElementById('article-body');
                if (!article) return;
                const rect = article.getBoundingClientRect();
                const total = rect.height - window.innerHeight;
                const scrolled = Math.min(Math.max(-rect.top, 0), Math.max(total, 1));
                $el.style.setProperty('--progress', String(total > 0 ? scrolled / total : 0));
            };
            update();
            window.addEventListener('scroll', update, { passive: true });
            window.addEventListener('resize', update);
         "></div>
</div>

<div class="max-w-6xl mx-auto">

    <nav class="text-xs text-slate-500 mb-6" aria-label="Breadcrumb">
        <ol class="flex items-center gap-1.5">
            <li><a href="{{ route('crypto.index') }}" class="hover:text-white transition">Home</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('news.index') }}" class="hover:text-white transition">{{ __('news.title') }}</a></li>
            <li aria-hidden="true">/</li>
            <li class="text-slate-300 truncate max-w-[16rem]">{{ $news->title }}</li>
        </ol>
    </nav>

    <div class="lg:grid lg:grid-cols-[1fr_280px] lg:gap-8 items-start">

        <div class="min-w-0 max-w-3xl">

            <div class="mb-5">
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <span class="inline-block rounded-md bg-blue-950/50 border border-blue-800/30 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-blue-400">
                        {{ $news->categoryLabel() }}
                    </span>
                    @if($news->isBreaking())
                        <span class="inline-flex items-center gap-1 rounded-md bg-red-500/15 border border-red-500/30 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-red-400">
                            <span class="relative flex h-1.5 w-1.5">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-current opacity-60"></span>
                                <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-current"></span>
                            </span>
                            {{ __('news.breaking') }}
                        </span>
                    @endif
                </div>

                <h1 class="text-3xl font-extrabold text-white mb-2 leading-tight">{{ $news->title }}</h1>

                <p class="text-xs text-slate-500 mb-3">
                    {{ $news->author_name ?: 'CryptoInfo Editorial Team' }}
                    &nbsp;·&nbsp;
                    {{ __('news.published_on') }} {{ optional($news->published_at)->format('F d, Y \a\t H:i') }}
                    @if($news->updated_at && $news->published_at && $news->updated_at->gt($news->published_at->addMinutes(5)))
                        &nbsp;·&nbsp; {{ __('news.updated_on') }} {{ $news->updated_at->format('F d, Y') }}
                    @endif
                    &nbsp;·&nbsp; {{ __('news.reading_time', ['count' => $news->reading_time]) }}
                </p>

                <x-trust-badges variant="news" />
            </div>

            @if(!empty($news->key_takeaways))
            <div class="mb-6 glass rounded-2xl p-5 border border-blue-800/30">
                <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-blue-400">{{ __('news.key_takeaways') }}</p>
                <ul class="space-y-2 text-sm text-slate-300">
                    @foreach($news->key_takeaways as $point)
                        <li class="flex gap-2"><span class="text-blue-400 shrink-0">→</span><span>{{ $point }}</span></li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if(count($toc) > 1)
            <nav class="mb-6 glass rounded-xl p-4 lg:hidden" aria-label="{{ __('guides.toc_title') }}">
                <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('guides.toc_title') }}</p>
                <ol class="space-y-1 text-sm">
                    @foreach($toc as $item)
                        <li><a href="#{{ $item['id'] }}" class="text-blue-400 hover:underline">{{ $item['label'] }}</a></li>
                    @endforeach
                </ol>
            </nav>
            @endif

            <div class="mb-6">
                @include('partials.content-disclaimer')
            </div>

            <article id="article-body" class="glass rounded-2xl p-6 sm:p-8">
                <div class="article-section text-sm text-slate-300 leading-relaxed">
                    {!! $news->contentWithHeadingAnchors() !!}
                </div>
            </article>

            @if($news->source_url)
            <p class="mt-4 text-xs text-slate-500">
                {{ __('news.source') }}:
                <a href="{{ $news->source_url }}" target="_blank" rel="noopener nofollow" class="text-blue-400 hover:underline">
                    {{ $news->source_name ?: __('news.original_article') }} ↗
                </a>
            </p>
            @endif

            @if(!empty($news->faq))
            <div class="mt-8">
                <h2 class="mb-3 text-lg font-bold text-white">{{ __('guides.faq_title') }}</h2>
                <div class="space-y-2">
                    @foreach($news->faq as $item)
                        @if(!empty($item['q']) && !empty($item['a']))
                        <details class="glass rounded-xl p-4 group">
                            <summary class="cursor-pointer font-semibold text-white text-sm marker:content-none flex items-center justify-between gap-3">
                                <span>{{ $item['q'] }}</span>
                                <span class="text-slate-500 shrink-0 group-open:rotate-180 transition-transform">⌄</span>
                            </summary>
                            <p class="mt-2 text-sm text-slate-400 leading-relaxed">{{ $item['a'] }}</p>
                        </details>
                        @endif
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Share — sticky sidebar takes over on lg+, this stays for mobile/tablet --}}
            <div class="mt-6 flex flex-wrap items-center gap-3 lg:hidden">
                @include('news._share-buttons', ['news' => $news])
            </div>

            @if($relatedCoins->isNotEmpty())
            <div class="mt-8 glass rounded-2xl p-5">
                <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('news.related_coins') }}</p>
                <div class="flex flex-wrap gap-2">
                    @foreach($relatedCoins as $coin)
                        <a href="{{ route('crypto.show', $coin->slug) }}"
                           class="flex items-center gap-2 rounded-lg border border-slate-700 px-3 py-2 text-sm text-slate-300 hover:border-blue-500 hover:text-white transition">
                            @if($coin->image_url)
                                <img src="{{ $coin->image_url }}" alt="{{ e($coin->name) }}" class="h-5 w-5 rounded-full" width="20" height="20" loading="lazy">
                            @endif
                            {{ $coin->name }}
                            <span class="text-xs text-slate-500 uppercase">{{ $coin->symbol }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
            @endif

            @if($recent->isNotEmpty())
            <div class="mt-8">
                <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('news.recent_news') }}</p>
                <div class="grid gap-4 sm:grid-cols-3">
                    @foreach($recent as $r)
                        <a href="{{ route('news.show', $r->slug) }}" class="glass rounded-xl p-4 hover:border-blue-700/50 transition">
                            <p class="font-semibold text-white text-sm leading-snug mb-1">{{ $r->title }}</p>
                            <p class="text-xs text-slate-500">{{ optional($r->published_at)->format('M d, Y') }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
            @endif

            @if($previous || $next)
            <div class="mt-8 grid gap-3 sm:grid-cols-2">
                @if($previous)
                    <a href="{{ route('news.show', $previous->slug) }}" class="glass rounded-xl p-4 hover:border-blue-700/50 transition">
                        <p class="text-[10px] uppercase tracking-wider text-slate-500 mb-1">{{ __('news.previous') }}</p>
                        <p class="font-semibold text-white text-sm leading-snug line-clamp-2">{{ $previous->title }}</p>
                    </a>
                @else
                    <span></span>
                @endif
                @if($next)
                    <a href="{{ route('news.show', $next->slug) }}" class="glass rounded-xl p-4 hover:border-blue-700/50 transition text-right">
                        <p class="text-[10px] uppercase tracking-wider text-slate-500 mb-1">{{ __('news.next') }}</p>
                        <p class="font-semibold text-white text-sm leading-snug line-clamp-2">{{ $next->title }}</p>
                    </a>
                @endif
            </div>
            @endif

            <div class="mt-8">
                <a href="{{ route('news.index') }}" class="text-sm text-blue-400 hover:underline">{{ __('news.back_to_news') }}</a>
            </div>

        </div>

        {{-- Sticky sidebar: TOC + share — lg+ only --}}
        <aside class="hidden lg:block sticky top-24 space-y-4">
            @if(count($toc) > 1)
            <nav class="glass rounded-xl p-4" aria-label="{{ __('guides.toc_title') }}">
                <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('guides.toc_title') }}</p>
                <ol class="space-y-1.5 text-sm max-h-[50vh] overflow-y-auto">
                    @foreach($toc as $item)
                        <li><a href="#{{ $item['id'] }}" class="text-blue-400 hover:underline leading-snug block">{{ $item['label'] }}</a></li>
                    @endforeach
                </ol>
            </nav>
            @endif

            <div class="glass rounded-xl p-4">
                <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('news.share') }}</p>
                <div class="flex flex-wrap items-center gap-2">
                    @include('news._share-buttons', ['news' => $news])
                </div>
            </div>
        </aside>

    </div>

</div>

@endsection
