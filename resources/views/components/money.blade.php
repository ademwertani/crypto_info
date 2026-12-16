{{-- A large amount in dollars, shortened: $1.24T, $38.06B, $912.40M. `short` keeps three digits: $912M.
    <bdi> keeps the dollar sign in front in Arabic. --}}
@props(['value', 'short' => false])

@php
    $amount = (float) $value;
    [$divisor, $unit] = match (true) {
        $amount >= 1e12 => [1e12, 'T'],
        $amount >= 1e9 => [1e9, 'B'],
        $amount >= 1e6 => [1e6, 'M'],
        $amount >= 1e3 => [1e3, 'K'],
        default => [1, ''],
    };
    $amount /= $divisor;
    $decimals = $short ? max(0, 2 - (int) floor(log10(max(1, $amount)))) : 2;
@endphp
@php $text = $amount > 0 ? '$'.number_format($amount, $decimals).$unit : '—'; @endphp
@if (app()->getLocale() === 'ar')<bdi dir="ltr">{{ $text }}</bdi>@else{{ $text }}@endif
