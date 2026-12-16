@extends('layouts.app')
@section('content')

<div class="max-w-md mx-auto py-8">
    <x-ui.card horizon class="p-6 sm:p-8">
        <h1 class="text-2xl font-extrabold text-white mb-1 text-center">{{ __('auth.login_title') }}</h1>
        <p class="text-slate-400 text-sm mb-6 text-center">{{ __('auth.login_subtitle') }}</p>

        @if (session('status'))
            <x-ui.alert tone="up" class="mb-6">
                {{ session('status') }}
            </x-ui.alert>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <x-ui.field id="login-email" name="email" type="email" :label="__('auth.email_label')"
                        required autofocus autocomplete="username" :value="old('email')" />

            <x-ui.field id="login-password" name="password" type="password" :label="__('auth.password_label')"
                        required autocomplete="current-password" />

            <div class="flex items-center justify-between text-sm">
                <label class="flex items-center gap-2 text-slate-400">
                    <input type="checkbox" name="remember" class="rounded border-slate-700 bg-slate-800 text-blue-600 focus:ring-blue-500">
                    {{ __('auth.remember_me') }}
                </label>
                <a href="{{ route('password.request') }}" class="text-blue-400 hover:underline">{{ __('auth.forgot_password_link') }}</a>
            </div>

            <x-ui.button type="submit" class="w-full">
                {{ __('auth.login_btn') }}
            </x-ui.button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-400">
            {{ __('auth.no_account_yet') }}
            <a href="{{ route('register') }}" class="text-blue-400 hover:underline">{{ __('auth.register_link') }}</a>
        </p>
    </x-ui.card>
</div>

@endsection
