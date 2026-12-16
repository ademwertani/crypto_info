@props(['tagline' => false])

<a href="{{ route('crypto.index') }}" {{ $attributes->merge(['class' => 'flex shrink-0 items-center gap-2.5']) }}>
    <span class="brand-mark" aria-hidden="true">CI</span>
    <span class="flex flex-col leading-none">
        <span class="text-base font-bold tracking-tight text-ink">Crypto<span class="text-accent">Info</span></span>
        @if ($tagline)
        <span class="mt-0.5 text-[10px] font-medium uppercase tracking-wider text-ink-faint max-[22.5rem]:hidden">{{ __('home.tagline') }}</span>
        @endif
    </span>
</a>
