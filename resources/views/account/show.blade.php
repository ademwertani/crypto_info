@extends('layouts.app')
@section('content')

<div class="max-w-2xl mx-auto py-8 space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold text-white mb-1">{{ __('account.title') }}</h1>
        <p class="text-slate-400 text-sm">{{ __('account.subtitle') }}</p>
    </div>

    @if (session('status') === \Laravel\Fortify\Fortify::PROFILE_INFORMATION_UPDATED)
        <x-ui.alert tone="up">
            {{ __('account.profile_updated') }}
        </x-ui.alert>
    @elseif (session('status') === \Laravel\Fortify\Fortify::PASSWORD_UPDATED)
        <x-ui.alert tone="up">
            {{ __('account.password_updated') }}
        </x-ui.alert>
    @endif

    @unless ($member->hasVerifiedEmail())
        <x-ui.alert tone="warn" class="flex flex-wrap items-center justify-between gap-2">
            <span>{{ __('account.unverified_notice') }}</span>
            <a href="{{ route('verification.notice') }}" class="font-semibold underline shrink-0">{{ __('account.unverified_action') }}</a>
        </x-ui.alert>
    @endunless

    {{-- Profile --}}
    <x-ui.card class="p-6 sm:p-8">
        <h2 class="text-lg font-bold text-white mb-5">{{ __('account.profile_section') }}</h2>

        <form method="POST" action="{{ route('user-profile-information.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <x-ui.field id="account-name" name="name" :label="__('auth.name_label')" bag="updateProfileInformation"
                        required maxlength="255" :value="old('name', $member->name)" />

            <x-ui.field id="account-email" name="email" type="email" :label="__('auth.email_label')" bag="updateProfileInformation" :hint="__('account.email_change_notice')"
                        required maxlength="255" :value="old('email', $member->email)" />

            <x-ui.field as="select" id="account-locale" name="locale" :label="__('account.locale_label')" bag="updateProfileInformation">
                    @foreach (\App\Models\Member::LOCALES as $code)
                        <option value="{{ $code }}" @selected(old('locale', $member->locale) === $code)>{{ __('lang.'.$code) }}</option>
                    @endforeach
            </x-ui.field>

            <x-ui.button type="submit">
                {{ __('account.save_profile_btn') }}
            </x-ui.button>
        </form>
    </x-ui.card>

    {{-- Password --}}
    <x-ui.card class="p-6 sm:p-8">
        <h2 class="text-lg font-bold text-white mb-5">{{ __('account.password_section') }}</h2>

        <form method="POST" action="{{ route('user-password.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <x-ui.field id="account-current-password" name="current_password" type="password" :label="__('account.current_password_label')" bag="updatePassword"
                        required autocomplete="current-password" />

            <x-ui.field id="account-new-password" name="password" type="password" :label="__('auth.new_password_label')" bag="updatePassword"
                        required autocomplete="new-password" />

            <x-ui.field id="account-new-password-confirmation" name="password_confirmation" type="password" :label="__('auth.password_confirmation_label')"
                        required autocomplete="new-password" />

            <x-ui.button type="submit">
                {{ __('account.save_password_btn') }}
            </x-ui.button>
        </form>
    </x-ui.card>

    {{-- Newsletter --}}
    <x-ui.card class="p-6 sm:p-8">
        <h2 class="text-lg font-bold text-white mb-2">{{ __('account.newsletter_section') }}</h2>

        @if (! $subscriber || $subscriber->status === 'unsubscribed')
            <p class="text-sm text-slate-400 mb-4">{{ __('account.newsletter_none') }}</p>
            <form method="POST" action="{{ route('subscribers.store') }}">
                @csrf
                <input type="hidden" name="email" value="{{ $member->email }}">
                <input type="hidden" name="source" value="account">
                <x-ui.button type="submit">
                    {{ __('account.newsletter_subscribe_btn') }}
                </x-ui.button>
            </form>
        @elseif ($subscriber->status === 'pending')
            <p class="text-sm text-amber-300">{{ __('account.newsletter_pending') }}</p>
        @else
            <p class="text-sm text-emerald-300 mb-3">{{ __('account.newsletter_confirmed') }}</p>
            <a href="{{ route('subscribers.preferences', $subscriber->unsubscribe_token) }}" class="text-sm text-blue-400 hover:underline">
                {{ __('account.newsletter_manage_link') }}
            </a>
        @endif
    </x-ui.card>

    {{-- Danger zone --}}
    <div class="rounded-2xl border border-red-900/50 bg-red-950/10 p-6 sm:p-8">
        <h2 class="text-lg font-bold text-red-300 mb-2">{{ __('account.danger_zone') }}</h2>
        <p class="text-sm text-slate-400 mb-4">{{ __('account.delete_account_warning') }}</p>

        <div x-data="{ confirming: false }">
            <x-ui.button variant="danger-quiet" @click="confirming = true" x-show="!confirming">
                {{ __('account.delete_account_btn') }}
            </x-ui.button>

            <form method="POST" action="{{ route('account.destroy') }}" x-show="confirming" x-cloak class="space-y-4">
                @csrf
                @method('DELETE')

                <x-ui.field id="delete-account-password" name="password" type="password" :label="__('account.delete_account_confirm_password_label')" wrapper="max-w-sm"
                            required autocomplete="current-password" />

                <div class="flex gap-3">
                    <x-ui.button type="submit" variant="danger">
                        {{ __('account.delete_account_confirm_btn') }}
                    </x-ui.button>
                    <x-ui.button variant="ghost" @click="confirming = false">
                        {{ __('account.delete_account_cancel_btn') }}
                    </x-ui.button>
                </div>
            </form>
        </div>
    </div>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="text-sm text-slate-400 hover:text-white transition">{{ __('auth.logout_btn') }}</button>
    </form>
</div>

@endsection
