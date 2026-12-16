@extends('layouts.app')
@section('content')

<div class="max-w-md mx-auto py-8">
    <x-ui.card horizon class="p-6 sm:p-8">
        <h1 class="text-2xl font-extrabold text-white mb-1 text-center">{{ __('auth.reset_password_title') }}</h1>
        <p class="text-slate-400 text-sm mb-6 text-center">{{ __('auth.reset_password_subtitle') }}</p>

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <x-ui.field id="reset-email" name="email" type="email" :label="__('auth.email_label')"
                        required autofocus autocomplete="username" :value="old('email', $email)" />

            <x-ui.field id="reset-password" name="password" type="password" :label="__('auth.new_password_label')"
                        required autocomplete="new-password" />

            <x-ui.field id="reset-password-confirmation" name="password_confirmation" type="password" :label="__('auth.password_confirmation_label')"
                        required autocomplete="new-password" />

            <x-ui.button type="submit" class="w-full">
                {{ __('auth.reset_password_btn') }}
            </x-ui.button>
        </form>
    </x-ui.card>
</div>

@endsection
