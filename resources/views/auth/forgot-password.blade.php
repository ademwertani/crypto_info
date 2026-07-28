@extends('layouts.app')
@section('content')

<div class="max-w-md mx-auto py-8">
    <div class="glass rounded-2xl p-6 sm:p-8">
        <h1 class="text-2xl font-extrabold text-white mb-1 text-center">{{ __('auth.forgot_password_title') }}</h1>
        <p class="text-slate-400 text-sm mb-6 text-center">{{ __('auth.forgot_password_subtitle') }}</p>

        @if (session('status'))
            <div class="mb-6 rounded-lg border border-emerald-500/30 bg-emerald-950/20 px-4 py-3 text-sm text-emerald-300" role="status">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf

            <div>
                <label for="forgot-email" class="block text-xs font-medium text-slate-400 mb-1.5">{{ __('auth.email_label') }}</label>
                <input type="email" id="forgot-email" name="email" required autofocus autocomplete="username" value="{{ old('email') }}"
                       class="w-full rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder-slate-500 outline-none focus:border-blue-500">
                @error('email')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>

            <button type="submit" class="w-full rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-bold text-white hover:bg-blue-500 transition">
                {{ __('auth.send_reset_link_btn') }}
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-400">
            <a href="{{ route('login') }}" class="text-blue-400 hover:underline">{{ __('auth.back_to_login') }}</a>
        </p>
    </div>
</div>

@endsection
