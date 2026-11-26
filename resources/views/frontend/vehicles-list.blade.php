@extends('layouts.iz')

{{-- Listagem pública de viaturas (/viaturas, spec §7): uma só view responsiva, sem variantes desktop/mobile.
     Dados do VehiclesController@vehicles (inalterado): $vehicles, já filtrados pelos parâmetros GET permitidos
     (brand, model, year, fuel; a chave de cache só usa esses) e com a foto de capa apenas.
     Sem JS, os filtros são um formulário GET e o servidor devolve a lista filtrada. Com JS, o
     public/js/izzy-vehicles.js atualiza a grelha a partir do JSON de /viaturas-filtradas, como a listagem anterior.
     As opções dos filtros saem de $vehicles (sem consultas extra: a página fica em cache). --}}
@php
    $filterNames = ['brand', 'model', 'year', 'fuel'];
    $current = [];
    foreach ($filterNames as $name) {
        $value = request()->query($name);
        $current[$name] = is_scalar($value) ? trim((string) $value) : '';
    }
    $activeFilters = count(array_filter($current, fn ($v) => $v !== ''));

    $brands = $vehicles->pluck('brand')->filter()->unique()->sort()->values();
    $modelsByBrand = $vehicles->filter(fn ($v) => filled($v->brand) && filled($v->model))
        ->groupBy('brand')->sortKeys()
        ->map(fn ($group) => $group->pluck('model')->unique()->sort()->values());
    $years = $vehicles->pluck('year')->filter()->unique()->sortDesc()->values();
    $fuels = $vehicles->pluck('fuel')->filter()->unique()->sort()->values();

    // O valor escolhido aparece sempre como opção, mesmo sem resultados (ex.: filtro sem viaturas).
    $withCurrent = fn ($list, string $name) => $current[$name] !== '' && ! $list->contains(fn ($v) => (string) $v === $current[$name])
        ? $list->push($current[$name]) : $list;
    $brands = $withCurrent($brands, 'brand');
    $years = $withCurrent($years, 'year');
    $fuels = $withCurrent($fuels, 'fuel');
    $modelListed = $modelsByBrand->flatten()->contains(fn ($m) => (string) $m === $current['model']);

    $listUrl = route('vehicles.list');
    $count = $vehicles->count();

    $jsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => __('vehicles.seo.breadcrumb_home'), 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => __('vehicles.seo.breadcrumb_list'), 'item' => $listUrl],
        ],
    ];

    // Textos e formatos para o JS (o cartão gerado no browser tem de ser igual ao do partial).
    $i18n = [
        'locale' => str_replace('_', '-', App\Support\Locale::intl()),
        // [0, 1, vários]; ':count' fica para o JS substituir
        'count' => [trans_choice('vehicles.count', 0), trans_choice('vehicles.count', 1), trans_choice('vehicles.count', 2, ['count' => ':count'])],
        'active' => [trans_choice('vehicles.filters.active', 0), trans_choice('vehicles.filters.active', 1), trans_choice('vehicles.filters.active', 2, ['count' => ':count'])],
        'km' => __('vehicles.card.km'),
        'priceWas' => __('vehicles.card.price_was'),
        'status' => __('vehicles.status'),
        'emptyFiltered' => __('vehicles.empty.filtered'),
        'emptyNone' => __('vehicles.empty.none'),
        'allModels' => __('vehicles.filters.all_models'),
        'allYears' => __('vehicles.filters.all_years'),
        'allFuels' => __('vehicles.filters.all_fuels'),
        'loading' => __('vehicles.filters.loading'),
        'error' => __('vehicles.filters.error'),
    ];
@endphp

@section('title', __('vehicles.seo.title'))
@section('meta_description', __('vehicles.seo.description'))

@push('head')
<link rel="canonical" href="{{ $listUrl }}">
<meta property="og:type" content="website">
<meta property="og:locale" content="pt_PT">
<meta property="og:site_name" content="{{ __('seo.site_name') }}">
<meta property="og:url" content="{{ $listUrl }}">
<meta property="og:title" content="{{ __('vehicles.seo.og_title') }}">
<meta property="og:description" content="{{ __('vehicles.seo.og_description') }}">
<meta property="og:image" content="{{ url('storage/settings/logo_redondo.png') }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ __('vehicles.seo.og_title') }}">
<meta name="twitter:description" content="{{ __('vehicles.seo.twitter_description') }}">
<meta name="twitter:image" content="{{ url('storage/settings/logo_redondo.png') }}">
<script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
<x-iz.section tone="soft" class="iz-service__hero iz-veh-hero">
    <x-iz.breadcrumb class="iz-service__crumbs" :items="[
        ['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')],
        ['label' => __('vehicles.page.breadcrumb')],
    ]" />
    <header class="iz-service__head">
        <p class="iz-eyebrow">{{ __('vehicles.page.eyebrow') }}</p>
        <h1 class="iz-h1 iz-service__title">{{ __('vehicles.page.title') }}</h1>
        <p class="iz-lead iz-service__lead">{{ __('vehicles.page.intro') }}</p>
    </header>
</x-iz.section>

<x-iz.section class="iz-veh" data-veh data-i18n="{{ json_encode($i18n, JSON_UNESCAPED_UNICODE) }}">
    <div class="iz-veh-filters">
        <button type="button" class="iz-veh-filters__toggle" aria-expanded="false" aria-controls="iz-veh-filters" data-veh-toggle>
            <span>{{ __('vehicles.filters.toggle') }} <span class="iz-veh-filters__active" data-veh-active>{{ trans_choice('vehicles.filters.active', $activeFilters) }}</span></span>
            <x-iz.icon name="chevron-down" size="20" class="iz-veh-filters__chevron" />
        </button>

        <form id="iz-veh-filters" class="iz-veh-filters__panel" method="get" action="{{ $listUrl }}" data-veh-form{!! $activeFilters ? ' data-initial-filtered="1"' : '' !!}>
            <h2 class="iz-visually-hidden">{{ __('vehicles.filters.title') }}</h2>
            <div class="iz-veh-filters__fields">
                <div class="iz-field">
                    <label for="iz-veh-brand" class="iz-field__label">{{ __('vehicles.filters.brand') }}</label>
                    <select name="brand" id="iz-veh-brand" class="iz-input iz-select">
                        <option value="">{{ __('vehicles.filters.all_brands') }}</option>
                        @foreach($brands as $b)
                        <option value="{{ $b }}"{{ (string) $b === $current['brand'] ? ' selected' : '' }}>{{ $b }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="iz-field">
                    <label for="iz-veh-model" class="iz-field__label">{{ __('vehicles.filters.model') }}</label>
                    {{-- Sem JS: todos os modelos agrupados por marca. Com JS: só os da marca escolhida, como antes. --}}
                    <select name="model" id="iz-veh-model" class="iz-input iz-select">
                        <option value="">{{ __('vehicles.filters.all_models') }}</option>
                        @if($current['model'] !== '' && ! $modelListed)
                        <option value="{{ $current['model'] }}" selected>{{ $current['model'] }}</option>
                        @endif
                        @foreach($modelsByBrand as $brand => $models)
                        <optgroup label="{{ $brand }}">
                            @foreach($models as $m)
                            <option value="{{ $m }}"{{ (string) $m === $current['model'] ? ' selected' : '' }}>{{ $m }}</option>
                            @endforeach
                        </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="iz-field">
                    <label for="iz-veh-year" class="iz-field__label">{{ __('vehicles.filters.year') }}</label>
                    <select name="year" id="iz-veh-year" class="iz-input iz-select">
                        <option value="">{{ __('vehicles.filters.all_years') }}</option>
                        @foreach($years as $y)
                        <option value="{{ $y }}"{{ (string) $y === $current['year'] ? ' selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="iz-field">
                    <label for="iz-veh-fuel" class="iz-field__label">{{ __('vehicles.filters.fuel') }}</label>
                    <select name="fuel" id="iz-veh-fuel" class="iz-input iz-select">
                        <option value="">{{ __('vehicles.filters.all_fuels') }}</option>
                        @foreach($fuels as $f)
                        <option value="{{ $f }}"{{ (string) $f === $current['fuel'] ? ' selected' : '' }}>{{ $f }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="iz-veh-filters__actions">
                <button type="submit" class="iz-btn iz-btn--primary iz-veh-filters__submit">{{ __('vehicles.filters.apply') }}</button>
                <a href="{{ $listUrl }}" class="iz-btn iz-btn--ghost iz-veh-filters__clear" data-veh-clear{{ $activeFilters ? '' : ' hidden' }}>{{ __('vehicles.filters.clear') }}</a>
            </div>
        </form>
    </div>

    <div class="iz-veh-results">
        <h2 class="iz-visually-hidden">{{ __('vehicles.page.results') }}</h2>
        <p class="iz-veh-count" aria-live="polite" data-veh-count>{{ trans_choice('vehicles.count', $count, ['count' => iz_number($count)]) }}</p>

        <div class="iz-veh-grid" data-veh-grid aria-busy="false">
            @foreach($vehicles as $vehicle)
            @include('frontend.partials.iz.vehicle-card', ['vehicle' => $vehicle])
            @endforeach
        </div>

        <div class="iz-veh-empty" data-veh-empty{{ $count ? ' hidden' : '' }}>
            <x-iz.icon name="search" size="32" class="iz-veh-empty__icon" />
            <p class="iz-veh-empty__text" data-veh-empty-text>{{ $activeFilters ? __('vehicles.empty.filtered') : __('vehicles.empty.none') }}</p>
            <a href="{{ $listUrl }}" class="iz-btn iz-btn--secondary" data-veh-clear{{ $activeFilters ? '' : ' hidden' }}>{{ __('vehicles.filters.clear') }}</a>
        </div>
    </div>

    {{-- Molde do ícone sem fotografia, para os cartões gerados pelo JS --}}
    <template data-veh-placeholder>
        <span class="iz-veh-card__placeholder"><x-iz.icon name="car" size="40" /><span class="iz-visually-hidden">{{ __('vehicles.card.no_photo') }}</span></span>
    </template>
</x-iz.section>

<x-iz.cta-band :title="__('vehicles.cta.title')" :text="__('vehicles.cta.text')" class="iz-service__cta">
    <x-iz.button :href="route('frontend.form-import')" icon="arrow-right">{{ __('vehicles.cta.button') }}</x-iz.button>
</x-iz.cta-band>
@endsection

@push('scripts')
<script src="{{ asset('js/izzy-vehicles.js') }}?v={{ @filemtime(public_path('js/izzy-vehicles.js')) }}" defer></script>
@endpush
