{{--
    A price change in percent: arrow and colour for the eye, a sign for
    screen readers. `live` ties it to the surrounding priceRow() component.
--}}
@props(['value', 'live' => false])

@php
    $num = round((float) $value, 2);
    $tone = $num > 0 ? 'tone-up' : ($num < 0 ? 'tone-down' : 'tone-neutral');
    $sign = $num > 0 ? '+' : ($num < 0 ? '−' : '');
@endphp

@if ($value === null)
<span class="text-ink-faint">—</span>
@else
<span {{ $attributes->merge(['class' => "change {$tone}"]) }} @if ($live) :class="changeTone" @endif><span class="sr-only" @if ($live) x-text="changeSign" @endif>{{ $sign }}</span><span @if ($live) x-text="changeLabel" @endif>{{ number_format(abs($num), 2) }}%</span></span>
@endif
