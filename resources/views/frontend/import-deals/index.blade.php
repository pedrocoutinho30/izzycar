@extends('layouts.iz')

{{-- Listagem pública de Oportunidades de Importação. Viaturas do estrangeiro (não são stock): filtros por GET, sem JS. --}}
@php
    $listUrl = route('frontend.import-deals.index');
    $crumbs = [
        ['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')],
        ['label' => __('import_deals.breadcrumb')],
    ];
    $jsonLd = App\Support\StructuredData::breadcrumb($crumbs, $listUrl);
    $count = $deals->count();
    $sortOptions = ['recent', 'price_asc', 'price_desc', 'savings'];
@endphp

@section('title', App\Support\SeoTitle::compose(__('import_deals.seo.title')))
@section('meta_description', __('import_deals.seo.description'))

@push('head')
<link rel="canonical" href="{{ $listUrl }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ __('seo.site_name') }}">
<meta property="og:url" content="{{ $listUrl }}">
<meta property="og:title" content="{{ __('import_deals.seo.title') }}">
<meta property="og:description" content="{{ __('import_deals.seo.description') }}">
<meta property="og:image" content="{{ url('storage/settings/logo_redondo.png') }}">
<link rel="stylesheet" href="{{ asset('css/izzy-import-deals.css') }}?v={{ @filemtime(public_path('css/izzy-import-deals.css')) }}">
<x-iz.jsonld :data="$jsonLd" />
@endpush

@section('content')
<x-iz.section tone="soft" class="iz-service__hero iz-veh-hero">
    <x-iz.breadcrumb class="iz-service__crumbs" :items="$crumbs" />
    <header class="iz-service__head">
        <p class="iz-eyebrow">{{ __('import_deals.page.eyebrow') }}</p>
        <h1 class="iz-h1 iz-service__title">{{ __('import_deals.page.title') }}</h1>
        <p class="iz-lead iz-service__lead">{{ __('import_deals.page.intro') }}</p>
        <p class="iz-deal-note">{{ __('import_deals.page.curated') }} {{ __('import_deals.page.not_stock') }}</p>
        <p><a class="iz-link-arrow" href="{{ route('frontend.form-import') }}"><span>{{ __('import_deals.page.custom_cta') }}</span><x-iz.icon name="arrow-right" size="20" /></a></p>
    </header>
</x-iz.section>

<x-iz.section class="iz-veh">
    @if($brands->isNotEmpty() || $filtered)
    <form class="iz-veh-filters__panel iz-deal-filters" method="get" action="{{ $listUrl }}">
        <div class="iz-veh-filters__fields">
            <div class="iz-field">
                <label for="iz-deal-brand" class="iz-field__label">{{ __('import_deals.filters.brand') }}</label>
                <select name="marca" id="iz-deal-brand" class="iz-input iz-select">
                    <option value="">{{ __('import_deals.filters.all_brands') }}</option>
                    @foreach($brands as $b)<option value="{{ $b }}" @selected($current['marca'] === $b)>{{ $b }}</option>@endforeach
                </select>
            </div>
            <div class="iz-field">
                <label for="iz-deal-fuel" class="iz-field__label">{{ __('import_deals.filters.fuel') }}</label>
                <select name="combustivel" id="iz-deal-fuel" class="iz-input iz-select">
                    <option value="">{{ __('import_deals.filters.all_fuels') }}</option>
                    @foreach($fuels as $f)<option value="{{ $f }}" @selected($current['combustivel'] === $f)>{{ $f }}</option>@endforeach
                </select>
            </div>
            <div class="iz-field">
                <label for="iz-deal-pmin" class="iz-field__label">{{ __('import_deals.filters.price_min') }}</label>
                <input type="number" min="0" step="500" name="preco_min" id="iz-deal-pmin" class="iz-input" value="{{ $current['preco_min'] }}" inputmode="numeric">
            </div>
            <div class="iz-field">
                <label for="iz-deal-pmax" class="iz-field__label">{{ __('import_deals.filters.price_max') }}</label>
                <input type="number" min="0" step="500" name="preco_max" id="iz-deal-pmax" class="iz-input" value="{{ $current['preco_max'] }}" inputmode="numeric">
            </div>
            <div class="iz-field">
                <label for="iz-deal-sort" class="iz-field__label">{{ __('import_deals.filters.sort') }}</label>
                <select name="ordem" id="iz-deal-sort" class="iz-input iz-select">
                    @foreach($sortOptions as $o)<option value="{{ $o }}" @selected($current['ordem'] === $o)>{{ __('import_deals.sort.'.$o) }}</option>@endforeach
                </select>
            </div>
        </div>
        <div class="iz-veh-filters__actions">
            <button type="submit" class="iz-btn iz-btn--primary iz-veh-filters__submit">{{ __('import_deals.filters.apply') }}</button>
            @if($filtered)<a href="{{ $listUrl }}" class="iz-btn iz-btn--ghost">{{ __('import_deals.filters.clear') }}</a>@endif
        </div>
    </form>
    @endif

    @if($count)
    <p class="iz-veh-count" aria-live="polite">{{ trans_choice('import_deals.count', $count, ['count' => iz_number($count)]) }}</p>
    <div class="iz-veh-grid">
        @foreach($deals as $deal)@include('frontend.import-deals._card', ['deal' => $deal])@endforeach
    </div>
    @else
    <div class="iz-veh-empty">
        <x-iz.icon name="search" size="32" class="iz-veh-empty__icon" />
        @if($filtered)
        <p class="iz-veh-empty__text">{{ __('import_deals.empty.filtered') }}</p>
        <a href="{{ $listUrl }}" class="iz-btn iz-btn--secondary">{{ __('import_deals.filters.clear') }}</a>
        @else
        <p class="iz-veh-empty__text"><strong>{{ __('import_deals.empty.title') }}</strong><br>{{ __('import_deals.empty.text') }}</p>
        <x-iz.button :href="route('frontend.form-import')" icon="arrow-right">{{ __('import_deals.empty.cta') }}</x-iz.button>
        @endif
    </div>
    @endif
    <p class="iz-deal-note"><a class="iz-link-arrow" href="{{ route('vehicles.list') }}"><span>{{ __('import_deals.page.stock_link') }}</span><x-iz.icon name="arrow-right" size="20" /></a></p>
</x-iz.section>

<x-iz.cta-band :title="__('vehicles.cta.title')" :text="__('vehicles.cta.text')" class="iz-service__cta">
    <x-iz.button :href="route('frontend.form-import')" icon="arrow-right">{{ __('vehicles.cta.button') }}</x-iz.button>
</x-iz.cta-band>
@endsection
