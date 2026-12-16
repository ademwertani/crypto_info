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
               class="field sm:flex-1">

        <x-ui.button type="submit" x-bind:disabled="state === 'loading' || state === 'success'" class="shrink-0">
            <span x-show="state !== 'loading'">{{ __('newsletter.btn') }}</span>
            <span x-show="state === 'loading'" x-cloak>{{ __('newsletter.sending') }}</span>
        </x-ui.button>
    </form>

    <p x-show="state === 'success'" x-cloak x-text="message" class="mt-2 text-sm text-up" role="status"></p>
    <p x-show="state === 'error'" x-cloak x-text="message" class="mt-2 text-sm text-down" role="alert"></p>
    <p x-show="state !== 'success' && state !== 'error'" class="mt-2 text-xs leading-relaxed text-ink-faint">
        {{ __('newsletter.note') }}
        {{ __('newsletter.gdpr_notice') }}
        <a href="{{ route('pages.privacy') }}" class="text-link">{{ __('newsletter.gdpr_privacy_link') }}</a>.
    </p>
</div>
