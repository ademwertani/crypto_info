{{--
    Headlines imported from publishers' feeds (App\Models\News) that have no
    article of ours. Title, source and time only: the text belongs to the
    publisher, and the link sends the reader there.
--}}
@props(['headlines'])

@if ($headlines->isNotEmpty())
<section class="mt-12" aria-labelledby="headlines-heading">
    <h2 id="headlines-heading" class="text-xl font-bold text-white">{{ __('news.headlines_title') }}</h2>
    <p class="mb-4 mt-1 text-sm text-slate-400">{{ __('news.headlines_subtitle') }}</p>

    <ul class="glass divide-y divide-slate-800/60 overflow-hidden rounded-2xl">
        @foreach ($headlines as $item)
        <li>
            <a href="{{ $item->url }}" target="_blank" rel="noopener nofollow"
               class="group flex flex-col gap-1 px-5 py-3.5 transition hover:bg-slate-800/40 sm:flex-row sm:items-baseline sm:justify-between sm:gap-6">
                <span lang="en" class="text-sm font-medium text-slate-200 transition group-hover:text-blue-400">{{ $item->title }}</span>
                <span class="shrink-0 text-xs text-slate-500">
                    {{ $item->source }} · <time datetime="{{ $item->published_at->toIso8601String() }}">{{ $item->published_at->diffForHumans() }}</time> ↗
                </span>
            </a>
        </li>
        @endforeach
    </ul>
</section>
@endif
