@props(['placement' => 'footer'])

<div x-data="{
        email: '',
        website: '',
        state: 'idle',
        message: '',
        init() {
            if (@js(session('newsletter_sent', false))) {
                this.state = 'success';
                this.message = @js(__('newsletter.success'));
            }
        },
        submit() {
            if (this.website) {
                // Honeypot tripped — fake success, never tell a bot it was caught.
                this.state = 'success';
                this.message = @js(__('newsletter.success'));
                window.dispatchEvent(new CustomEvent('newsletter-subscribed'));
                return;
            }

            this.state = 'loading';
            this.message = '';

            fetch(@js(route('subscribers.store')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify({ email: this.email, source: @js($placement), hp_website: this.website }),
            })
            .then(async (res) => {
                const data = await res.json().catch(() => ({}));

                if (res.ok) {
                    this.state = 'success';
                    this.message = @js(__('newsletter.success'));
                    this.email = '';
                    window.CryptoInfoAnalytics?.trackNewsletterSignup({ placement: @js($placement) });
                    window.dispatchEvent(new CustomEvent('newsletter-subscribed'));
                } else {
                    this.state = 'error';
                    this.message = data?.errors?.email?.[0] ?? @js(__('newsletter.error_generic'));
                }
            })
            .catch(() => {
                this.state = 'error';
                this.message = @js(__('newsletter.error_generic'));
            });
        },
     }"
     x-init="init()"
     class="w-full">

    <form method="POST" action="{{ route('subscribers.store') }}" @submit.prevent="submit()" novalidate
          class="flex flex-col sm:flex-row gap-2" aria-label="{{ __('newsletter.title') }}">
        @csrf
        <input type="hidden" name="source" value="{{ $placement }}">

        {{-- Honeypot: invisible to real visitors, never focusable, never announced by screen readers. --}}
        <div class="absolute -start-[9999px] top-0 opacity-0 pointer-events-none" aria-hidden="true">
            <label for="newsletter-hp-{{ $placement }}">Leave this field empty</label>
            <input type="text" id="newsletter-hp-{{ $placement }}" name="hp_website" x-model="website" tabindex="-1" autocomplete="off">
        </div>

        <label for="newsletter-email-{{ $placement }}" class="sr-only">{{ __('newsletter.placeholder') }}</label>
        <input type="email" id="newsletter-email-{{ $placement }}" name="email" x-model="email" required
               placeholder="{{ __('newsletter.placeholder') }}"
               :disabled="state === 'loading' || state === 'success'"
               class="flex-1 rounded-lg border border-slate-700 bg-slate-800 px-4 py-2.5 text-sm text-slate-100 placeholder-slate-500 outline-none focus:border-blue-500 disabled:opacity-60">

        <button type="submit"
                :disabled="state === 'loading' || state === 'success'"
                class="shrink-0 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-500 transition disabled:opacity-60 disabled:cursor-not-allowed">
            <span x-show="state !== 'loading'">{{ __('newsletter.btn') }}</span>
            <span x-show="state === 'loading'" x-cloak>{{ __('newsletter.sending') }}</span>
        </button>
    </form>

    <p x-show="state === 'success'" x-cloak x-text="message" class="mt-2 text-xs text-emerald-400" role="status"></p>
    <p x-show="state === 'error'" x-cloak x-text="message" class="mt-2 text-xs text-red-400" role="alert"></p>
    <p x-show="state !== 'success' && state !== 'error'" class="mt-2 text-[11px] text-slate-500 leading-relaxed">
        {{ __('newsletter.note') }}
        {{ __('newsletter.gdpr_notice') }}
        <a href="{{ route('pages.privacy') }}" class="text-blue-400 hover:underline">{{ __('newsletter.gdpr_privacy_link') }}</a>.
    </p>
</div>
