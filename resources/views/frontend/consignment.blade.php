@extends('layouts.iz')

{{-- Página de serviço de consignação (spec §7), sobre <x-iz.service-page>.
     Dados do ConsignmentController@getConsignmentPage (inalterado): $data (Page "consignacao-automovel";
     $data->contents é uma Collection). Como na página anterior, do CMS só se usa o subtítulo; o texto fixo
     (o que é, passos, custo, FAQ) está em lang/pt/consignment.php. --}}
@php
    $seo = $data->seo;
    $seoKeywords = trim(($seo->meta_keywords ?? '').', '.($seo->meta_secundary_keywords ?? ''), ', ');
    $pageSubtitle = collect($data->contents)->get('subtitle');

    $faqItems = __('consignment.page.faq.items');
    $phone = preg_replace('/\D+/', '', (string) \App\Models\Setting::cachedValue('phone', ''));
    $pageUrl = route('frontend.consignment');

    // Dados estruturados (App\Support\StructuredData): o mesmo Service (com o BreadcrumbList) da página anterior, mais a
    // FAQPage da FAQ visível.
    $jsonLd = [
        App\Support\StructuredData::service([
            'name' => __('consignment.schema.service.name'),
            'alternateName' => __('consignment.schema.service.alternate_name'),
            'description' => __('consignment.schema.service.description'),
            'url' => $pageUrl,
            'provider' => App\Support\StructuredData::provider(),
            'areaServed' => ['@type' => 'Country', 'name' => __('consignment.schema.service.country')],
            'serviceType' => __('consignment.schema.service.service_type'),
            'category' => __('consignment.schema.service.category'),
            'breadcrumb' => App\Support\StructuredData::breadcrumb([
                ['name' => __('site.breadcrumb_home'), 'url' => route('frontend.home')],
                ['name' => __('consignment.schema.breadcrumb'), 'url' => $pageUrl],
            ], nested: true),
        ]),
        App\Support\StructuredData::faq($faqItems),
    ];
@endphp

@section('seo')
<x-iz.seo :seo="$seo" :title="($seo->title ?? null) ?: __('consignment.page.title')" :canonical="($seo->canonical_url ?? null) ?: $pageUrl" />
@if($seoKeywords)
<meta name="keywords" content="{{ $seoKeywords }}">
@endif
@endsection

@push('head')
<x-iz.jsonld :data="$jsonLd" />
@endpush

@section('content')
<x-iz.service-page
    class="iz-consignment"
    :eyebrow="__('consignment.page.eyebrow')"
    :title="__('consignment.page.title')"
    :subtitle="$pageSubtitle"
    :breadcrumb="[['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')], ['label' => __('consignment.page.breadcrumb')]]"
    :for-whom-title="__('consignment.page.for_whom.title')"
    :includes-title="__('consignment.page.includes.title')"
    :steps-eyebrow="__('consignment.page.steps.eyebrow')"
    :steps-title="__('consignment.page.steps.title')"
    :faq-eyebrow="__('consignment.page.faq.eyebrow')"
    :faq-title="__('consignment.page.faq.title')"
    :cta-title="__('consignment.page.cta.title')"
    :cta-text="__('consignment.page.cta.text')">

    <x-slot:actions>
        <x-iz.button :href="route('consignment.evaluation')" icon="arrow-right">{{ __('consignment.page.cta_primary') }}</x-iz.button>
        <x-iz.button href="#passos" variant="secondary">{{ __('consignment.page.cta_how') }}</x-iz.button>
    </x-slot:actions>

    <x-slot:intro>
        @foreach(__('consignment.page.intro') as $paragraph)
        <p>{{ $paragraph }}</p>
        @endforeach
    </x-slot:intro>

    <x-slot:for_whom><x-iz.check-list :items="__('consignment.page.for_whom.items')" /></x-slot:for_whom>
    <x-slot:includes><x-iz.check-list :items="__('consignment.page.includes.items')" /></x-slot:includes>

    <x-slot:steps>
        @foreach(__('consignment.page.steps.items') as $step)
        <x-iz.step :n="$loop->iteration" :title="$step['title']" :text="$step['text']" class="iz-reveal" />
        @endforeach
    </x-slot:steps>

    {{-- Custo (texto da página anterior) --}}
    <x-iz.section id="custo">
        <x-iz.heading :eyebrow="__('consignment.page.cost.eyebrow')" :title="__('consignment.page.cost.title')" class="iz-reveal" />
        <div class="iz-prose iz-reveal"><p>{{ __('consignment.page.cost.text') }}</p></div>
    </x-iz.section>

    <x-slot:faq><x-iz.faq :items="$faqItems" class="iz-reveal" /></x-slot:faq>

    <x-slot:cta>
        <x-iz.button :href="route('consignment.evaluation')" icon="arrow-right">{{ __('consignment.page.cta_primary') }}</x-iz.button>
        @if($phone !== '')
        <x-iz.button :href="'https://wa.me/'.$phone.'?text='.rawurlencode(__('site.whatsapp.message'))" variant="secondary" target="_blank" rel="noopener">
            <x-iz.icon name="whatsapp" size="20" />{{ __('consignment.page.cta.whatsapp') }}
        </x-iz.button>
        @endif
    </x-slot:cta>
</x-iz.service-page>
@endsection
