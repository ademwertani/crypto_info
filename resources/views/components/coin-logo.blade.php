{{-- The logo of a coin, or its first letters. Decorative: the name is always written next to it. --}}
@props(['coin', 'size' => 28, 'lazy' => true])

@if ($src = $coin->displayImageUrl())
<img src="{{ $src }}" alt="" width="{{ $size }}" height="{{ $size }}" @if ($lazy) loading="lazy" @endif decoding="async"
     {{ $attributes->merge(['class' => 'shrink-0 rounded-full', 'style' => "inline-size: {$size}px; block-size: {$size}px"]) }}>
@else
<span aria-hidden="true" {{ $attributes->merge(['class' => 'flex shrink-0 items-center justify-center rounded-full bg-hover text-2xs font-bold', 'style' => "inline-size: {$size}px; block-size: {$size}px"]) }}>{{ mb_strtoupper(mb_substr($coin->symbol, 0, 2)) }}</span>
@endif
