{{--
    Two variants sharing the same $exchanges list (see App\View\Components\AffiliateCta):
    "sidebar" (desktop, sticky) and "mobile" (compact, right after the price
    chart on crypto/show.blade.php). Each hides itself outside its own
    breakpoint so exactly one is ever visible — deliberately duplicated
    markup per variant rather than one shared wrapper toggled by CSS, same
    pattern as the desktop/mobile nav in layouts/app.blade.php.

    No images anywhere in here — that's what keeps this CLS-free: every
    byte needed to lay it out (text lengths aside, which don't reflow after
    paint) is present in the initial server-rendered HTML.
--}}
@if ($variant === 'sidebar')
<div class="hidden lg:block lg:sticky lg:top-20 rounded-xl border border-blue-800/40 bg-blue-950/30 p-4">
    <p class="text-sm font-bold text-white mb-0.5">{{ __('affiliate.cta_title', ['coin' => $coin->name]) }}</p>
    <p class="text-xs text-slate-400 mb-3">{{ __('affiliate.cta_subtitle') }}</p>
    <div class="space-y-2">
        @foreach ($exchanges as $exchange)
            <x-affiliate-link
                :href="$exchange->affiliate_url"
                :network="$exchange->slug"
                placement="coin_page"
                :coin="$coin->slug"
                class="flex items-center justify-between gap-2 rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 hover:border-blue-500 transition"
            >
                <span class="min-w-0">
                    <span class="block text-sm font-semibold text-white truncate">{{ $exchange->name }}</span>
                    <span class="block text-[11px] text-slate-500 truncate">{{ __('platforms.best_for_label') }}: {{ $exchange->best_for }}</span>
                </span>
                <span class="shrink-0 text-xs font-semibold text-blue-400 {{ $isRtl ? 'rtl-flip' : '' }}" aria-hidden="true">→</span>
            </x-affiliate-link>
        @endforeach
    </div>
</div>
@else
<div class="lg:hidden cv-auto mb-6 rounded-xl border border-blue-800/40 bg-blue-950/30 p-4">
    <p class="text-sm font-bold text-white mb-0.5">{{ __('affiliate.cta_title', ['coin' => $coin->name]) }}</p>
    <p class="text-xs text-slate-400 mb-3">{{ __('affiliate.cta_subtitle') }}</p>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
        @foreach ($exchanges as $exchange)
            <x-affiliate-link
                :href="$exchange->affiliate_url"
                :network="$exchange->slug"
                placement="coin_page"
                :coin="$coin->slug"
                class="flex items-center justify-between gap-2 rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 hover:border-blue-500 transition"
            >
                <span class="min-w-0">
                    <span class="block text-sm font-semibold text-white truncate">{{ $exchange->name }}</span>
                    <span class="block text-[11px] text-slate-500 truncate">{{ __('platforms.best_for_label') }}: {{ $exchange->best_for }}</span>
                </span>
                <span class="shrink-0 text-xs font-semibold text-blue-400 {{ $isRtl ? 'rtl-flip' : '' }}" aria-hidden="true">→</span>
            </x-affiliate-link>
        @endforeach
    </div>
</div>
@endif
