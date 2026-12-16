{{--
    Contextual trust signals for content pages — deliberately smaller and
    more specific than the global footer row (see layouts/app.blade.php),
    so the two don't just repeat each other on the same page. Each branch
    below states a claim that's actually true for how THIS piece of content
    came to be published — never a blanket claim for the whole content type:
    - 'news'          → AI-drafted from real reporting. Most posts are
                         published after automatic checks against the source,
                         the others after a person has read them (see
                         App\Services\NewsPipelineService): the label claims
                         neither, so it is true for every NewsPost.
    - 'blog' + $autoPublished → AI-generated AND published without anyone
                         reading it first — pass $autoPublished = true only
                         for those records (Article::wasPublishedUnreviewed()),
                         never a static default, so a hand-written/edited
                         article never carries a claim that isn't true of it.
    - 'blog' otherwise → genuinely human-authored or human-reviewed before
                         publish (anything created/edited by hand in Filament)
--}}
@props(['variant' => 'blog', 'autoPublished' => false])

<div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-ink-faint">
    @if($variant === 'news')
        <span class="flex items-center gap-1.5"><x-ui.icon name="check" class="h-3.5 w-3.5 text-up" /> {{ __('trust.ai_real_reporting') }}</span>
    @elseif($autoPublished)
        <span class="flex items-center gap-1.5"><x-ui.icon name="check" class="h-3.5 w-3.5 text-up" /> {{ __('trust.ai_auto_published') }}</span>
    @else
        <span class="flex items-center gap-1.5"><x-ui.icon name="check" class="h-3.5 w-3.5 text-up" /> {{ __('trust.human_reviewed') }}</span>
    @endif
    <span class="flex items-center gap-1.5"><x-ui.icon name="check" class="h-3.5 w-3.5 text-up" /> {{ __('trust.educational_only') }}</span>
    <span class="flex items-center gap-1.5"><x-ui.icon name="check" class="h-3.5 w-3.5 text-up" /> {{ __('trust.transparent') }}</span>
</div>
