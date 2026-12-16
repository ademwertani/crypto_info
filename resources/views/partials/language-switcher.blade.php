{{-- A dropdown in the header, or all the languages side by side ($inline) in the mobile menu. --}}
@php
$current = app()->getLocale();
$langs = [
    'en' => ['flag' => 'gb', 'label' => 'English', 'short' => 'EN'],
    'fr' => ['flag' => 'fr', 'label' => 'Français', 'short' => 'FR'],
    'ar' => ['flag' => 'sa', 'label' => 'العربية', 'short' => 'AR'],
    'es' => ['flag' => 'es', 'label' => 'Español', 'short' => 'ES'],
    'de' => ['flag' => 'de', 'label' => 'Deutsch', 'short' => 'DE'],
    'pt' => ['flag' => 'br', 'label' => 'Português', 'short' => 'PT'],
];
$currentLang = $langs[$current] ?? $langs['en'];
$flag = fn (array $lang): array => [
    'src' => "https://flagcdn.com/w20/{$lang['flag']}.png",
    'srcset' => "https://flagcdn.com/w40/{$lang['flag']}.png 2x",
];
@endphp

@if ($inline ?? false)
<div class="flex flex-wrap gap-2 px-3">
    @foreach($langs as $code => $meta)
    <a href="{{ route('locale.switch', $code) }}" class="chip" @if($current === $code) aria-current="true" @endif>
        <img src="{{ $flag($meta)['src'] }}" srcset="{{ $flag($meta)['srcset'] }}" alt="" class="h-3.5 w-5 rounded-sm object-cover" width="20" height="14" loading="lazy">
        {{ $meta['label'] }}
    </a>
    @endforeach
</div>
@else
<div class="relative" x-data="{ open: false }" @keydown.escape="if (open) { open = false; $refs.trigger.focus() }" @click.outside="open = false">
    <button type="button" x-ref="trigger"
        @click="open = !open"
        class="chip"
        :aria-expanded="open.toString()"
        aria-label="{{ __('lang.label') }}">
        <img src="{{ $flag($currentLang)['src'] }}" srcset="{{ $flag($currentLang)['srcset'] }}" alt="{{ $currentLang['label'] }}" class="h-3.5 w-5 rounded-sm object-cover" width="20" height="14">
        <span class="hidden sm:inline">{{ $currentLang['short'] }}</span>
        <x-ui.icon name="chevron-down" class="h-3 w-3 transition-transform" x-bind:class="open && 'rotate-180'" />
    </button>

    <div x-show="open" x-cloak x-transition.opacity.duration.100ms
         class="popover absolute end-0 top-full z-[60] mt-1.5 w-48 p-1.5">
        @foreach($langs as $code => $meta)
        <a href="{{ route('locale.switch', $code) }}" lang="{{ $code }}" class="menu-item" @if($current === $code) aria-current="true" @endif>
            <img src="{{ $flag($meta)['src'] }}" srcset="{{ $flag($meta)['srcset'] }}" alt="" class="h-3.5 w-5 rounded-sm object-cover" width="20" height="14" loading="lazy">
            {{ $meta['label'] }}
            @if($current === $code)
            <x-ui.icon name="check" class="ms-auto h-4 w-4" />
            @endif
        </a>
        @endforeach
    </div>
</div>
@endif
