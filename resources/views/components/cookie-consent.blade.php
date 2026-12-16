{{--
    Minimal, non-blocking GDPR cookie banner. Never covers the page (no
    backdrop/overlay) — it's a fixed bar the visitor can ignore and keep
    browsing. Decision is stored client-side only (localStorage, see the
    Alpine.store('consent') in resources/js/app.js) and can be reopened at
    any time via the "Cookies" link in the footer.
--}}
@php $isRtl = app()->getLocale() === 'ar'; @endphp

<div
    x-data
    x-show="$store.consent.show"
    x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 translate-y-4"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 translate-y-4"
    class="fixed inset-x-0 bottom-0 z-[100] px-4 pb-4 sm:px-6"
    role="dialog"
    aria-modal="false"
    aria-live="polite"
    aria-label="{{ __('cookie.title') }}"
    @if($isRtl) dir="rtl" @endif
>
    <div class="popover mx-auto max-w-screen-xl p-5 sm:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">

            <div class="min-w-0">
                <p class="mb-1 text-sm font-semibold text-ink">{{ __('cookie.title') }}</p>
                <p class="max-w-2xl text-sm leading-relaxed text-ink-muted">
                    {{ __('cookie.message') }}
                    <a href="{{ route('pages.privacy') }}" class="text-link">{{ __('cookie.privacy_link') }}</a>.
                </p>
                <div class="mt-2.5 flex flex-wrap gap-x-4 gap-y-1 text-xs text-ink-faint">
                    <span><strong class="text-ink-soft">{{ __('cookie.essential_label') }}</strong> — {{ __('cookie.essential_desc') }}</span>
                    <span><strong class="text-ink-soft">{{ __('cookie.analytics_label') }}</strong> — {{ __('cookie.analytics_desc') }}</span>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2.5">
                <x-ui.button variant="secondary" @click="$store.consent.reject()">
                    {{ __('cookie.reject') }}
                </x-ui.button>
                <x-ui.button @click="$store.consent.accept()">
                    {{ __('cookie.accept') }}
                </x-ui.button>
            </div>

        </div>
    </div>
</div>
