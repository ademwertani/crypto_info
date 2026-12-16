{{-- The logo of a coin, or its first letters. Decorative: the name is always written next to it. --}}
@props(['coin', 'size' => 32, 'lazy' => true])

@php
    $src = $coin->displayImageUrl();
    $attributes = $attributes->merge($size === 32 ? [] : ['style' => "--size: {$size}px"]);
@endphp

@if ($src)
<img {{ $attributes->merge(['class' => 'coin-logo']) }} src="{{ \Illuminate\Support\Str::replaceStart(url('/').'/', '/', $src) }}" alt="" width="{{ $size }}" height="{{ $size }}" @if ($lazy) loading="lazy" @endif>
@else
<span {{ $attributes->merge(['class' => 'coin-logo']) }} aria-hidden="true">{{ mb_strtoupper(mb_substr($coin->symbol, 0, 2)) }}</span>
@endif
