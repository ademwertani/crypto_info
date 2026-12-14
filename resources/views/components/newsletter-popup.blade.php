{{--
    Auto-triggered newsletter signup modal — see Alpine.store('newsletterPopup')
    in resources/js/app.js for the trigger logic (30s dwell OR 60% scroll,
    once ever, never on mobile article pages). Easily dismissible (X button,
    backdrop click, Esc) per Google's intrusive-interstitial guidance.
--}}
@php $isRtl = app()->getLocale() === 'ar'; @endphp

<div
    x-data
    x-show="$store.newsletterPopup.show"
    x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-[110] flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-label="{{ __('newsletter.popup_title') }}"
    @keydown.escape.window="$store.newsletterPopup.dismiss()"
    @if($isRtl) dir="rtl" @endif
>
    <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-sm" @click="$store.newsletterPopup.dismiss()"></div>

    <div class="relative w-full max-w-md rounded-2xl border border-slate-700/60 bg-slate-900 shadow-2xl shadow-black/40 p-6 sm:p-8"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         @click.stop>

        <button type="button" @click="$store.newsletterPopup.dismiss()"
                class="absolute top-4 {{ $isRtl ? 'left-4' : 'right-4' }} text-slate-500 hover:text-white transition"
                aria-label="{{ __('common.close') }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>

        <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-blue-500/10 border border-blue-500/20">
            <svg class="h-6 w-6 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
        </div>

        <h2 class="text-xl font-extrabold text-white mb-1">{{ __('newsletter.popup_title') }}</h2>
        <p class="text-sm text-slate-400 mb-5">{{ __('newsletter.popup_desc') }}</p>

        <x-newsletter-signup-form placement="popup" />
    </div>
</div>
