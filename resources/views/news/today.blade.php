@extends('layouts.app')
@section('content')

<x-ui.breadcrumbs :trail="[__('news.title') => route('news.index')]" :current="__('news.today_title')" />

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <div class="mb-2 flex items-center gap-2">
            <span class="live-dot" aria-hidden="true"></span>
            <h1 class="text-3xl font-extrabold text-white">{{ __('news.today_title') }}</h1>
        </div>
        <p class="text-slate-400">{{ __('news.today_subtitle') }}</p>
    </div>
    <x-ui.button :href="route('news.archive')" variant="secondary" size="sm">
        {{ __('news.archive_title') }} →
    </x-ui.button>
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
