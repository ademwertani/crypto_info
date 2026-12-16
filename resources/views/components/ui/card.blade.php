{{-- horizon: the blue-to-violet upper edge, for the one card that matters most. --}}
@props(['href' => null, 'horizon' => false])

@php
    $class = 'card'.($horizon ? ' horizon horizon-top' : '');
@endphp

@if ($href !== null)
<a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
<div {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</div>
@endif
