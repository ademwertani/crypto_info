@extends('layouts.app')
@section('content')

<div class="max-w-md mx-auto py-8 text-center">
    <x-ui.card horizon class="p-6 sm:p-8">
        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-blue-500/10 border border-blue-500/20 mx-auto">
            <svg class="h-7 w-7 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
        </div>

        <h1 class="text-2xl font-extrabold text-white mb-2">{{ __('auth.verify_email_title') }}</h1>
        <p class="text-slate-400 text-sm mb-6">{{ __('auth.verify_email_notice_message') }}</p>

        @if (session('status'))
            <x-ui.alert tone="up" class="mb-6">
                {{ session('status') }}
            </x-ui.alert>
        @endif

        <form method="POST" action="{{ route('verification.send') }}" class="mb-4">
            @csrf
            <x-ui.button type="submit" class="w-full">
                {{ __('auth.resend_verification_btn') }}
            </x-ui.button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm text-slate-400 hover:text-white transition">
                {{ __('auth.logout_btn') }}
            </button>
        </form>
    </x-ui.card>
</div>

@endsection
