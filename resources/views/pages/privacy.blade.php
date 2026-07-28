@extends('layouts.app')
@section('content')

<div class="max-w-3xl mx-auto">
    <nav class="text-xs text-slate-500 mb-6" aria-label="Breadcrumb">
        <ol class="flex items-center gap-1.5">
            <li><a href="{{ route('crypto.index') }}" class="hover:text-white transition">{{ __('privacy.breadcrumb_home') }}</a></li>
            <li aria-hidden="true">/</li>
            <li class="text-slate-300">{{ __('privacy.page_title') }}</li>
        </ol>
    </nav>

    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-white mb-2">{{ __('privacy.page_title') }}</h1>
        <p class="text-slate-400">{{ __('privacy.last_updated_label') }} {{ date('F d, Y') }}</p>
    </div>

    <div class="space-y-5 text-sm text-slate-400 leading-relaxed">

        {{-- Legal entity name and postal address to be added here once
             provided — required for a complete GDPR Art. 13 "data controller"
             notice. Do not fabricate placeholder values in the meantime. --}}
        <div class="glass rounded-2xl p-6">
            <h2 class="font-bold text-white mb-3">{{ __('privacy.controller_title') }}</h2>
            <p>{{ __('privacy.controller_body') }}</p>
        </div>

        <div class="glass rounded-2xl p-6">
            <h2 class="font-bold text-white mb-3">{{ __('privacy.data_title') }}</h2>

            <p class="mb-4"><strong class="text-slate-300">{{ __('privacy.data_logs_label') }}</strong> {{ __('privacy.data_logs_body') }}</p>

            <p class="font-semibold text-slate-300 mb-1.5">{{ __('privacy.data_member_title') }}</p>
            <p class="mb-1.5">{{ __('privacy.data_member_intro') }}</p>
            <ul class="space-y-1.5 mb-4">
                <li>- {{ __('privacy.data_member_email') }}</li>
                <li>- {{ __('privacy.data_member_name') }}</li>
                <li>- {{ __('privacy.data_member_password') }}</li>
                <li>- {{ __('privacy.data_member_locale') }}</li>
            </ul>
            <p class="mb-4">{{ __('privacy.data_member_ip') }}</p>

            <p class="font-semibold text-slate-300 mb-1.5">{{ __('privacy.data_newsletter_title') }}</p>
            <p class="mb-4">{{ __('privacy.data_newsletter_body') }}</p>

            <p class="font-semibold text-slate-300 mb-1.5">{{ __('privacy.data_watchlist_title') }}</p>
            <p>{{ __('privacy.data_watchlist_body') }}</p>
        </div>

        <div class="glass rounded-2xl p-6">
            <h2 class="font-bold text-white mb-3">{{ __('privacy.usage_title') }}</h2>
            <ul class="space-y-1.5">
                <li>- {{ __('privacy.usage_provide') }}</li>
                <li>- {{ __('privacy.usage_abuse') }}</li>
                <li>- {{ __('privacy.usage_no_sell') }}</li>
                <li>- {{ __('privacy.usage_no_profiling') }}</li>
            </ul>
        </div>

        <div class="glass rounded-2xl p-6">
            <h2 class="font-bold text-white mb-3">{{ __('privacy.legal_basis_title') }}</h2>
            <ul class="space-y-1.5">
                <li>- {{ __('privacy.legal_basis_account') }}</li>
                <li>- {{ __('privacy.legal_basis_newsletter') }}</li>
                <li>- {{ __('privacy.legal_basis_logs') }}</li>
                <li>- {{ __('privacy.legal_basis_analytics') }}</li>
            </ul>
        </div>

        <div class="glass rounded-2xl p-6">
            <h2 class="font-bold text-white mb-3">{{ __('privacy.retention_title') }}</h2>
            <ul class="space-y-1.5">
                <li>- {{ __('privacy.retention_logs') }}</li>
                <li>- {{ __('privacy.retention_account') }}</li>
                <li>- {{ __('privacy.retention_watchlist') }}</li>
                <li>- {{ __('privacy.retention_newsletter') }}</li>
            </ul>
        </div>

        <div class="glass rounded-2xl p-6">
            <h2 class="font-bold text-white mb-3">{{ __('privacy.security_title') }}</h2>
            <p>{{ __('privacy.security_body') }}</p>
        </div>

        <div class="glass rounded-2xl p-6">
            <h2 class="font-bold text-white mb-3">{{ __('privacy.cookies_title') }}</h2>
            <p class="mb-2"><strong class="text-slate-300">{{ __('privacy.cookies_essential_label') }}</strong> {{ __('privacy.cookies_essential_intro') }}</p>
            <ul class="space-y-1.5 text-xs">
                <li><code class="rounded bg-slate-800 px-1">cryptoinfo_session</code> - {{ __('privacy.cookies_session_desc') }}</li>
                <li><code class="rounded bg-slate-800 px-1">XSRF-TOKEN</code> - {{ __('privacy.cookies_csrf_desc') }}</li>
            </ul>
            <p class="mt-3 mb-2"><strong class="text-slate-300">{{ __('privacy.cookies_analytics_label') }}</strong> — {{ __('privacy.cookies_analytics_body') }}</p>
            <p class="mt-2">{{ __('privacy.cookies_no_ads') }}</p>
        </div>

        <div class="glass rounded-2xl p-6">
            <h2 class="font-bold text-white mb-3">{{ __('privacy.third_party_title') }}</h2>
            <p class="mb-2">{{ __('privacy.third_party_intro') }}</p>
            <ul class="space-y-1.5">
                <li>- <strong class="text-slate-300">Google Fonts</strong> {{ __('privacy.third_party_fonts') }}</li>
                <li>- <strong class="text-slate-300">CoinGecko</strong> {{ __('privacy.third_party_coingecko') }}</li>
                <li>- <strong class="text-slate-300">Alternative.me</strong> {{ __('privacy.third_party_altme') }}</li>
                <li>- {{ __('privacy.third_party_email') }}</li>
                <li>- <strong class="text-slate-300">Google Analytics 4</strong> {{ __('privacy.third_party_ga4') }}</li>
                <li>- <strong class="text-slate-300">Microsoft Clarity</strong> {{ __('privacy.third_party_clarity') }}</li>
            </ul>
            <p class="mt-2">
                {{ __('privacy.third_party_affiliate') }}
                <a href="{{ route('pages.terms') }}" class="text-blue-400 hover:underline">{{ __('footer.terms') }}</a>
                {{ __('privacy.third_party_affiliate_suffix') }}
            </p>
        </div>

        <div class="glass rounded-2xl p-6">
            <h2 class="font-bold text-white mb-3">{{ __('privacy.rights_title') }}</h2>
            <p class="mb-3">{{ __('privacy.rights_intro') }}</p>
            <ul class="space-y-2.5">
                <li><strong class="text-slate-300">{{ __('privacy.rights_access_label') }}</strong> — {{ __('privacy.rights_access_body') }}</li>
                <li><strong class="text-slate-300">{{ __('privacy.rights_rectification_label') }}</strong> — {{ __('privacy.rights_rectification_body') }}</li>
                <li><strong class="text-slate-300">{{ __('privacy.rights_erasure_label') }}</strong> — {{ __('privacy.rights_erasure_body') }}</li>
                <li><strong class="text-slate-300">{{ __('privacy.rights_portability_label') }}</strong> — {{ __('privacy.rights_portability_body') }}</li>
                <li><strong class="text-slate-300">{{ __('privacy.rights_objection_label') }}</strong> — {{ __('privacy.rights_objection_body') }}</li>
            </ul>
            <p class="mt-4 pt-4 border-t border-slate-800">
                <strong class="text-slate-300">{{ __('privacy.rights_how_title') }}</strong><br>
                {{ __('privacy.rights_how_body') }}
            </p>
        </div>

        <div class="glass rounded-2xl p-6">
            <h2 class="font-bold text-white mb-3">{{ __('privacy.contact_title') }}</h2>
            <p>{{ __('privacy.contact_body') }}
                <a href="mailto:{{ config('services.advertise.contact_email') }}" class="text-blue-400 hover:underline">{{ config('services.advertise.contact_email') }}</a>.
            </p>
        </div>

    </div>
</div>

@endsection
