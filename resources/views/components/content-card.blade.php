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
    $badgeTones = ['breaking' => 'down', 'trending' => 'warn'];
@endphp

<a href="{{ $href }}"
   class="card group flex flex-col overflow-hidden">
    <div class="relative h-40 w-full shrink-0 overflow-hidden bg-raised">
        @if($image)
            <img src="{{ $image }}" alt="{{ $imageAlt ?? e($title) }}" title="{{ $imageAlt ?? e($title) }}"
                 class="h-40 w-full object-cover group-hover:scale-105 transition-transform duration-300"
                 width="400" height="160" loading="lazy" decoding="async">
        @else
            <div class="card-placeholder" aria-hidden="true"></div>
        @endif

        @if($badge && isset($badgeTones[$badge]))
            <span class="absolute start-2.5 top-2.5 rounded-md bg-surface">
                <x-ui.badge :tone="$badgeTones[$badge]" :live="$badge === 'breaking'">{{ $badge === 'breaking' ? __('news.breaking') : __('news.trending_badge') }}</x-ui.badge>
            </span>
        @endif
    </div>

    <div class="p-5 flex flex-col flex-1">
        @if($categoryLabel)
            <x-ui.badge tone="violet" class="mb-2">{{ $categoryLabel }}</x-ui.badge>
        @endif

        <h2 class="mb-2 font-bold leading-snug text-ink transition-colors group-hover:text-accent {{ $compact ? 'text-sm line-clamp-2' : '' }}">
            {{ $title }}
        </h2>

        @if($excerpt && ! $compact)
            <p class="text-sm leading-relaxed text-ink-muted line-clamp-3 mb-3">{{ $excerpt }}</p>
        @endif

        <div class="mt-auto flex items-center gap-2 text-xs text-ink-faint">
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
