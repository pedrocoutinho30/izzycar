@extends('layouts.iz')

{{-- Página de aterragem por país de origem (/importar-carro/{origem}), sobre <x-iz.service-page>.
     $origin vem de App\Support\Landings::origin() (texto em lang/pt/landings.php). Os passos são os do site
     (home.steps), sem prazos nem custos. Sem bloco de stock: V3Vehicle não guarda o país de origem.
     Indexável só se o país estiver em config('seo_landings.origin_indexable'); senão "noindex, follow". --}}
@php
    use App\Support\StructuredData;

    $url = route('frontend.landing.origin', $origin['slug']);
    $faqItems = collect($origin['faq'])
        ->push(['q' => __('landings.cost_faq.q', ['from' => $origin['from']]), 'a' => __('landings.cost_faq.a')])
        ->values()->all();

    // Trilho visível e o mesmo trilho em JSON-LD.
    $crumbs = [
        ['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')],
        ['label' => __('import.page.breadcrumb'), 'url' => route('frontend.import')],
        ['label' => $origin['h1']],
    ];
    $jsonLd = [
        StructuredData::service([
            'name' => $origin['service'],
            'description' => $origin['description'],
            'url' => $url,
            'provider' => StructuredData::provider(true),
            'areaServed' => ['@type' => 'Country', 'name' => __('import.schema.service.country')],
            'serviceType' => __('import.schema.service.service_type'),
            'category' => __('import.schema.service.category'),
        ]),
        StructuredData::breadcrumb($crumbs, $url),
        StructuredData::faq($faqItems),
    ];
    $related = collect(['import' => 'frontend.import', 'legalization' => 'frontend.legalization', 'simulator' => 'frontend.cost-simulator', 'vehicles' => 'vehicles.list'])
        ->map(fn ($route, $key) => ['href' => route($route), 'label' => __("links.items.$key")])->values()->all();
@endphp

@section('seo')
<x-iz.seo :title="$origin['h1']" :description="$origin['description']" :canonical="$url" :noindex="$origin['indexable'] ? false : 'follow'" />
@endsection

@push('head')
<x-iz.jsonld :data="$jsonLd" />
@endpush

@section('content')
<x-iz.service-page
    class="iz-landing"
    :eyebrow="__('import.page.eyebrow')"
    :title="$origin['h1']"
    :subtitle="$origin['lead']"
    :breadcrumb="$crumbs"
    :steps-eyebrow="__('home.steps.eyebrow')"
    :steps-title="__('home.steps.title')"
    :faq-eyebrow="__('import.page.faq.eyebrow')"
    :faq-title="__('import.page.faq.title')"
    :cta-title="__('import.page.cta.title')"
    :cta-text="__('import.page.cta.text')">

    <x-slot:actions>
        <x-iz.button :href="route('frontend.form-import')" icon="arrow-right">{{ __('import.page.cta_primary') }}</x-iz.button>
        <x-iz.button :href="route('frontend.cost-simulator')" variant="secondary">{{ __('import.page.cta_simulator') }}</x-iz.button>
    </x-slot:actions>

    <x-slot:intro><p>{{ $origin['intro'] }}</p></x-slot:intro>

    <x-slot:steps>
        @foreach(range(1, 4) as $n)
        <x-iz.step :n="$n" :title="__('home.steps.items.'.$n.'.title')" :text="__('home.steps.items.'.$n.'.text')" class="iz-reveal" />
        @endforeach
    </x-slot:steps>

    <x-iz.section id="anuncio">
        <x-iz.heading :title="__('landings.search_title')" class="iz-reveal" />
        <div class="iz-prose iz-reveal"><p>{{ __('landings.search') }}</p></div>
    </x-iz.section>

    <x-slot:faq><x-iz.faq :items="$faqItems" class="iz-reveal" /></x-slot:faq>

    <x-slot:cta>
        <x-iz.button :href="route('frontend.form-import')" icon="arrow-right">{{ __('import.page.cta.primary') }}</x-iz.button>
        <x-iz.button :href="route('frontend.cost-simulator')" variant="secondary">{{ __('import.page.cta_simulator') }}</x-iz.button>
    </x-slot:cta>
    <x-iz.related-links :items="$related" />
</x-iz.service-page>
@endsection
