{{-- The latest articles of the blog, and the way to the guides and comparisons. --}}
@if ($editorsPicks->isNotEmpty())
<section class="home-section learn" aria-labelledby="learn-title">
    <div class="learn-intro">
        <h2 id="learn-title">{{ __('home.learn_title') }}</h2>
        <p>{{ __('home.learn_text') }}</p>
        <ul>
            @foreach ([
                [route('blog.index'), __('blog.title')],
                [route('guides.index'), __('guides.index_title')],
                [route('platforms.compare'), __('footer.compare_platforms')],
                [route('crypto.compare.chooser'), __('compare.choose_title')],
            ] as [$url, $label])
            <li><a href="{{ $url }}">{{ $label }}<x-ui.icon name="arrow-right" class="rtl-flip" /></a></li>
            @endforeach
        </ul>
    </div>

    <ul class="learn-list">
        @foreach ($editorsPicks as $article)
        <li>
            <a href="{{ route('blog.show', $article->slug) }}">
                @if ($article->cover_image_url)
                <img src="{{ $article->cover_image_url }}" alt="" width="160" height="112" loading="lazy" decoding="async">
                @endif
                <span class="min-w-0">
                    @if ($article->category)
                    <span class="learn-category">{{ $article->category->name }}</span>
                    @endif
                    <strong>{{ $article->title }}</strong>
                    @if ($article->excerpt)
                    <span class="learn-excerpt">{{ $article->excerpt }}</span>
                    @endif
                </span>
            </a>
        </li>
        @endforeach
    </ul>
</section>
@endif
