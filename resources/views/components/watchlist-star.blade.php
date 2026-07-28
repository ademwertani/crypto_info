@props(['cryptoId', 'favorited' => false, 'size' => 'h-4 w-4'])
@php $isRtl = app()->getLocale() === 'ar'; @endphp

<div class="relative inline-block"
     x-data="watchlistStar({{ (int) $cryptoId }}, {{ $favorited ? 'true' : 'false' }}, {{ auth('member')->check() ? 'true' : 'false' }}, @js(__('watchlist.error_generic')))">
    <button type="button"
            @click.stop.prevent="toggle()"
            :disabled="pending"
            :aria-pressed="favorited"
            :aria-label="favorited ? @js(__('watchlist.remove_aria')) : @js(__('watchlist.add_aria'))"
            title="{{ __('watchlist.toggle_title') }}"
            class="p-1 rounded-lg transition disabled:opacity-50 disabled:cursor-wait"
            :class="favorited ? 'text-amber-400 hover:text-amber-300' : 'text-slate-600 hover:text-slate-400'">
        <svg class="{{ $size }}" :fill="favorited ? 'currentColor' : 'none'" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.562.562 0 00-.586 0L6.982 21.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
        </svg>
    </button>

    <div x-show="errorMessage" x-cloak x-transition.opacity
         class="absolute z-20 {{ $isRtl ? 'right-0' : 'left-0' }} top-full mt-1 w-44 rounded-lg border border-slate-700 bg-slate-800 px-2.5 py-1.5 text-[11px] leading-snug text-red-300 shadow-lg"
         x-text="errorMessage"
         @if($isRtl) dir="rtl" @endif>
    </div>
</div>
