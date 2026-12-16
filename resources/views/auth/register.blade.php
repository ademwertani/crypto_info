@extends('layouts.app')
@section('content')

<div class="max-w-md mx-auto py-8">
    <x-ui.card horizon class="p-6 sm:p-8">
        <h1 class="text-2xl font-extrabold text-white mb-1 text-center">{{ __('auth.register_title') }}</h1>
        <p class="text-slate-400 text-sm mb-6 text-center">{{ __('auth.register_subtitle') }}</p>

        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf

            <x-ui.field id="register-name" name="name" :label="__('auth.name_label')"
                        required autofocus autocomplete="name" maxlength="255" :value="old('name')" />

            <x-ui.field id="register-email" name="email" type="email" :label="__('auth.email_label')"
                        required autocomplete="username" maxlength="255" :value="old('email')" />

            <x-ui.field id="register-password" name="password" type="password" :label="__('auth.password_label')"
                        required autocomplete="new-password" />

            <x-ui.field id="register-password-confirmation" name="password_confirmation" type="password" :label="__('auth.password_confirmation_label')"
                        required autocomplete="new-password" />

            <p class="text-xs text-slate-500 leading-relaxed">
                {{ __('auth.register_gdpr_notice') }}
                <a href="{{ route('pages.privacy') }}" class="text-blue-400 hover:underline">{{ __('auth.register_gdpr_privacy_link') }}</a>.
            </p>

            <x-ui.button type="submit" class="w-full">
                {{ __('auth.register_btn') }}
            </x-ui.button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-400">
            {{ __('auth.already_registered') }}
            <a href="{{ route('login') }}" class="text-blue-400 hover:underline">{{ __('auth.login_link') }}</a>
        </p>
    </x-ui.card>
</div>

@endsection
