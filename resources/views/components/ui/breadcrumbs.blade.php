{{-- trail: pages between the home page and this one, as [label => url] --}}
@props(['current', 'trail' => [], 'home' => __('privacy.breadcrumb_home')])

<nav {{ $attributes->merge(['class' => 'mb-6 text-xs text-ink-faint']) }} aria-label="Breadcrumb">
    <ol class="flex items-center gap-1.5">
        @foreach ([$home => route('crypto.index')] + $trail as $label => $url)
        <li class="shrink-0"><a href="{{ $url }}" class="transition hover:text-ink">{{ $label }}</a></li>
        <li aria-hidden="true">/</li>
        @endforeach
        <li class="truncate text-ink-soft" aria-current="page">{{ $current }}</li>
    </ol>
</nav>
