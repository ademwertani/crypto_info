@extends('layouts.app')
@section('content')

<div class="max-w-lg mx-auto py-16 text-center">
    <div class="mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-amber-500/10 border border-amber-500/20 mx-auto">
        <svg class="h-8 w-8 text-amber-400" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.562.562 0 00-.586 0L6.982 21.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
        </svg>
    </div>
    <h1 class="text-2xl font-extrabold text-white mb-2">{{ __('watchlist.guest_title') }}</h1>
    <p class="text-slate-400 mb-8">{{ __('watchlist.guest_subtitle') }}</p>
    <div class="flex items-center justify-center gap-3 flex-wrap">
        <a href="{{ route('register') }}" class="rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-bold text-white hover:bg-blue-500 transition">
            {{ __('watchlist.guest_register_btn') }}
        </a>
        <a href="{{ route('login') }}" class="rounded-lg border border-slate-700 px-6 py-2.5 text-sm font-semibold text-slate-300 hover:border-slate-500 hover:text-white transition">
            {{ __('auth.login_link') }}
        </a>
    </div>
</div>

@endsection
