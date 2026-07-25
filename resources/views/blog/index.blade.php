@extends('layouts.app')
@section('content')

<nav class="text-xs text-slate-500 mb-6" aria-label="Breadcrumb">
    <ol class="flex items-center gap-1.5">
        <li><a href="{{ route('crypto.index') }}" class="hover:text-white transition">Home</a></li>
        <li aria-hidden="true">/</li>
        <li class="text-slate-300">{{ __('blog.title') }}</li>
    </ol>
</nav>

<div class="mb-6">
    <h1 class="text-3xl font-extrabold text-white mb-2">{{ __('blog.title') }}</h1>
    <p class="text-slate-400">{{ __('blog.subtitle') }}</p>
</div>

{{-- Category filter --}}
<div class="mb-6 flex flex-wrap gap-2">
    <a href="{{ route('blog.index') }}"
       class="rounded-lg border px-3 py-1.5 text-xs font-medium transition {{ !$category ? 'border-blue-600 bg-blue-600/20 text-blue-400' : 'border-slate-700 text-slate-400 hover:border-slate-500 hover:text-white' }}">
        {{ __('blog.all_categories') }}
    </a>
    @foreach($categories as $cat)
        <a href="{{ route('blog.index', ['category' => $cat->slug]) }}"
           class="rounded-lg border px-3 py-1.5 text-xs font-medium transition {{ $category && $category->id === $cat->id ? 'border-blue-600 bg-blue-600/20 text-blue-400' : 'border-slate-700 text-slate-400 hover:border-slate-500 hover:text-white' }}">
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
