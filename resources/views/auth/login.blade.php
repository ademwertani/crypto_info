@extends('layouts.app')
@section('content')

<div class="max-w-md mx-auto py-8">
    <div class="glass rounded-2xl p-6 sm:p-8">
        <h1 class="text-2xl font-extrabold text-white mb-1 text-center">{{ __('auth.login_title') }}</h1>
        <p class="text-slate-400 text-sm mb-6 text-center">{{ __('auth.login_subtitle') }}</p>

        @if (session('status'))
            <div class="mb-6 rounded-lg border border-emerald-500/30 bg-emerald-950/20 px-4 py-3 text-sm text-emerald-300" role="status">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <div>
                <label for="login-email" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('auth.email_label') }}</label>
                <input type="email" id="login-email" name="email" required autofocus autocomplete="username" value="{{ old('email') }}"
                       class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder-slate-500 outline-none focus:border-blue-500">
                @error('email')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="login-password" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('auth.password_label') }}</label>
                <input type="password" id="login-password" name="password" required autocomplete="current-password"
                       class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder-slate-500 outline-none focus:border-blue-500">
                @error('password')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-center justify-between text-sm">
                <label class="flex items-center gap-2 text-slate-400">
                    <input type="checkbox" name="remember" class="rounded border-slate-700 bg-slate-800 text-blue-600 focus:ring-blue-500">
                    {{ __('auth.remember_me') }}
                </label>
                <a href="{{ route('password.request') }}" class="text-blue-400 hover:underline">{{ __('auth.forgot_password_link') }}</a>
            </div>

            <button type="submit" class="w-full rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-bold text-white hover:bg-blue-500 transition">
                {{ __('auth.login_btn') }}
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-400">
            {{ __('auth.no_account_yet') }}
            <a href="{{ route('register') }}" class="text-blue-400 hover:underline">{{ __('auth.register_link') }}</a>
        </p>
    </div>
</div>

@endsection
