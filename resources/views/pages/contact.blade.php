@extends('layouts.app')
@section('content')

<div class="mx-auto max-w-3xl">

    <x-ui.breadcrumbs :current="__('footer.contact')" />

    <h1 class="text-3xl font-bold text-ink">{{ __('contact.title') }}</h1>
    <p class="mt-2 text-ink-muted">{{ __('contact.intro') }}</p>
    <p class="mt-6"><a href="mailto:{{ $email }}" class="figure text-xl font-semibold text-accent hover:underline sm:text-2xl"><bdi dir="ltr">{{ $email }}</bdi></a></p>

    <div class="mt-8 divide-y divide-line border-y border-line leading-relaxed text-ink-muted">
        <section class="py-6">
            <h2 class="mb-1 text-lg font-semibold text-ink">{{ __('contact.questions_title') }}</h2>
            <p>{{ __('contact.questions_text') }}</p>
        </section>
        <section class="py-6">
            <h2 class="mb-1 text-lg font-semibold text-ink">{{ __('contact.data_title') }}</h2>
            <p>{{ __('contact.data_text') }} {!! __('contact.data_link', ['link' => '<a href="'.route('pages.privacy').'" class="text-accent hover:underline">'.e(__('pages.privacy_title')).'</a>']) !!}</p>
        </section>
        <section class="py-6">
            <h2 class="mb-1 text-lg font-semibold text-ink">{{ __('contact.ads_title') }}</h2>
            <p>{{ __('contact.ads_text') }}</p>
            <p class="mt-3"><a href="{{ route('advertise.show') }}" class="text-accent hover:underline">{{ __('contact.ads_link') }}</a></p>
        </section>
    </div>
</div>

@endsection
