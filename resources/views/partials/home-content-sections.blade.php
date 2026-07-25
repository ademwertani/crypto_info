{{--
    Homepage content strips (Today's News / Trending News / Editor's Picks) —
    included only on page 1 of the homepage with no active search (see
    CryptoController::homeSections()). Kept as its own partial so the
    already-large crypto/index.blade.php doesn't grow further.
--}}
@if($todayNews->isNotEmpty())
<section class="mt-10" aria-labelledby="home-today-news-heading">
    <div class="mb-4 flex items-end justify-between gap-4">
        <h2 id="home-today-news-heading" class="text-xl font-bold text-white flex items-center gap-2">
            <span class="relative flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
            </span>
            {{ __('home.today_news') }}
        </h2>
        <a href="{{ route('news.today') }}" class="text-xs font-medium text-blue-400 hover:underline shrink-0">{{ __('home.view_all') }} →</a>
    </div>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($todayNews as $post)
            <x-content-card
                :href="route('news.show', $post->slug)"
                :title="$post->title"
                :category-label="$post->categoryLabel()"
                :date="$post->published_at"
                :badge="$post->isBreaking() ? 'breaking' : null"
                compact
            />
        @endforeach
    </div>
</section>
@endif

@if($trendingNews->isNotEmpty())
<section class="mt-10" aria-labelledby="home-trending-news-heading">
    <div class="mb-4 flex items-end justify-between gap-4">
        <h2 id="home-trending-news-heading" class="text-xl font-bold text-white">🔥 {{ __('home.trending_news') }}</h2>
        <a href="{{ route('news.index') }}" class="text-xs font-medium text-blue-400 hover:underline shrink-0">{{ __('home.view_all') }} →</a>
    </div>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($trendingNews as $post)
            <x-content-card
                :href="route('news.show', $post->slug)"
                :title="$post->title"
                :category-label="$post->categoryLabel()"
                :date="$post->published_at"
                badge="trending"
                compact
            />
        @endforeach
    </div>
</section>
@endif

@if($editorsPicks->isNotEmpty())
<section class="mt-10" aria-labelledby="home-editors-picks-heading">
    <div class="mb-4 flex items-end justify-between gap-4">
        <h2 id="home-editors-picks-heading" class="text-xl font-bold text-white">{{ __('home.editors_picks') }}</h2>
        <a href="{{ route('blog.index') }}" class="text-xs font-medium text-blue-400 hover:underline shrink-0">{{ __('home.view_all') }} →</a>
    </div>
    <div class="grid gap-6 sm:grid-cols-3">
        @foreach($editorsPicks as $article)
            <x-content-card
                :href="route('blog.show', $article->slug)"
                :title="$article->title"
                :excerpt="$article->excerpt"
                :category-label="$article->category?->name"
                :image="$article->cover_image_url"
                :date="$article->published_at"
            />
        @endforeach
    </div>
</section>
@endif
