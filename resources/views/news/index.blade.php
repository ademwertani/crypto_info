@extends('layouts.app')
@section('content')

<x-ui.breadcrumbs :current="__('news.title')" />

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-3xl font-extrabold text-white mb-2">{{ __('news.title') }}</h1>
        <p class="text-slate-400">{{ __('news.subtitle') }}</p>
    </div>
    <div class="flex items-center gap-2">
        <x-ui.button :href="route('news.today')" variant="secondary" size="sm">
            {{ __('news.today_title') }} →
        </x-ui.button>
        <x-ui.button :href="route('news.archive')" variant="secondary" size="sm">
            {{ __('news.archive_title') }}
        </x-ui.button>
    </div>
</div>

{{-- Search --}}
<form method="GET" action="{{ route('news.index') }}" class="mb-6 max-w-md" role="search">
    <label for="news-search" class="sr-only">{{ __('news.search_placeholder') }}</label>
    <div class="relative">
        <x-ui.icon name="search" class="pointer-events-none absolute start-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
        <input id="news-search" type="search" name="search" value="{{ $search }}"
               placeholder="{{ __('news.search_placeholder') }}" autocomplete="off"
               class="field ps-10">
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
