@extends('layouts.iz')

{{-- Página de aterragem por marca (/importar-carro/marca/{marca}), sobre <x-iz.service-page>.
     $brand vem de App\Support\Landings::brand(): viaturas em stock da marca (cartão partilhado), modelos com stock,
     texto próprio revisto (lang brands.<slug>.intro) e se é indexável (stock mínimo + texto próprio). Senão "noindex, follow"
     e fora do sitemap. --}}
@php
    use App\Support\StructuredData;
    use Illuminate\Support\Str;

    $name = $brand['name'];
    $vehicles = $brand['vehicles'];
    $hasStock = $vehicles->isNotEmpty();
    $url = route('frontend.landing.brand', $brand['slug']);
    $h1 = __('landings.brand.h1', ['brand' => $name]);
    $description = __($hasStock ? 'landings.brand.description_stock' : 'landings.brand.description_empty', ['brand' => $name]);
    $faqItems = collect(__('landings.brand.faq'))
        ->map(fn ($i) => ['q' => str_replace(':brand', $name, $i['q']), 'a' => str_replace(':brand', $name, $i['a'])])
        ->values()->all();
    $modelLinks = array_map(fn ($m) => ['href' => $m['url'], 'label' => $m['name']], $brand['models']);

    $crumbs = [
        ['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')],
        ['label' => __('import.page.breadcrumb'), 'url' => route('frontend.import')],
        ['label' => $h1],
    ];
    $vehicleUrl = fn ($v) => route('vehicles.details', ['brand' => Str::slug($v->brand ?? ''), 'model' => Str::slug($v->model ?? ''), 'id' => $v->reference]);
    $vehicleName = fn ($v) => trim(implode(' ', array_filter([$v->brand, $v->model, $v->sub_model, $v->version], fn ($p) => trim((string) $p) !== '')));
    $jsonLd = [
        StructuredData::service([
            'name' => __('landings.brand.service', ['brand' => $name]),
            'description' => $description,
            'url' => $url,
            'provider' => StructuredData::provider(true),
            'areaServed' => ['@type' => 'Country', 'name' => __('import.schema.service.country')],
            'serviceType' => __('import.schema.service.service_type'),
            'category' => __('import.schema.service.category'),
        ]),
        StructuredData::breadcrumb($crumbs, $url),
        StructuredData::faq($faqItems),
        StructuredData::itemList($vehicles->map(fn ($v) => ['url' => $vehicleUrl($v), 'name' => $vehicleName($v)])->all(), ['name' => __('landings.brand.stock_title', ['brand' => $name])]),
    ];
    $related = collect(['import' => 'frontend.import', 'legalization' => 'frontend.legalization', 'simulator' => 'frontend.cost-simulator', 'vehicles' => 'vehicles.list'])
        ->map(fn ($route, $key) => ['href' => route($route), 'label' => __("links.items.$key")])->values()->all();
@endphp

@section('seo')
<x-iz.seo :title="$h1" :description="$description" :canonical="$url" :noindex="$brand['indexable'] ? false : 'follow'" />
@endsection

@push('head')
<x-iz.jsonld :data="$jsonLd" />
@endpush

@section('content')
<x-iz.service-page
    class="iz-landing"
    :eyebrow="__('import.page.eyebrow')"
    :title="$h1"
    :subtitle="__($hasStock ? 'landings.brand.lead_stock' : 'landings.brand.lead_empty', ['brand' => $name])"
    :breadcrumb="$crumbs"
    :steps-eyebrow="__('home.steps.eyebrow')"
    :steps-title="__('home.steps.title')"
    :faq-eyebrow="__('import.page.faq.eyebrow')"
    :faq-title="__('import.page.faq.title')"
    :cta-title="__('import.page.cta.title')"
    :cta-text="__('import.page.cta.text')">

    <x-slot:actions>
        <x-iz.button :href="route('frontend.form-import')" icon="arrow-right">{{ __('import.page.cta_primary') }}</x-iz.button>
    </x-slot:actions>

    @if($brand['intro'])
    <x-slot:intro><p>{{ $brand['intro'] }}</p></x-slot:intro>
    @endif

    <x-slot:steps>
        @foreach(range(1, 4) as $n)
        <x-iz.step :n="$n" :title="__('home.steps.items.'.$n.'.title')" class="iz-reveal" />
        @endforeach
    </x-slot:steps>

    <x-iz.section id="stock" tone="soft">
        <x-iz.heading :title="__('landings.brand.stock_title', ['brand' => $name])" class="iz-reveal" />
        @if($hasStock)
        <div class="iz-veh-grid">
            @foreach($vehicles as $vehicle)
            @include('frontend.partials.iz.vehicle-card', ['vehicle' => $vehicle])
            @endforeach
        </div>
        <x-iz.link-arrow :href="route('vehicles.list', ['brand' => $vehicles->first()->brand])">{{ __('landings.brand.all_link', ['brand' => $name]) }}</x-iz.link-arrow>
        @else
        <div class="iz-prose iz-reveal">
            <p><strong>{{ __('landings.brand.empty', ['brand' => $name]) }}</strong></p>
            <p>{{ __('landings.brand.empty_text', ['brand' => $name]) }}</p>
        </div>
        @endif
    </x-iz.section>

    @if($modelLinks)
    <x-iz.related-links class="iz-landing__models" :items="$modelLinks" :title="__('landings.brand.models_title', ['brand' => $name])" />
    @endif

    <x-slot:faq><x-iz.faq :items="$faqItems" class="iz-reveal" /></x-slot:faq>

    <x-slot:cta>
        <x-iz.button :href="route('frontend.form-import')" icon="arrow-right">{{ __('import.page.cta.primary') }}</x-iz.button>
        <x-iz.button :href="route('frontend.cost-simulator')" variant="secondary">{{ __('import.page.cta_simulator') }}</x-iz.button>
    </x-slot:cta>
    <x-iz.related-links :items="$related" />
</x-iz.service-page>
@endsection
