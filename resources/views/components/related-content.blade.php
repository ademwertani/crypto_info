{{--
    Automatic internal-linking block for money pages. See
    App\View\Components\RelatedContent for how each section is derived —
    every link here is a plain crawlable <a href>, nothing JS-driven.
--}}
@if($pillar)
<div class="mt-8 glass rounded-2xl p-5 border border-blue-800/30">
    <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-blue-400">{{ __('guides.pillar_title') }}</p>
    <a href="{{ route('guides.show', $pillar->slug) }}" class="font-semibold text-white text-sm leading-snug hover:text-blue-400 transition">
        {{ $pillar->h1 }} →
    </a>
</div>
@endif

@if($satellites->isNotEmpty())
<div class="mt-8">
    <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">
        {{ $isPillar ? __('guides.hub_title') : __('guides.satellites_title') }}
    </p>
    <div class="grid gap-4 sm:grid-cols-3">
        @foreach($satellites as $satellite)
            <a href="{{ route('guides.show', $satellite->slug) }}" class="glass rounded-xl p-4 hover:border-blue-700/50 transition">
                <p class="font-semibold text-white text-sm leading-snug">{{ $satellite->h1 }}</p>
            </a>
        @endforeach
    </div>
</div>
@endif

@if($relatedCoins->isNotEmpty())
<div class="mt-8 glass rounded-2xl p-5">
    <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('guides.related_coins') }}</p>
    <div class="flex flex-wrap gap-2">
        @foreach($relatedCoins as $coin)
            <a href="{{ route('crypto.show', $coin->slug) }}"
               class="flex items-center gap-2 rounded-lg border border-slate-700 px-3 py-2 text-sm text-slate-300 hover:border-blue-500 hover:text-white transition">
                @if($coin->image_url)
                    <img src="{{ $coin->displayImageUrl() }}" alt="{{ e($coin->name) }}" class="h-5 w-5 rounded-full" width="20" height="20" loading="lazy">
                @endif
                {{ $coin->name }}
                <span class="text-xs text-slate-500 uppercase">{{ $coin->symbol }}</span>
            </a>
        @endforeach
    </div>
</div>
@endif

@if($comparisons->isNotEmpty())
<div class="mt-8">
    <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('guides.comparisons_title') }}</p>
    <div class="flex flex-wrap gap-2">
        @foreach($comparisons as $pair)
            <a href="{{ route('crypto.compare', ['slugA' => $pair['a']->slug, 'slugB' => $pair['b']->slug]) }}"
               class="rounded-lg border border-slate-700 px-3 py-2 text-sm text-slate-300 hover:border-blue-500 hover:text-white transition">
                {{ $pair['a']->name }} {{ __('guides.vs') }} {{ $pair['b']->name }}
            </a>
        @endforeach
    </div>
</div>
@endif
