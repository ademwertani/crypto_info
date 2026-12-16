@extends('layouts.app')
@section('content')

<x-ui.breadcrumbs :current="__('blog.title')" />

<div class="mb-6">
    <h1 class="text-3xl font-extrabold text-white mb-2">{{ __('blog.title') }}</h1>
    <p class="text-slate-400">{{ __('blog.subtitle') }}</p>
</div>

{{-- Category filter --}}
<div class="mb-6 flex flex-wrap gap-2">
    <a href="{{ route('blog.index') }}"
       class="chip" @if(!$category) aria-current="true" @endif>
        {{ __('blog.all_categories') }}
    </a>
    @foreach($categories as $cat)
        <a href="{{ route('blog.index', ['category' => $cat->slug]) }}"
           class="chip" @if($category && $category->id === $cat->id) aria-current="true" @endif>
            {{ $cat->name }}
        </a>
    @endforeach
</div>

@if($articles->isEmpty())
    <div class="flex flex-col items-center justify-center gap-3 py-20 text-slate-500">
        <p class="font-medium">{{ __('blog.no_articles') }}</p>
    </div>
@else

<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
    @foreach($articles as $article)
        <x-content-card
            :href="route('blog.show', $article->slug)"
            :title="$article->title"
            :excerpt="$article->excerpt"
            :category-label="$article->category?->name"
            :image="$article->cover_image_url"
            :date="$article->published_at"
            :reading-time="$article->reading_time"
        />
    @endforeach
</div>

<div class="mt-8 flex justify-center">
    {{ $articles->links() }}
</div>

@endif

@endsection
