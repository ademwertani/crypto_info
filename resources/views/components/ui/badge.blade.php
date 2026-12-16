{{-- tone: neutral, accent, violet (editorial, AI), up, down, warn --}}
@props(['tone' => 'neutral', 'live' => false])

<span {{ $attributes->merge(['class' => "badge tone-{$tone}"]) }}>@if ($live)<span class="live-dot" aria-hidden="true"></span>@endif{{ $slot }}</span>
