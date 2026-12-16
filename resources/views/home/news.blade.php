{{--
    News of the homepage. $todayNews falls back to older posts on a quiet day
    (see CryptoController::homeSections), so the title says which of the two
    it is. Posts have no picture: the first one is set apart by its size.
--}}
@php
    $isToday = $todayNews->first()?->published_at?->isToday();
    [$lead, $others] = [$todayNews->first(), $todayNews->skip(1)];
@endphp

@if ($lead)
<section class="home-section" aria-labelledby="news-title">
    <header class="section-head section-head-link">
        <h2 id="news-title">{{ $isToday ? __('home.today_news') : __('home.latest_news') }}</h2>
        <a href="{{ $isToday ? route('news.today') : route('news.index') }}" class="text-link">{{ __('home.view_all') }}<x-ui.icon name="arrow-right" class="rtl-flip" /></a>
    </header>

    <div class="news">
        <article class="news-lead">
            <p class="news-meta"><span>{{ $lead->categoryLabel() }}</span> <time datetime="{{ $lead->published_at->toIso8601String() }}">{{ $lead->published_at->diffForHumans() }}</time></p>
            <h3><a href="{{ route('news.show', $lead->slug) }}">{{ $lead->title }}</a></h3>
            @if ($lead->excerpt)
            <p class="news-excerpt">{{ $lead->excerpt }}</p>
            @endif
        </article>

        @if ($others->isNotEmpty())
        <ul class="news-list">
            @foreach ($others as $post)
            <li>
                <p class="news-meta"><span>{{ $post->categoryLabel() }}</span> <time datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->diffForHumans() }}</time></p>
                <h3><a href="{{ route('news.show', $post->slug) }}">{{ $post->title }}</a></h3>
            </li>
            @endforeach
        </ul>
        @endif

        @if ($trendingNews->isNotEmpty())
        <div class="news-ranked">
            <h3>{{ __('home.trending_news') }}</h3>
            <ol>
                @foreach ($trendingNews as $post)
                <li><a href="{{ route('news.show', $post->slug) }}">{{ $post->title }}</a></li>
                @endforeach
            </ol>
        </div>
        @endif
    </div>
</section>
@endif
