@props(['value'])

@php
    $num = (float) $value;
@endphp

<span class="inline-flex items-center gap-1 font-medium tabular-nums {{ $num >= 0 ? 'text-up' : 'text-down' }}">
    <span class="text-[0.6rem] leading-none" aria-hidden="true">{{ $num >= 0 ? '▲' : '▼' }}</span>
    <span class="sr-only">{{ $num >= 0 ? '+' : '−' }}</span>{{ number_format(abs($num), 2) }}%
</span>
