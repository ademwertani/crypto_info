@extends('layouts.app')
@section('content')

<div class="max-w-md mx-auto text-center py-10">
    @if ($success)
        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-500/10 border border-emerald-500/20 mx-auto">
            <svg class="h-7 w-7 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <h1 class="text-2xl font-extrabold text-white mb-2">{{ __('subscribe.confirm_success_title') }}</h1>
        <p class="text-slate-400 text-sm">{{ __('subscribe.confirm_success_message') }}</p>
    @else
        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-red-500/10 border border-red-500/20 mx-auto">
            <svg class="h-7 w-7 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </div>
        <h1 class="text-2xl font-extrabold text-white mb-2">{{ __('subscribe.confirm_invalid_title') }}</h1>
        <p class="text-slate-400 text-sm">{{ __('subscribe.confirm_invalid_message') }}</p>
    @endif

    <x-ui.button :href="route('crypto.index')" class="mt-6">
        {{ __('subscribe.back_home') }}
    </x-ui.button>
</div>

@endsection
