@props(['name'])

@php
    $paths = [
        'arrow-right'  => 'M5 12h14m-6-6 6 6-6 6',
        'check'        => 'm5 13 4 4L19 7',
        'chevron-down' => 'm6 9 6 6 6-6',
        'chevron-left' => 'm15 6-6 6 6 6',
        'close'        => 'M6 6l12 12M18 6 6 18',
        'mail'         => 'M3 8l7.9 5.3a2 2 0 0 0 2.2 0L21 8M5 19h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2z',
        'menu'         => 'M4 7h16M4 12h16M4 17h16',
        'moon'         => 'M20.4 15.4A9 9 0 0 1 8.6 3.6 9 9 0 0 0 12 21a9 9 0 0 0 8.4-5.6z',
        'pause'        => 'M9 6v12M15 6v12',
        'play'         => 'm8 5 11 7-11 7z',
        'search'       => 'm21 21-4.3-4.3M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0z',
        'star'         => 'm12 3.2 2.7 5.6 6.1.8-4.5 4.2 1.1 6.1L12 17l-5.4 2.9 1.1-6.1-4.5-4.2 6.1-.8z',
        'sun'          => 'M12 3v1m0 16v1m9-9h-1M4 12H3m15.4-6.4-.7.7M6.3 17.7l-.7.7m12.8 0-.7-.7M6.3 6.3l-.7-.7M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0z',
        'user'         => 'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0zm-4 7a7 7 0 0 0-7 7h14a7 7 0 0 0-7-7z',
    ];
@endphp

<svg {{ $attributes->merge(['class' => 'h-4 w-4 shrink-0']) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] }}"/></svg>
