@extends('layouts.app')
@section('content')

<div class="max-w-md mx-auto py-8">
    <x-ui.card horizon class="p-6 sm:p-8">
        <h1 class="text-2xl font-extrabold text-white mb-1 text-center">{{ __('auth.forgot_password_title') }}</h1>
        <p class="text-slate-400 text-sm mb-6 text-center">{{ __('auth.forgot_password_subtitle') }}</p>

        @if (session('status'))
            <x-ui.alert tone="up" class="mb-6">
                {{ session('status') }}
            </x-ui.alert>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf

            <x-ui.field id="forgot-email" name="email" type="email" :label="__('auth.email_label')"
                        required autofocus autocomplete="username" :value="old('email')" />

            <x-ui.button type="submit" class="w-full">
                {{ __('auth.send_reset_link_btn') }}
            </x-ui.button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-400">
            <a href="{{ route('login') }}" class="text-blue-400 hover:underline">{{ __('auth.back_to_login') }}</a>
        </p>
    </x-ui.card>
</div>

@endsection
