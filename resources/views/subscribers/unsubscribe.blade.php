@extends('layouts.app')
@section('content')

<div class="max-w-md mx-auto text-center py-10">
    @if ($success)
        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-slate-800 border border-slate-700 mx-auto">
            <svg class="h-7 w-7 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <h1 class="text-2xl font-extrabold text-white mb-2">{{ __('subscribe.unsubscribe_success_title') }}</h1>
        <p class="text-slate-400 text-sm">{{ __('subscribe.unsubscribe_success_message') }}</p>
    @else
        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-red-500/10 border border-red-500/20 mx-auto">
            <svg class="h-7 w-7 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </div>
        <h1 class="text-2xl font-extrabold text-white mb-2">{{ __('subscribe.unsubscribe_invalid_title') }}</h1>
        <p class="text-slate-400 text-sm">{{ __('subscribe.unsubscribe_invalid_message') }}</p>
    @endif

    <a href="{{ route('crypto.index') }}" class="inline-block mt-6 rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-bold text-white hover:bg-blue-500 transition">
        {{ __('subscribe.back_home') }}
    </a>
</div>

@endsection
