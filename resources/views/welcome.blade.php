@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-2xl text-center py-16">
        <h1 class="text-4xl font-black text-white mb-4">CryptoInfo</h1>
        <p class="text-slate-400 mb-6">Live cryptocurrency prices, market analytics and comparison tools.</p>
        <x-ui.button :href="route('crypto.index')">
            Open Market
        </x-ui.button>
        
    </div>
@endsection
