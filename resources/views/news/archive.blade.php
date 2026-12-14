@extends('layouts.app')
@section('content')

<nav class="text-xs text-slate-500 mb-6" aria-label="Breadcrumb">
    <ol class="flex items-center gap-1.5">
        <li><a href="{{ route('crypto.index') }}" class="hover:text-white transition">Home</a></li>
        <li aria-hidden="true">/</li>
        <li><a href="{{ route('news.index') }}" class="hover:text-white transition">{{ __('news.title') }}</a></li>
        <li aria-hidden="true">/</li>
        <li class="text-slate-300">{{ __('news.archive_title') }}</li>
    </ol>
</nav>

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-3xl font-extrabold text-white mb-2">{{ __('news.archive_title') }}</h1>
        <p class="text-slate-400">{{ __('news.archive_subtitle') }}</p>
    </div>
    <a href="{{ route('news.today') }}" class="rounded-lg border border-blue-800/40 bg-blue-950/20 px-3 py-1.5 text-xs font-medium text-blue-400 hover:bg-blue-900/30 transition">
        {{ __('news.today_title') }} →
    </a>
</div>

{{-- Filters --}}
<form method="GET" action="{{ route('news.archive') }}" class="mb-6 flex flex-wrap items-end gap-3" role="search">
    <div>
        <label for="filter-category" class="block text-[10px] uppercase tracking-wider text-slate-500 mb-1">{{ __('news.filter_category') }}</label>
        <select id="filter-category" name="category" onchange="this.form.submit()"
                class="rounded-lg border border-slate-700/60 bg-slate-800/60 py-2 px-3 text-sm text-slate-100 outline-none focus:border-blue-500/80">
            <option value="">{{ __('news.all_categories') }}</option>
            @foreach(\App\Models\NewsPost::CATEGORIES as $cat)
                <option value="{{ $cat }}" @selected($category === $cat)>{{ __('news.category.'.$cat) }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="filter-month" class="block text-[10px] uppercase tracking-wider text-slate-500 mb-1">{{ __('news.filter_month') }}</label>
        <select id="filter-month" name="month" onchange="this.form.submit()"
                class="rounded-lg border border-slate-700/60 bg-slate-800/60 py-2 px-3 text-sm text-slate-100 outline-none focus:border-blue-500/80">
            <option value="0">{{ __('news.all_months') }}</option>
            @foreach(range(1, 12) as $m)
                <option value="{{ $m }}" @selected($month === $m)>{{ \Illuminate\Support\Carbon::create()->month($m)->translatedFormat('F') }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="filter-year" class="block text-[10px] uppercase tracking-wider text-slate-500 mb-1">{{ __('news.filter_year') }}</label>
        <select id="filter-year" name="year" onchange="this.form.submit()"
                class="rounded-lg border border-slate-700/60 bg-slate-800/60 py-2 px-3 text-sm text-slate-100 outline-none focus:border-blue-500/80">
            <option value="0">{{ __('news.all_years') }}</option>
            @foreach($years as $y)
                <option value="{{ $y }}" @selected($year === $y)>{{ $y }}</option>
            @endforeach
        </select>
    </div>

    @if($category !== '' || $month > 0 || $year > 0)
        <a href="{{ route('news.archive') }}" class="rounded-lg border border-slate-700 px-3 py-2 text-xs text-slate-400 hover:border-slate-500 hover:text-white transition">
            {{ __('news.clear_filters') }}
        </a>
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
