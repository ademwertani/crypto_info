@extends('layouts.app')
@section('content')

<div class="max-w-md mx-auto py-8">
    <div class="glass rounded-2xl p-6 sm:p-8">
        <h1 class="text-2xl font-extrabold text-white mb-1 text-center">{{ __('auth.register_title') }}</h1>
        <p class="text-slate-400 text-sm mb-6 text-center">{{ __('auth.register_subtitle') }}</p>

        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf

            <div>
                <label for="register-name" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('auth.name_label') }}</label>
                <input type="text" id="register-name" name="name" required autofocus autocomplete="name" maxlength="255" value="{{ old('name') }}"
                       class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder-slate-500 outline-none focus:border-blue-500">
                @error('name')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="register-email" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('auth.email_label') }}</label>
                <input type="email" id="register-email" name="email" required autocomplete="username" maxlength="255" value="{{ old('email') }}"
                       class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder-slate-500 outline-none focus:border-blue-500">
                @error('email')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="register-password" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('auth.password_label') }}</label>
                <input type="password" id="register-password" name="password" required autocomplete="new-password"
                       class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder-slate-500 outline-none focus:border-blue-500">
                @error('password')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="register-password-confirmation" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('auth.password_confirmation_label') }}</label>
                <input type="password" id="register-password-confirmation" name="password_confirmation" required autocomplete="new-password"
                       class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder-slate-500 outline-none focus:border-blue-500">
            </div>

            <p class="text-[11px] text-slate-500 leading-relaxed">
                {{ __('auth.register_gdpr_notice') }}
                <a href="{{ route('pages.privacy') }}" class="text-blue-400 hover:underline">{{ __('auth.register_gdpr_privacy_link') }}</a>.
            </p>

            <button type="submit" class="w-full rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-bold text-white hover:bg-blue-500 transition">
                {{ __('auth.register_btn') }}
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-400">
            {{ __('auth.already_registered') }}
            <a href="{{ route('login') }}" class="text-blue-400 hover:underline">{{ __('auth.login_link') }}</a>
        </p>
    </div>
</div>

@endsection
