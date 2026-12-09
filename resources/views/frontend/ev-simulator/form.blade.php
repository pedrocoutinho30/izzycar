@extends('layouts.iz')

{{-- Simulador de mobilidade elétrica: formulário de três etapas. Sem JS todas as etapas aparecem seguidas
     e o servidor valida; com JS (public/js/ev-simulator.js) há etapas, perguntas condicionais e limpeza dos dados. --}}
@php
    $o = 'ev_simulator.opts.';
    $pageUrl = route('frontend.ev-simulator');
    $crumbs = [['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')], ['label' => __('ev_simulator.breadcrumb')]];
    $jsonLd = [
        App\Support\StructuredData::node('WebApplication', [
            'name' => __('ev_simulator.seo.title'), 'description' => __('ev_simulator.seo.app_description'), 'url' => $pageUrl,
            'applicationCategory' => 'UtilitiesApplication', 'operatingSystem' => 'Web',
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
            'provider' => App\Support\StructuredData::provider(true),
        ]),
        App\Support\StructuredData::breadcrumb($crumbs, $pageUrl),
    ];
    $budgetValue = old('budget', $budget['default']);
@endphp

@section('seo')
<x-iz.seo :title="__('ev_simulator.seo.title')" :description="__('ev_simulator.seo.description')" :canonical="$pageUrl"
          :image="url('storage/settings/logo_redondo.png')" />
@endsection

@push('head')
<x-iz.jsonld :data="$jsonLd" />
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('css/ev-simulator.css') }}?v={{ @filemtime(public_path('css/ev-simulator.css')) }}">
@endpush

@section('content')
<x-iz.section tone="soft" class="iz-service__hero">
    <x-iz.breadcrumb :items="$crumbs" class="iz-service__crumbs" />
    <x-iz.heading as="h1" :eyebrow="__('ev_simulator.intro.eyebrow')" :title="__('ev_simulator.intro.title')" :subtitle="__('ev_simulator.intro.subtitle')" class="iz-service__head" />
</x-iz.section>

<x-iz.section width="narrow" class="ev">
    <p class="ev-intro">{{ __('ev_simulator.intro.text') }}</p>

    <form method="post" action="{{ route('frontend.ev-simulator.store') }}" id="evForm" data-ev-form data-steps="3"
          data-i18n="{{ json_encode(['progress' => __('ev_simulator.progress', ['n' => ':n'])], JSON_UNESCAPED_UNICODE) }}">
        @csrf
        @include('frontend.partials._honeypot')

        <p class="ev-progress" data-ev-progress aria-live="polite" hidden></p>

        {{-- Etapa 1 --}}
        <section class="ev-step" data-step="1" aria-labelledby="evS1">
            <h2 class="iz-h3" id="evS1">{{ __('ev_simulator.steps.1') }}</h2>
            @include('frontend.ev-simulator._choice', ['name' => 'reason', 'label' => __('ev_simulator.q.reason'), 'options' => __($o.'reason')])
            <p class="ev-note" data-when="reason:first" hidden>{{ __('ev_simulator.first_note') }}</p>
            @include('frontend.ev-simulator._choice', ['name' => 'fuel', 'label' => __('ev_simulator.q.fuel'), 'options' => __($o.'fuel'), 'when' => 'reason:need,considering'])
            <div class="ev-q" data-q="consumption" data-when="reason:need,considering">
                <label class="ev-q__label" for="evConsumption">{{ __('ev_simulator.q.consumption') }}</label>
                <div class="ev-inline">
                    <input class="iz-input" type="number" inputmode="decimal" step="0.1" min="0.5" max="30" name="consumption" id="evConsumption" value="{{ old('consumption') }}">
                    <span>{{ __('ev_simulator.q.consumption_unit') }}</span>
                </div>
                <p class="ev-error" role="alert" hidden>{{ __('ev_simulator.required') }}</p>
                @error('consumption')<p class="ev-error" role="alert">{{ $message }}</p>@enderror
            </div>
            @include('frontend.ev-simulator._choice', ['name' => 'km_band', 'label' => __('ev_simulator.q.km_band'), 'options' => __($o.'km_band'), 'when' => 'reason:need,considering'])
        </section>

        {{-- Etapa 2 --}}
        <section class="ev-step" data-step="2" aria-labelledby="evS2">
            <h2 class="iz-h3" id="evS2">{{ __('ev_simulator.steps.2') }}</h2>
            @include('frontend.ev-simulator._choice', ['name' => 'home', 'label' => __('ev_simulator.q.home'), 'options' => __($o.'home')])
            @include('frontend.ev-simulator._choice', ['name' => 'work', 'label' => __('ev_simulator.q.work'), 'options' => __($o.'work')])
            @include('frontend.ev-simulator._choice', ['name' => 'home_time', 'label' => __('ev_simulator.q.home_time'), 'options' => __($o.'time'), 'when' => 'home:yes,install'])
            @include('frontend.ev-simulator._choice', ['name' => 'work_time', 'label' => __('ev_simulator.q.work_time'), 'options' => __($o.'time'), 'when' => 'work:yes'])
            @include('frontend.ev-simulator._choice', ['name' => 'public', 'label' => __('ev_simulator.q.public'), 'options' => __($o.'public'), 'whenNot' => 'home:yes,install;work:yes'])
            @include('frontend.ev-simulator._choice', ['name' => 'daily_km', 'label' => '<span data-when-not="reason:first">'.e(__('ev_simulator.q.daily_km')).'</span><span data-when="reason:first" hidden>'.e(__('ev_simulator.q.daily_km_first')).'</span>', 'options' => __($o.'daily_km')])
            @include('frontend.ev-simulator._choice', ['name' => 'long_trips', 'label' => __('ev_simulator.q.long_trips'), 'options' => __($o.'long_trips')])
        </section>

        {{-- Etapa 3 --}}
        <section class="ev-step" data-step="3" aria-labelledby="evS3">
            <h2 class="iz-h3" id="evS3">{{ __('ev_simulator.steps.3') }}</h2>
            @include('frontend.ev-simulator._choice', ['name' => 'segment', 'label' => __('ev_simulator.q.segment'), 'options' => __($o.'segment')])
            <div class="ev-q" data-q="budget">
                <label class="ev-q__label" for="evBudget">{{ __('ev_simulator.q.budget') }}</label>
                <div class="ev-budget">
                    <input type="range" id="evBudgetRange" min="{{ $budget['min'] }}" max="{{ $budget['max'] }}" step="{{ $budget['step'] }}" value="{{ min($budgetValue, $budget['max']) }}" aria-label="{{ __('ev_simulator.q.budget') }}" data-budget-range>
                    <div class="ev-inline"><input class="iz-input" type="number" inputmode="numeric" name="budget" id="evBudget" min="{{ $budget['min'] }}" max="1000000" step="{{ $budget['step'] }}" value="{{ $budgetValue }}" required data-budget-input><span>€</span></div>
                </div>
                <p class="ev-hint">{{ __('ev_simulator.budget_hint', ['max' => iz_money($budget['max'])]) }}</p>
                @error('budget')<p class="ev-error" role="alert">{{ $message }}</p>@enderror
            </div>
        </section>

        <div class="ev-nav">
            <button type="button" class="iz-btn iz-btn--secondary" data-ev-back hidden>{{ __('ev_simulator.back') }}</button>
            <button type="button" class="iz-btn iz-btn--primary" data-ev-next hidden>{{ __('ev_simulator.next') }}</button>
            <button type="submit" class="iz-btn iz-btn--primary" data-ev-submit>{{ __('ev_simulator.submit') }}</button>
        </div>
    </form>
</x-iz.section>
<x-iz.related-links :items="[['href' => route('frontend.import'), 'label' => __('links.items.import')], ['href' => route('frontend.cost-simulator'), 'label' => __('links.items.simulator')], ['href' => route('vehicles.list'), 'label' => __('links.items.vehicles')]]" />
@endsection

@push('scripts')
<script src="{{ asset('js/ev-simulator.js') }}?v={{ @filemtime(public_path('js/ev-simulator.js')) }}" defer></script>
@endpush
