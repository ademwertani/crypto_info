{{--
    Shared card for every news/article listing (Today's News, Archive, News
    index, Blog index, homepage sections) — one place to keep image ratio,
    badges, hover animation and typography consistent instead of redrawing
    the card per page.
--}}
@props([
    'href',
    'title',
    'excerpt' => null,
    'categoryLabel' => null,
    'date' => null,
    'readingTime' => null,
    'badge' => null, // 'breaking' | 'trending' | null
    'image' => null,
    'imageAlt' => null,
    'compact' => false,
])

@php
    $badgeStyles = [
        'breaking' => 'bg-red-500/15 border-red-500/30 text-red-400',
        'trending' => 'bg-amber-500/15 border-amber-500/30 text-amber-400',
    ];
@endphp

<a href="{{ $href }}"
   class="glass rounded-2xl overflow-hidden group flex flex-col transition-all duration-300 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-black/20">
    <div class="relative h-40 w-full shrink-0 overflow-hidden bg-slate-800/60">
        @if($image)
            <img src="{{ $image }}" alt="{{ $imageAlt ?? e($title) }}" title="{{ $imageAlt ?? e($title) }}"
                 class="h-40 w-full object-cover group-hover:scale-105 transition-transform duration-300"
                 width="400" height="160" loading="lazy" decoding="async">
        @else
            <div class="h-40 w-full flex items-center justify-center bg-gradient-to-br from-slate-800 to-slate-900 text-slate-600 text-xs font-semibold uppercase tracking-wider">
                CryptoInfo
            </div>
        @endif

        @if($badge && isset($badgeStyles[$badge]))
            <span class="absolute top-2.5 {{ app()->getLocale() === 'ar' ? 'right-2.5' : 'left-2.5' }} inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider backdrop-blur-sm {{ $badgeStyles[$badge] }}">
                <span class="relative flex h-1.5 w-1.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-current opacity-60"></span>
                    <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-current"></span>
                </span>
                {{ $badge === 'breaking' ? __('news.breaking') : __('news.trending_badge') }}
            </span>
        @endif
    </div>

    <div class="p-5 flex flex-col flex-1">
        @if($categoryLabel)
            <span class="mb-2 inline-block w-fit rounded-md bg-blue-950/50 border border-blue-800/30 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-blue-400">
                {{ $categoryLabel }}
            </span>
        @endif

        <h2 class="font-bold text-white leading-snug mb-2 group-hover:text-blue-400 transition-colors {{ $compact ? 'text-sm line-clamp-2' : '' }}">
            {{ $title }}
        </h2>

        @if($excerpt && ! $compact)
            <p class="text-sm text-slate-400 leading-relaxed line-clamp-3 mb-3">{{ $excerpt }}</p>
        @endif

        <div class="mt-auto flex items-center gap-2 text-xs text-slate-600">
            @if($date)
                <span>{{ $date->format('M d, Y') }}</span>
            @endif
            @if($date && $readingTime)
                <span aria-hidden="true">·</span>
            @endif
            @if($readingTime)
                <span>{{ __('news.reading_time', ['count' => $readingTime]) }}</span>
            @endif
        </div>
    </div>
</a>
