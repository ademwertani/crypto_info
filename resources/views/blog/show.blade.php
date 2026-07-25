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
            <li><a href="{{ route('blog.index') }}" class="hover:text-white transition">{{ __('blog.title') }}</a></li>
            <li aria-hidden="true">/</li>
            <li class="text-slate-300 truncate max-w-[16rem]">{{ $article->title }}</li>
        </ol>
    </nav>

    <div class="lg:grid lg:grid-cols-[1fr_280px] lg:gap-8 items-start">

        <div class="min-w-0 max-w-3xl">

            <div class="mb-5">
                @if($article->category)
                    <a href="{{ route('blog.index', ['category' => $article->category->slug]) }}"
                       class="mb-3 inline-block rounded-md bg-blue-950/50 border border-blue-800/30 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-blue-400 hover:bg-blue-900/40 transition">
                        {{ $article->category->name }}
                    </a>
                @endif
                <h1 class="text-3xl font-extrabold text-white mb-2 leading-tight">{{ $article->title }}</h1>

                {{-- Author block --}}
                <div class="flex items-center gap-2.5 mb-3">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-blue-500 to-blue-700 font-bold text-white text-xs">CI</div>
                    <div class="text-xs text-slate-500 leading-tight">
                        <p class="text-slate-300 font-medium">{{ $article->author_name }}</p>
                        <p>
                            {{ __('blog.published_on') }} {{ optional($article->published_at)->format('F d, Y') }}
                            @if($article->updated_at && $article->published_at && $article->updated_at->gt($article->published_at->addDay()))
                                &nbsp;·&nbsp; {{ __('blog.updated_on') }} {{ $article->updated_at->format('F d, Y') }}
                            @endif
                            &nbsp;·&nbsp; {{ __('news.reading_time', ['count' => $article->reading_time]) }}
                        </p>
                    </div>
                </div>

                <x-trust-badges variant="blog" :auto-published="$article->author_name === 'CryptoInfo AI Draft'" />
            </div>

            @if($article->cover_image_url)
                <div class="mb-6 h-56 sm:h-72 w-full overflow-hidden rounded-2xl bg-slate-800/60">
                    <img src="{{ $article->cover_image_url }}" alt="{{ e($article->title) }}" title="{{ e($article->title) }}"
                         class="h-full w-full object-cover" width="800" height="288" loading="lazy" decoding="async">
                </div>
            @endif

            @if(!empty($article->key_takeaways))
            <div class="mb-6 glass rounded-2xl p-5 border border-blue-800/30">
                <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-blue-400">{{ __('blog.key_takeaways') }}</p>
                <ul class="space-y-2 text-sm text-slate-300">
                    @foreach($article->key_takeaways as $point)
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
                @foreach($article->blocksWithHeadingAnchors() as $html)
                    <div class="article-section text-sm text-slate-300 leading-relaxed">
                        {!! $html !!}
                    </div>
                @endforeach
            </article>

            @if(!empty($article->faq))
            <div class="mt-8">
                <h2 class="mb-3 text-lg font-bold text-white">{{ __('blog.faq_title') }}</h2>
                <div class="space-y-2">
                    @foreach($article->faq as $item)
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
                @include('blog._share-buttons', ['article' => $article])
            </div>

            @if($relatedCoins->isNotEmpty())
            <div class="mt-6 glass rounded-2xl p-5">
                <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('blog.related_coins') }}</p>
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

            @if($related->isNotEmpty())
            <div class="mt-8">
                <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('blog.related_articles') }}</p>
                <div class="grid gap-4 sm:grid-cols-3">
                    @foreach($related as $r)
                        <a href="{{ route('blog.show', $r->slug) }}" class="glass rounded-xl p-4 hover:border-blue-700/50 transition">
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
                    <a href="{{ route('blog.show', $previous->slug) }}" class="glass rounded-xl p-4 hover:border-blue-700/50 transition">
                        <p class="text-[10px] uppercase tracking-wider text-slate-500 mb-1">{{ __('blog.previous') }}</p>
                        <p class="font-semibold text-white text-sm leading-snug line-clamp-2">{{ $previous->title }}</p>
                    </a>
                @else
                    <span></span>
                @endif
                @if($next)
                    <a href="{{ route('blog.show', $next->slug) }}" class="glass rounded-xl p-4 hover:border-blue-700/50 transition text-right">
                        <p class="text-[10px] uppercase tracking-wider text-slate-500 mb-1">{{ __('blog.next') }}</p>
                        <p class="font-semibold text-white text-sm leading-snug line-clamp-2">{{ $next->title }}</p>
                    </a>
                @endif
            </div>
            @endif

            <div class="mt-8">
                <a href="{{ route('blog.index') }}" class="text-sm text-blue-400 hover:underline">{{ __('blog.back_to_blog') }}</a>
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
                    @include('blog._share-buttons', ['article' => $article])
                </div>
            </div>
        </aside>

    </div>

</div>

@endsection
