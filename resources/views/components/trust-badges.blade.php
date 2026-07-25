{{--
    Contextual trust signals for content pages — deliberately smaller and
    more specific than the global footer row (see layouts/app.blade.php),
    so the two don't just repeat each other on the same page. Each branch
    below states a claim that's actually true for how THIS piece of content
    came to be published — never a blanket claim for the whole content type:
    - 'news'          → AI-drafted from real reporting, published without a
                         human review step (see
                         NewsPostGeneratorService/GenerateNewsPosts — this is
                         true for every NewsPost, no per-record check needed)
    - 'blog' + $autoPublished → AI-generated AND auto-published with no
                         review step (see GenerateArticles) — pass
                         $autoPublished = true only for records the pipeline
                         actually published unreviewed (see blog.show,
                         keyed off author_name === 'CryptoInfo AI Draft'),
                         never a static default, so a hand-written/edited
                         article never carries a claim that isn't true of it.
    - 'blog' otherwise → genuinely human-authored or human-reviewed before
                         publish (anything created/edited by hand in Filament)
--}}
@props(['variant' => 'blog', 'autoPublished' => false])

<div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11px] text-slate-500">
    @if($variant === 'news')
        <span class="flex items-center gap-1.5"><span class="text-emerald-500">✓</span> {{ __('trust.ai_real_reporting') }}</span>
    @elseif($autoPublished)
        <span class="flex items-center gap-1.5"><span class="text-emerald-500">✓</span> {{ __('trust.ai_auto_published') }}</span>
    @else
        <span class="flex items-center gap-1.5"><span class="text-emerald-500">✓</span> {{ __('trust.human_reviewed') }}</span>
    @endif
    <span class="flex items-center gap-1.5"><span class="text-emerald-500">✓</span> {{ __('trust.educational_only') }}</span>
    <span class="flex items-center gap-1.5"><span class="text-emerald-500">✓</span> {{ __('trust.transparent') }}</span>
</div>
