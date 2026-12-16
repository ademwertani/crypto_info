{{-- as: tab (header bar) or item (dropdown, mobile menu) --}}
@props(['href', 'active' => false, 'as' => 'item'])

<a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->merge(['class' => $as === 'tab' ? 'nav-tab' : 'menu-item']) }}>{{ $slot }}</a>
