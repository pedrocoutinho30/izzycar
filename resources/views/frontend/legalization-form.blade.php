@extends('layouts.iz')

{{-- Formulário de pedido de legalização (/formulario-legalizacao). Dados do LegalizationRequestController@create: $sentRef
     (referência do pedido acabado de enviar, via sessão). Envio normal (POST + redirect), sem depender de JS; o
     public/js/izzy-legalization-form.js só esconde a data de entrada quando o carro não está em Portugal.
     Anti-spam como nos outros formulários públicos (honeypot + hora de abertura). Os erros voltam por sessão. --}}
@php
    $f = 'legalization_form.fields.';
    $o = 'legalization_form.options.';
    $formUrl = route('frontend.legalization-form');
    $legalizationUrl = route('frontend.legalization');
    $inPortugal = old('in_portugal');
    $hasEntryError = $errors->has('entry_date');
    $documentsError = $errors->first('documents') ?: $errors->first('documents.*');
    // Opções da modalidade; com os preços ativos o nome leva o valor (os mesmos dos cartões da página de legalização).
    $planOptions = collect(\App\Models\LegalizationRequest::SERVICE_PLANS)->keys()->mapWithKeys(fn ($k) => [
        $k => __('legalization_page.pricing.plans.'.$k.'.name').(\App\Support\LegalizationPricing::visible()
            ? ' · '.__('legalization_page.pricing.plans.'.$k.'.option_price', [
                'price' => \App\Support\LegalizationPricing::money($k === 'standard' ? \App\Support\LegalizationPricing::standard() : \App\Support\LegalizationPricing::complete()),
            ])
            : ''),
    ])->all();
    $consentChecked = request()->hasSession() && session()->hasOldInput() ? (bool) old('data_processing_consent') : true;

    $crumbs = [
        ['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')],
        ['label' => __('legalization_page.breadcrumb'), 'url' => $legalizationUrl],
        ['label' => __('legalization_form.breadcrumb')],
    ];
    // Dados estruturados (App\Support\StructuredData): ContactPage com o trilho visível ($crumbs) (Início > Legalização > formulário).
    $jsonLd = App\Support\StructuredData::node('ContactPage', [
        'name' => __('legalization_form.schema.name'),
        'description' => __('legalization_form.schema.description'),
        'url' => $formUrl,
        'provider' => App\Support\StructuredData::provider(),
        'breadcrumb' => App\Support\StructuredData::breadcrumb($crumbs, $formUrl, nested: true),
    ]);
@endphp

@section('seo')
<x-iz.seo :title="__('legalization_form.seo_title')" :description="__('legalization_form.seo_description')" :canonical="$formUrl" />
@endsection

@push('head')
<x-iz.jsonld :data="$jsonLd" />
@endpush

@section('content')
<x-iz.section tone="soft" class="iz-service__hero iz-import-form__hero">
    <x-iz.breadcrumb :items="$crumbs" class="iz-service__crumbs" />
    <x-iz.heading as="h1" :eyebrow="__('legalization_form.eyebrow')" :title="__('legalization_form.title')" :subtitle="__('legalization_form.subtitle')" class="iz-service__head" />
</x-iz.section>

<x-iz.section width="narrow" class="iz-import-form iz-legalization-form">
    @if($sentRef)
    <div class="iz-import-form__success" role="status" tabindex="-1">
        <x-iz.icon name="check" size="28" class="iz-import-form__success-icon" />
        <div>
            <h2 class="iz-h3">{{ __('legalization_form.success_title') }}</h2>
            <p>{{ __('legalization_form.success_text') }}</p>
            <p class="iz-field__hint">{{ __('legalization_form.success_ref', ['ref' => $sentRef]) }}</p>
            <x-iz.link-arrow :href="$legalizationUrl">{{ __('legalization_form.success_back') }}</x-iz.link-arrow>
        </div>
    </div>
    @else
    <form action="{{ route('frontend.legalization-form.submit') }}" method="post" enctype="multipart/form-data"
          aria-label="{{ __('legalization_form.label') }}" data-legalization-form>
        @csrf
        @include('frontend.partials._honeypot')

        <p class="iz-import-form__note">{{ __('forms.required_note') }}</p>

        {{-- Modalidade de serviço (pré-selecionada por ?plano= a partir dos cartões de preços; opcional) --}}
        <fieldset class="iz-import-form__group">
            <legend class="iz-import-form__legend">{{ __('legalization_page.pricing.form.legend') }}</legend>
            <x-iz.field name="service_plan" :label="__('legalization_page.pricing.form.label')" optional>
                <x-iz.select :placeholder="__('legalization_page.pricing.form.placeholder')" :options="$planOptions" :value="$selectedPlan" />
            </x-iz.field>
        </fieldset>

        {{-- Contacto --}}
        <fieldset class="iz-import-form__group">
            <legend class="iz-import-form__legend">{{ __('legalization_form.groups.contact') }}</legend>
            <x-iz.field name="name" :label="__($f.'name')" :placeholder="__($f.'name_placeholder')" required autocomplete="name" maxlength="255" />
            <div class="iz-import-form__grid">
                <x-iz.field name="email" type="email" :label="__($f.'email')" :placeholder="__($f.'email_placeholder')" required autocomplete="email" />
                <x-iz.field name="phone" type="tel" :label="__($f.'phone')" :placeholder="__($f.'phone_placeholder')" required autocomplete="tel" inputmode="tel" />
            </div>
        </fieldset>

        {{-- Veículo --}}
        <fieldset class="iz-import-form__group">
            <legend class="iz-import-form__legend">{{ __('legalization_form.groups.vehicle') }}</legend>
            <div class="iz-import-form__grid">
                <x-iz.field name="brand" :label="__($f.'brand')" :placeholder="__($f.'brand_placeholder')" required maxlength="100" />
                <x-iz.field name="model" :label="__($f.'model')" :placeholder="__($f.'model_placeholder')" required maxlength="100" />
                <x-iz.field name="fuel" :label="__($f.'fuel')">
                    <x-iz.select :placeholder="__('forms.select')" :options="__('forms.fuel')" required />
                </x-iz.field>
                <x-iz.field name="origin_country" :label="__($f.'origin_country')" :placeholder="__($f.'origin_country_placeholder')" required maxlength="100"  />
                
                <x-iz.field name="first_registration_date" type="date" :label="__($f.'first_registration_date')" :hint="__($f.'first_registration_hint')" required min="1900-01-01" :max="date('Y-m-d')" />

              
            </div>
            <datalist id="iz-origin-countries">
                @foreach(['Alemanha', 'Bélgica', 'Espanha', 'França', 'Itália', 'Luxemburgo', 'Países Baixos', 'Reino Unido', 'Suíça'] as $country)
                <option value="{{ $country }}"></option>
                @endforeach
            </datalist>
        </fieldset>

        {{-- Situação do processo --}}
        <fieldset class="iz-import-form__group">
            <legend class="iz-import-form__legend">{{ __('legalization_form.groups.situation') }}</legend>
            <x-iz.field name="in_portugal" :label="__($f.'in_portugal')">
                <x-iz.select :placeholder="__('forms.select')" :options="__($o.'yes_no')" required data-legalization-in-pt />
            </x-iz.field>
            <div class="iz-import-form__cond" data-legalization-entry @if($inPortugal === 'nao' && ! $hasEntryError) hidden @endif>
                <x-iz.field name="entry_date" type="date" :label="__($f.'entry_date')" :hint="__($f.'entry_date_hint')" min="1900-01-01" :max="date('Y-m-d')" />
            </div>
            <div class="iz-import-form__group">
                <x-iz.field name="has_coc" :label="__($f.'has_coc')" :hint="__($f.'has_coc_hint')">
                    <x-iz.select :placeholder="__('forms.select')" :options="__($o.'yes_no_unknown')" required />
                </x-iz.field>
                <x-iz.field name="inspection_done" :label="__($f.'inspection_done')">
                    <x-iz.select :placeholder="__('forms.select')" :options="__($o.'yes_no')" required />
                </x-iz.field>
                <x-iz.field name="isv_regime" :label="__($f.'isv_regime')" :hint="__($f.'isv_regime_hint')">
                <x-iz.select :placeholder="__('forms.select')" :options="__($o.'isv_regime')" required />
            </x-iz.field>
            </div>
            
        </fieldset>

        {{-- Documentação e observações --}}
        <fieldset class="iz-import-form__group">
            <legend class="iz-import-form__legend">{{ __('legalization_form.groups.extra') }}</legend>
            <x-iz.field name="documents[]" type="file" :label="__($f.'documents')" :hint="__($f.'documents_hint')" :error="$documentsError" optional accept=".pdf,image/*" multiple />
            <x-iz.field name="message" :label="__($f.'message')" optional>
                <x-iz.input type="textarea" rows="4" :placeholder="__($f.'message_placeholder')" maxlength="2000" />
            </x-iz.field>
            <div class="iz-import-form__consents">
                <x-iz.checkbox name="data_processing_consent" :checked="$consentChecked" required>{{ __($f.'consent') }}</x-iz.checkbox>
            </div>
            <p class="iz-import-form__privacy"><x-iz.icon name="shield" size="20" />{{ __('forms.privacy') }}</p>
        </fieldset>

        <div class="iz-import-form__submit">
            <x-iz.button type="submit" icon="arrow-right">{{ __('legalization_form.submit') }}</x-iz.button>
        </div>
    </form>
    @endif
</x-iz.section>
@endsection

@push('scripts')
<script src="{{ asset('js/izzy-legalization-form.js') }}?v={{ @filemtime(public_path('js/izzy-legalization-form.js')) }}" defer></script>
@endpush
