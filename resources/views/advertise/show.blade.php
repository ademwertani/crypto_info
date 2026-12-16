@extends('layouts.app')
@section('content')

<div class="max-w-4xl mx-auto">

    <x-ui.breadcrumbs :current="__('advertise.title')" />

    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-white mb-2">{{ __('advertise.title') }}</h1>
        <p class="text-slate-400">{{ __('advertise.subtitle') }}</p>
    </div>

    @if (session('advertise_sent'))
        <x-ui.alert tone="up" class="mb-8">
            {{ __('advertise.success_message') }}
        </x-ui.alert>
    @endif

    {{-- Ad formats --}}
    <div class="mb-10">
        <h2 class="text-lg font-bold text-white mb-4">{{ __('advertise.formats_title') }}</h2>
        <div class="grid sm:grid-cols-3 gap-4">
            @forelse ($formats as $format)
                <div class="glass rounded-2xl p-6 flex flex-col">
                    <h3 class="font-bold text-white mb-2">{{ $format->name }}</h3>
                    <p class="text-sm text-slate-400 leading-relaxed mb-4 flex-1">{{ $format->description }}</p>

                    @if (! empty($format->specs))
                        <ul class="space-y-1.5 text-xs text-slate-500 mb-4">
                            @foreach ($format->specs as $spec)
                                <li class="flex gap-1.5"><span class="text-blue-400">•</span> {{ $spec }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="mt-auto pt-3 border-t border-slate-800">
                        <span class="inline-block rounded-full bg-blue-500/10 border border-blue-500/20 px-3 py-1 text-xs font-bold text-blue-400">
                            {{ $format->price_range }}
                        </span>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500 col-span-3">{{ __('advertise.no_formats') }}</p>
            @endforelse
        </div>
    </div>

    {{-- Contact form --}}
    <x-ui.card class="p-6 sm:p-8">
        <h2 class="text-lg font-bold text-white mb-5">{{ __('advertise.form_title') }}</h2>

        <form method="POST" action="{{ route('advertise.store') }}" class="space-y-4" novalidate>
            @csrf

            {{-- Honeypot: invisible to real visitors, never focusable, never announced by screen readers. --}}
            <div class="absolute -start-[9999px] top-0 opacity-0 pointer-events-none" aria-hidden="true">
                <label for="hp_website">Leave this field empty</label>
                <input type="text" id="hp_website" name="hp_website" tabindex="-1" autocomplete="off">
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <x-ui.field id="advertise-name" name="name" :label="__('advertise.name_label')"
                            required maxlength="150" :value="old('name')" />

                <x-ui.field id="advertise-email" name="email" type="email" :label="__('advertise.email_label')"
                            required maxlength="255" :value="old('email')" />

                <x-ui.field id="advertise-company" name="company" :label="__('advertise.company_label')"
                            maxlength="150" :value="old('company')" />

                <x-ui.field as="select" id="advertise-budget" name="budget_range" :label="__('advertise.budget_label')">
                        <option value="">{{ __('advertise.budget_placeholder') }}</option>
                        @foreach ($budgetRanges as $range)
                            <option value="{{ $range }}" @selected(old('budget_range') === $range)>{{ $range }}</option>
                        @endforeach
                </x-ui.field>
            </div>

            <x-ui.field as="textarea" id="advertise-message" name="message" :label="__('advertise.message_label')" required minlength="20" maxlength="5000" rows="5">{{ old('message') }}</x-ui.field>

            <p class="text-xs text-slate-500 leading-relaxed">
                {{ __('advertise.gdpr_notice') }}
                <a href="{{ route('pages.privacy') }}" class="text-blue-400 hover:underline">{{ __('advertise.gdpr_privacy_link') }}</a>.
            </p>

            <x-ui.button type="submit">
                {{ __('advertise.submit_btn') }}
            </x-ui.button>
        </form>
    </x-ui.card>
</div>

@endsection
