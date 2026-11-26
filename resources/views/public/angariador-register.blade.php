@extends('layouts.iz')

{{-- Candidatura a angariador (AngariadorRegistrationController@create/store, inalterado). Mesmo formulário da
     página antiga: POST multipart para public.angariador.register.store, @csrf, honeypot, os mesmos nomes de
     campos, required e accept. Texto igual ao da página antiga (em lang/pt/pages.php, register.*). A página antiga era isolada (sem header/rodapé do site): volta a sê-lo
     (chrome "bare", só com o logótipo), como o coming-soon e as páginas de newsletter. --}}
@section('chrome', 'bare')
@section('seo')
<x-iz.seo :title="__('pages.register.title')" :canonical="route('public.angariador.register')" />
@endsection
@section('robots', 'index, follow')

@section('content')
@include('frontend.partials.iz.bare-brand')
<x-iz.section tone="soft" class="iz-service__hero">
    <header class="iz-service__head">
        <p class="iz-eyebrow">{{ __('pages.angariador.program') }}</p>
        <h1 class="iz-h1 iz-service__title">{{ __('pages.register.heading') }}</h1>
        <p class="iz-lead iz-service__lead">{{ __('pages.register.lead') }}</p>
    </header>
</x-iz.section>

<x-iz.section width="narrow" class="iz-page-register">
    @if(session('success'))
    <p class="iz-page-alert iz-page-alert--ok" role="status">{{ session('success') }}</p>
    @endif

    @if ($errors->any())
    <div class="iz-page-alert iz-page-alert--error" role="alert">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form method="POST" action="{{ route('public.angariador.register.store') }}" enctype="multipart/form-data" class="iz-page-form">
        @csrf
        @include('frontend.partials._honeypot')

        <p class="iz-page-form__note">{{ __('forms.required_note') }}</p>

        <div class="iz-page-form__grid">
            <x-iz.field name="name" :label="__('pages.register.name')" required autofocus autocomplete="given-name" />
            <x-iz.field name="last_name" :label="__('pages.register.last_name')" required autocomplete="family-name" />
            <x-iz.field name="email" type="email" :label="__('pages.register.email')" required autocomplete="email" />
            <x-iz.field name="phone" type="tel" :label="__('pages.register.phone')" placeholder="9XX XXX XXX" required autocomplete="tel" />
        </div>

        <x-iz.field name="location" :label="__('pages.register.location')" :placeholder="__('pages.register.location_placeholder')" optional />

        <div class="iz-page-form__grid">
            <x-iz.field name="nif" :label="__('pages.register.nif')" optional />
            <x-iz.field name="iban" :label="__('pages.register.iban')" placeholder="PT50..." optional />
        </div>

        <fieldset class="iz-page-form__group">
            <legend class="iz-field__label">{{ __('pages.register.document') }}</legend>
            <p class="iz-field__hint">
                {{ __('pages.register.document_hint') }}
                {{ __('pages.register.document_privacy') }}
            </p>
            <div class="iz-page-form__grid">
                <x-iz.field name="documento_frente" type="file" :label="__('pages.register.front')" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required />
                <x-iz.field name="documento_verso" type="file" :label="__('pages.register.back')" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required />
            </div>
        </fieldset>

        <x-iz.field name="message" :label="__('pages.register.message')" optional>
            <x-iz.input type="textarea" rows="3" :placeholder="__('pages.register.message_placeholder')" />
        </x-iz.field>

        <x-iz.button type="submit" icon="arrow-right">{{ __('pages.register.submit') }}</x-iz.button>
    </form>

    <p class="iz-page-form__foot">
        {{ __('pages.register.how_it_works') }} <a href="{{ route('public.angariador.landing') }}">{{ __('pages.register.know_program') }}</a>
    </p>
</x-iz.section>
@endsection
