{{--
    The last seven days as one line, drawn on the server. Decorative: the
    change in percent stands next to it wherever it is used.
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
        $line = collect($points)
            ->map(fn (float|int $price, int $i): string => round($i / $last * 100, 1).' '.round(37 - ($price - $low) / $range * 34, 1))
            ->implode(' ');
        $up = $change !== null ? (float) $change >= 0 : end($prices) >= $prices[0];
    }
@endphp

@if (count($points) > 1)
<svg {{ $attributes->merge(['class' => 'sparkline '.($up ? 'text-up' : 'text-down')]) }} viewBox="0 0 100 40" preserveAspectRatio="none" aria-hidden="true">
    <path d="M0 40L{{ $line }}L100 40Z" fill="currentColor" opacity=".1"/>
    <path d="M{{ $line }}" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
</svg>
@endif
