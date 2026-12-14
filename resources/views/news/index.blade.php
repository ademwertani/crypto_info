@extends('layouts.app')
@section('content')

<nav class="text-xs text-slate-500 mb-6" aria-label="Breadcrumb">
    <ol class="flex items-center gap-1.5">
        <li><a href="{{ route('crypto.index') }}" class="hover:text-white transition">Home</a></li>
        <li aria-hidden="true">/</li>
        <li class="text-slate-300">{{ __('news.title') }}</li>
    </ol>
</nav>

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-3xl font-extrabold text-white mb-2">{{ __('news.title') }}</h1>
        <p class="text-slate-400">{{ __('news.subtitle') }}</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('news.today') }}" class="rounded-lg border border-blue-800/40 bg-blue-950/20 px-3 py-1.5 text-xs font-medium text-blue-400 hover:bg-blue-900/30 transition">
            {{ __('news.today_title') }} →
        </a>
        <a href="{{ route('news.archive') }}" class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs font-medium text-slate-400 hover:border-slate-500 hover:text-white transition">
            {{ __('news.archive_title') }}
        </a>
    </div>
</div>

{{-- Search --}}
<form method="GET" action="{{ route('news.index') }}" class="mb-6 max-w-md" role="search">
    <label for="news-search" class="sr-only">{{ __('news.search_placeholder') }}</label>
    <div class="relative">
        <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400"
             fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/>
        </svg>
        <input id="news-search" type="search" name="search" value="{{ $search }}"
               placeholder="{{ __('news.search_placeholder') }}" autocomplete="off"
               class="w-full rounded-lg border border-slate-700/60 bg-slate-800/60 py-2 pl-10 pr-4 text-sm text-slate-100 placeholder-slate-500 outline-none focus:border-blue-500/80 focus:bg-slate-800 focus:ring-1 focus:ring-blue-500/40 transition-all">
    </div>
</form>

@if($news->isEmpty() && $headlines->isEmpty())
    <div class="flex flex-col items-center justify-center gap-3 py-20 text-slate-500">
        <p class="font-medium">{{ __('news.no_results') }}</p>
    </div>
@elseif($news->isNotEmpty())

<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
    @foreach($news as $post)
        <x-content-card
            :href="route('news.show', $post->slug)"
            :title="$post->title"
            :excerpt="$post->excerpt"
            :category-label="$post->categoryLabel()"
            :date="$post->published_at"
            :reading-time="$post->reading_time"
            :badge="$post->isBreaking() ? 'breaking' : null"
        />
    @endforeach
</div>

<div class="mt-8 flex justify-center">
    {{ $news->links() }}
</div>

@endif

<x-news-headlines :headlines="$headlines" />

@endsection
