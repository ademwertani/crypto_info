{{-- variant: primary, secondary, ghost, danger, danger-quiet · size: sm, md, lg, icon
     With href it is a link, otherwise a button. --}}
@props(['href' => null, 'variant' => 'primary', 'size' => 'md', 'type' => 'button'])

@php
    $class = "btn btn-{$variant}".($size === 'md' ? '' : " btn-{$size}");
@endphp

@if ($href !== null)
<a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
<button type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</button>
@endif
