@extends('layouts.app')
@section('content')

<div class="max-w-md mx-auto py-8">
    <h1 class="text-2xl font-extrabold text-white mb-1">{{ __('subscribe.preferences_title') }}</h1>
    <p class="text-slate-400 text-sm mb-6">{{ __('subscribe.preferences_subtitle') }}</p>

    @if (session('preferences_updated'))
        <div class="mb-6 rounded-lg border border-emerald-500/30 bg-emerald-950/20 px-4 py-3 text-sm text-emerald-300" role="status">
            {{ __('subscribe.preferences_updated') }}
        </div>
    @endif

    <div class="glass rounded-2xl p-6 space-y-5">
        <p class="text-sm text-slate-400">
            <span class="text-slate-500">{{ $subscriber->email }}</span>
        </p>

        <p class="text-xs">
            <span class="text-slate-500">{{ __('subscribe.preferences_status_label') }}:</span>
            <span class="font-semibold {{ $subscriber->status === 'confirmed' ? 'text-emerald-400' : ($subscriber->status === 'unsubscribed' ? 'text-red-400' : 'text-amber-400') }}">
                {{ ucfirst($subscriber->status) }}
            </span>
        </p>

        <form method="POST" action="{{ route('subscribers.preferences.update', $subscriber->unsubscribe_token) }}" class="space-y-4">
            @csrf

            <div>
                <label for="pref-locale" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('subscribe.preferences_locale_label') }}</label>
                <select id="pref-locale" name="locale"
                        class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 outline-none focus:border-blue-500">
                    @foreach (\App\Models\Subscriber::LOCALES as $code)
                        <option value="{{ $code }}" @selected($subscriber->locale === $code)>{{ __('lang.'.$code) }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit"
                    class="w-full rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-bold text-white hover:bg-blue-500 transition">
                {{ __('subscribe.preferences_save_btn') }}
            </button>
        </form>

        <div class="border-t border-slate-800 pt-4">
            @if ($subscriber->status === 'unsubscribed')
                <form method="POST" action="{{ route('subscribers.preferences.update', $subscriber->unsubscribe_token) }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $subscriber->locale }}">
                    <button type="submit" name="action" value="resubscribe"
                            class="w-full rounded-lg border border-emerald-500/30 bg-emerald-950/20 px-6 py-2.5 text-sm font-bold text-emerald-300 hover:bg-emerald-950/40 transition">
                        {{ __('subscribe.preferences_resubscribe_btn') }}
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('subscribers.preferences.update', $subscriber->unsubscribe_token) }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $subscriber->locale }}">
                    <button type="submit" name="action" value="unsubscribe"
                            class="w-full rounded-lg border border-red-500/30 bg-red-950/20 px-6 py-2.5 text-sm font-bold text-red-300 hover:bg-red-950/40 transition">
                        {{ __('subscribe.preferences_unsubscribe_btn') }}
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>

@endsection
