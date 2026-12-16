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
@elseif ($live)
<span {{ $attributes->merge(['class' => "change {$tone}"]) }} :class="changeTone"><span class="sr-only" x-text="changeSign">{{ $sign }}</span><span x-text="changeLabel">{{ number_format(abs($num), 2) }}%</span></span>
@else
<span {{ $attributes->merge(['class' => "change {$tone}"]) }}><span class="sr-only">{{ $sign }}</span>{{ number_format(abs($num), 2) }}%</span>
@endif
