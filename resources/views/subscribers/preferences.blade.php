@extends('layouts.app')
@section('content')

<div class="max-w-md mx-auto py-8">
    <h1 class="text-2xl font-extrabold text-white mb-1">{{ __('subscribe.preferences_title') }}</h1>
    <p class="text-slate-400 text-sm mb-6">{{ __('subscribe.preferences_subtitle') }}</p>

    @if (session('preferences_updated'))
        <x-ui.alert tone="up" class="mb-6">
            {{ __('subscribe.preferences_updated') }}
        </x-ui.alert>
    @endif

    <div class="card space-y-5 p-6">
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

            <x-ui.field as="select" id="pref-locale" name="locale" :label="__('subscribe.preferences_locale_label')">
                    @foreach (\App\Models\Subscriber::LOCALES as $code)
                        <option value="{{ $code }}" @selected($subscriber->locale === $code)>{{ __('lang.'.$code) }}</option>
                    @endforeach
            </x-ui.field>

            <x-ui.button type="submit" class="w-full">
                {{ __('subscribe.preferences_save_btn') }}
            </x-ui.button>
        </form>

        <div class="border-t border-slate-800 pt-4">
            @if ($subscriber->status === 'unsubscribed')
                <form method="POST" action="{{ route('subscribers.preferences.update', $subscriber->unsubscribe_token) }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $subscriber->locale }}">
                    <x-ui.button type="submit" name="action" value="resubscribe" variant="secondary" class="w-full">
                        {{ __('subscribe.preferences_resubscribe_btn') }}
                    </x-ui.button>
                </form>
            @else
                <form method="POST" action="{{ route('subscribers.preferences.update', $subscriber->unsubscribe_token) }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $subscriber->locale }}">
                    <x-ui.button type="submit" name="action" value="unsubscribe" variant="danger-quiet" class="w-full">
                        {{ __('subscribe.preferences_unsubscribe_btn') }}
                    </x-ui.button>
                </form>
            @endif
        </div>
    </div>
</div>

@endsection
