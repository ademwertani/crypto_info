@extends('layouts.app')
@section('content')

<nav class="text-xs text-slate-500 mb-6" aria-label="Breadcrumb">
    <ol class="flex items-center gap-1.5">
        <li><a href="{{ route('crypto.index') }}" class="hover:text-white transition">Home</a></li>
        <li aria-hidden="true">/</li>
        <li><a href="{{ route('news.index') }}" class="hover:text-white transition">{{ __('news.title') }}</a></li>
        <li aria-hidden="true">/</li>
        <li class="text-slate-300">{{ __('news.today_title') }}</li>
    </ol>
</nav>

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <div class="mb-2 flex items-center gap-2">
            <span class="relative flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
            </span>
            <h1 class="text-3xl font-extrabold text-white">{{ __('news.today_title') }}</h1>
        </div>
        <p class="text-slate-400">{{ __('news.today_subtitle') }}</p>
    </div>
    <a href="{{ route('news.archive') }}" class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs font-medium text-slate-400 hover:border-slate-500 hover:text-white transition">
        {{ __('news.archive_title') }} →
    </a>
</div>

@if($news->isEmpty())
    <div class="flex flex-col items-center justify-center gap-3 py-20 text-slate-500">
        <p class="font-medium">{{ __('news.no_today') }}</p>
        <a href="{{ route('news.index') }}" class="text-blue-400 hover:underline text-sm">{{ __('news.back_to_news') }}</a>
    </div>
@else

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
