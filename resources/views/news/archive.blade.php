@extends('layouts.app')
@section('content')

<x-ui.breadcrumbs :trail="[__('news.title') => route('news.index')]" :current="__('news.archive_title')" />

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-3xl font-extrabold text-white mb-2">{{ __('news.archive_title') }}</h1>
        <p class="text-slate-400">{{ __('news.archive_subtitle') }}</p>
    </div>
    <x-ui.button :href="route('news.today')" variant="secondary" size="sm">
        {{ __('news.today_title') }} →
    </x-ui.button>
</div>

{{-- Filters --}}
<form method="GET" action="{{ route('news.archive') }}" class="mb-6 flex flex-wrap items-end gap-3" role="search">
    <div>
        <label for="filter-category" class="field-label">{{ __('news.filter_category') }}</label>
        <select id="filter-category" name="category" onchange="this.form.submit()"
                class="field w-auto">
            <option value="">{{ __('news.all_categories') }}</option>
            @foreach(\App\Models\NewsPost::CATEGORIES as $cat)
                <option value="{{ $cat }}" @selected($category === $cat)>{{ __('news.category.'.$cat) }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="filter-month" class="field-label">{{ __('news.filter_month') }}</label>
        <select id="filter-month" name="month" onchange="this.form.submit()"
                class="field w-auto">
            <option value="0">{{ __('news.all_months') }}</option>
            @foreach(range(1, 12) as $m)
                <option value="{{ $m }}" @selected($month === $m)>{{ \Illuminate\Support\Carbon::create()->month($m)->translatedFormat('F') }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="filter-year" class="field-label">{{ __('news.filter_year') }}</label>
        <select id="filter-year" name="year" onchange="this.form.submit()"
                class="field w-auto">
            <option value="0">{{ __('news.all_years') }}</option>
            @foreach($years as $y)
                <option value="{{ $y }}" @selected($year === $y)>{{ $y }}</option>
            @endforeach
        </select>
    </div>

    @if($category !== '' || $month > 0 || $year > 0)
        <x-ui.button :href="route('news.archive')" variant="secondary" size="sm">
            {{ __('news.clear_filters') }}
        </x-ui.button>
    @endif
</form>

@if($news->isEmpty())
    <div class="flex flex-col items-center justify-center gap-3 py-20 text-slate-500">
        <p class="font-medium">{{ __('news.no_results') }}</p>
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
        />
    @endforeach
</div>

<div class="mt-8 flex justify-center">
    {{ $news->links() }}
</div>

@endif

@endsection
