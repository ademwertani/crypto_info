@extends('layouts.app')
@section('content')

<div class="max-w-md mx-auto py-8">
    <div class="glass rounded-2xl p-6 sm:p-8">
        <h1 class="text-2xl font-extrabold text-white mb-1 text-center">{{ __('auth.reset_password_title') }}</h1>
        <p class="text-slate-400 text-sm mb-6 text-center">{{ __('auth.reset_password_subtitle') }}</p>

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="reset-email" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('auth.email_label') }}</label>
                <input type="email" id="reset-email" name="email" required autofocus autocomplete="username" value="{{ old('email', $email) }}"
                       class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder-slate-500 outline-none focus:border-blue-500">
                @error('email')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="reset-password" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('auth.new_password_label') }}</label>
                <input type="password" id="reset-password" name="password" required autocomplete="new-password"
                       class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder-slate-500 outline-none focus:border-blue-500">
                @error('password')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="reset-password-confirmation" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('auth.password_confirmation_label') }}</label>
                <input type="password" id="reset-password-confirmation" name="password_confirmation" required autocomplete="new-password"
                       class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder-slate-500 outline-none focus:border-blue-500">
            </div>

            <button type="submit" class="w-full rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-bold text-white hover:bg-blue-500 transition">
                {{ __('auth.reset_password_btn') }}
            </button>
        </form>
    </div>
</div>

@endsection
