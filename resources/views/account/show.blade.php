@extends('layouts.app')
@section('content')

<div class="max-w-2xl mx-auto py-8 space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold text-white mb-1">{{ __('account.title') }}</h1>
        <p class="text-slate-400 text-sm">{{ __('account.subtitle') }}</p>
    </div>

    @if (session('status') === \Laravel\Fortify\Fortify::PROFILE_INFORMATION_UPDATED)
        <div class="rounded-lg border border-emerald-500/30 bg-emerald-950/20 px-4 py-3 text-sm text-emerald-300" role="status">
            {{ __('account.profile_updated') }}
        </div>
    @elseif (session('status') === \Laravel\Fortify\Fortify::PASSWORD_UPDATED)
        <div class="rounded-lg border border-emerald-500/30 bg-emerald-950/20 px-4 py-3 text-sm text-emerald-300" role="status">
            {{ __('account.password_updated') }}
        </div>
    @endif

    @unless ($member->hasVerifiedEmail())
        <div class="rounded-lg border border-amber-500/30 bg-amber-950/20 px-4 py-3 text-sm text-amber-300 flex flex-wrap items-center justify-between gap-2" role="status">
            <span>{{ __('account.unverified_notice') }}</span>
            <a href="{{ route('verification.notice') }}" class="font-semibold underline shrink-0">{{ __('account.unverified_action') }}</a>
        </div>
    @endunless

    {{-- Profile --}}
    <div class="glass rounded-2xl p-6 sm:p-8">
        <h2 class="text-lg font-bold text-white mb-5">{{ __('account.profile_section') }}</h2>

        <form method="POST" action="{{ route('user-profile-information.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="account-name" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('auth.name_label') }}</label>
                <input type="text" id="account-name" name="name" required maxlength="255" value="{{ old('name', $member->name) }}"
                       class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 outline-none focus:border-blue-500">
                @error('name', 'updateProfileInformation')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="account-email" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('auth.email_label') }}</label>
                <input type="email" id="account-email" name="email" required maxlength="255" value="{{ old('email', $member->email) }}"
                       class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 outline-none focus:border-blue-500">
                @error('email', 'updateProfileInformation')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                <p class="mt-1 text-[11px] text-slate-500">{{ __('account.email_change_notice') }}</p>
            </div>

            <div>
                <label for="account-locale" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('account.locale_label') }}</label>
                <select id="account-locale" name="locale"
                        class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 outline-none focus:border-blue-500">
                    @foreach (\App\Models\Member::LOCALES as $code)
                        <option value="{{ $code }}" @selected(old('locale', $member->locale) === $code)>{{ __('lang.'.$code) }}</option>
                    @endforeach
                </select>
                @error('locale', 'updateProfileInformation')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>

            <button type="submit" class="rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-bold text-white hover:bg-blue-500 transition">
                {{ __('account.save_profile_btn') }}
            </button>
        </form>
    </div>

    {{-- Password --}}
    <div class="glass rounded-2xl p-6 sm:p-8">
        <h2 class="text-lg font-bold text-white mb-5">{{ __('account.password_section') }}</h2>

        <form method="POST" action="{{ route('user-password.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="account-current-password" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('account.current_password_label') }}</label>
                <input type="password" id="account-current-password" name="current_password" required autocomplete="current-password"
                       class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 outline-none focus:border-blue-500">
                @error('current_password', 'updatePassword')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="account-new-password" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('auth.new_password_label') }}</label>
                <input type="password" id="account-new-password" name="password" required autocomplete="new-password"
                       class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 outline-none focus:border-blue-500">
                @error('password', 'updatePassword')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="account-new-password-confirmation" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('auth.password_confirmation_label') }}</label>
                <input type="password" id="account-new-password-confirmation" name="password_confirmation" required autocomplete="new-password"
                       class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 outline-none focus:border-blue-500">
            </div>

            <button type="submit" class="rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-bold text-white hover:bg-blue-500 transition">
                {{ __('account.save_password_btn') }}
            </button>
        </form>
    </div>

    {{-- Newsletter --}}
    <div class="glass rounded-2xl p-6 sm:p-8">
        <h2 class="text-lg font-bold text-white mb-2">{{ __('account.newsletter_section') }}</h2>

        @if (! $subscriber || $subscriber->status === 'unsubscribed')
            <p class="text-sm text-slate-400 mb-4">{{ __('account.newsletter_none') }}</p>
            <form method="POST" action="{{ route('subscribers.store') }}">
                @csrf
                <input type="hidden" name="email" value="{{ $member->email }}">
                <input type="hidden" name="source" value="account">
                <button type="submit" class="rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-bold text-white hover:bg-blue-500 transition">
                    {{ __('account.newsletter_subscribe_btn') }}
                </button>
            </form>
        @elseif ($subscriber->status === 'pending')
            <p class="text-sm text-amber-300">{{ __('account.newsletter_pending') }}</p>
        @else
            <p class="text-sm text-emerald-300 mb-3">{{ __('account.newsletter_confirmed') }}</p>
            <a href="{{ route('subscribers.preferences', $subscriber->unsubscribe_token) }}" class="text-sm text-blue-400 hover:underline">
                {{ __('account.newsletter_manage_link') }}
            </a>
        @endif
    </div>

    {{-- Danger zone --}}
    <div class="rounded-2xl border border-red-900/50 bg-red-950/10 p-6 sm:p-8">
        <h2 class="text-lg font-bold text-red-300 mb-2">{{ __('account.danger_zone') }}</h2>
        <p class="text-sm text-slate-400 mb-4">{{ __('account.delete_account_warning') }}</p>

        <div x-data="{ confirming: false }">
            <button type="button" @click="confirming = true" x-show="!confirming"
                    class="rounded-lg border border-red-500/40 bg-red-950/30 px-6 py-2.5 text-sm font-bold text-red-300 hover:bg-red-950/50 transition">
                {{ __('account.delete_account_btn') }}
            </button>

            <form method="POST" action="{{ route('account.destroy') }}" x-show="confirming" x-cloak class="space-y-4">
                @csrf
                @method('DELETE')

                <div>
                    <label for="delete-account-password" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('account.delete_account_confirm_password_label') }}</label>
                    <input type="password" id="delete-account-password" name="password" required autocomplete="current-password"
                           class="w-full max-w-sm rounded-lg border border-red-900/60 bg-slate-800 px-4 py-2 text-sm text-slate-100 outline-none focus:border-red-500">
                    @error('password')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                </div>

                <div class="flex gap-3">
                    <button type="submit" class="rounded-lg bg-red-600 px-6 py-2.5 text-sm font-bold text-white hover:bg-red-500 transition">
                        {{ __('account.delete_account_confirm_btn') }}
                    </button>
                    <button type="button" @click="confirming = false" class="rounded-lg px-6 py-2.5 text-sm font-bold text-slate-400 hover:text-white transition">
                        {{ __('account.delete_account_cancel_btn') }}
                    </button>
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
