{{--
    The star that adds a coin to the watchlist. There are 50 of them on the
    homepage, so a star is a few tags: its drawing and its texts are written
    once, at the end of the page. Behaviour: watchlistStar() in app.js.
--}}
@props(['cryptoId', 'favorited' => false, 'size' => 'h-4 w-4'])

<span class="star" x-data="watchlistStar({{ (int) $cryptoId }}{{ $favorited ? ', true' : ', false' }})"><button type="button" x-bind="button" aria-pressed="{{ $favorited ? 'true' : 'false' }}" aria-label="{{ $favorited ? __('watchlist.remove_aria') : __('watchlist.add_aria') }}"><svg @if ($size) class="{{ $size }}" @endif aria-hidden="true"><use href="#star"/></svg></button></span>

@once
@push('scripts')
<svg hidden><symbol id="star" viewBox="0 0 24 24"><path stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.562.562 0 00-.586 0L6.982 21.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/></symbol></svg>
<template id="star-texts" data-member="{{ auth('member')->check() ? '1' : '' }}" data-add="{{ __('watchlist.add_aria') }}" data-remove="{{ __('watchlist.remove_aria') }}" data-title="{{ __('watchlist.toggle_title') }}" data-error="{{ __('watchlist.error_generic') }}"></template>
@endpush
@endonce
