{{--
    The last seven days as one line, drawn on the server. Decorative: the
    change in percent stands next to it wherever it is used.

    One shape does the line and the tint under it: it closes outside of the
    picture. Whole steps of 1 in 80, relative to the point before, keep 50 of
    them light.
--}}
@props(['prices', 'change' => null])

@php
    $prices = is_string($prices) ? json_decode($prices, true) : $prices;
    $prices = array_values(array_filter((array) $prices, 'is_numeric'));
    $step = max(1, intdiv(count($prices), 42));
    $points = array_values(array_filter($prices, fn (int $i): bool => $i % $step === 0, ARRAY_FILTER_USE_KEY));

    if (count($points) > 1) {
        $points[] = end($prices);
        $low = min($points);
        $range = (max($points) - $low) ?: 1;
        $last = count($points) - 1;
        $heights = array_map(fn (float|int $price): int => (int) round(74 - ($price - $low) / $range * 68), $points);
        $line = '';
        for ($i = 1; $i <= $last; $i++) {
            $move = $heights[$i] - $heights[$i - 1];
            $line .= '1'.($move < 0 ? '' : ' ').$move.($i < $last ? ' ' : '');
        }
        $up = $change !== null ? (float) $change >= 0 : end($prices) >= $prices[0];
    }
@endphp

@if (count($points) > 1)
<svg {{ $attributes->merge(['class' => 'sparkline '.($up ? 'text-up' : 'text-down')]) }} viewBox="0 0 {{ $last }} 80" preserveAspectRatio="none" aria-hidden="true"><path d="M-9 99V{{ $heights[0] }}H0l{{ $line }}h9V99"/></svg>
@endif
