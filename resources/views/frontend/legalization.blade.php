@extends('layouts.iz')

{{-- Página de serviço de legalização (spec §7), sobre <x-iz.service-page>.
     Dados do LegalizationController@getLegalizationPage (inalterado): $data (Page "legalizacao-automovel";
     $data->contents é uma Collection com subtitle, content e enum = passos {title, content}, todos do CMS).
     O texto do CMS continua a ser editado no backoffice; o texto fixo está em lang/pt/legalization_page.php. --}}
@php
    use App\Support\RichText;
    use Illuminate\Support\HtmlString;

    $seo = $data->seo;
    $seoKeywords = trim(($seo->meta_keywords ?? '').', '.($seo->meta_secundary_keywords ?? ''), ', ');
    $cms = collect($data->contents);

    $pageSubtitle = $cms->get('subtitle');
    $pageDescription = $cms->get('content');
    $cmsSteps = is_array($cms->get('enum')) ? array_values($cms->get('enum')) : [];

    $faqItems = collect(__('legalization_page.faq.items'))->map(fn ($i) => $i + ['text' => $i['a']])->all();

    $phone = preg_replace('/[^\d+]/', '', (string) \App\Models\Setting::cachedValue('phone', ''));
    $pageUrl = route('frontend.legalization');

    // Dados estruturados: os mesmos tipos e texto da página anterior (Service, BreadcrumbList, HowTo),
    // mais a FAQPage da FAQ visível.
    $jsonLd = [[
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        'name' => __('legalization_page.schema.service.name'),
        'alternateName' => __('legalization_page.schema.service.alternate_name'),
        'description' => __('legalization_page.schema.service.description'),
        'url' => $pageUrl,
        'provider' => [
            '@type' => 'AutoDealer',
            'name' => 'Izzycar',
            'url' => route('frontend.home'),
            'sameAs' => [
                \App\Models\Setting::cachedValue('facebook') ?: 'https://www.facebook.com/profile.php?id=61572831810539',
                \App\Models\Setting::cachedValue('insta') ?: 'https://www.instagram.com/izzycarpt/',
            ],
        ],
        'areaServed' => ['@type' => 'Country', 'name' => __('legalization_page.schema.service.country')],
        'serviceType' => __('legalization_page.schema.service.service_type'),
        'category' => __('legalization_page.schema.service.category'),
        'offers' => [
            '@type' => 'Offer',
            'description' => __('legalization_page.schema.service.offer'),
            'priceCurrency' => 'EUR',
            'availability' => 'https://schema.org/InStock',
            'url' => $pageUrl,
        ],
    ], [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => __('site.breadcrumb_home'), 'item' => route('frontend.home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => __('legalization_page.schema.breadcrumb'), 'item' => $pageUrl],
        ],
    ]];
    if ($cmsSteps) {
        $jsonLd[] = [
            '@context' => 'https://schema.org',
            '@type' => 'HowTo',
            'name' => __('legalization_page.schema.howto.name'),
            'description' => __('legalization_page.schema.howto.description'),
            'step' => collect($cmsSteps)->map(fn ($s, $i) => [
                '@type' => 'HowToStep',
                'position' => $i + 1,
                'name' => $s['title'] ?? '',
                'text' => trim(strip_tags($s['content'] ?? '')),
            ])->all(),
        ];
    }
    $jsonLd[] = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => collect($faqItems)->map(fn ($i) => [
            '@type' => 'Question',
            'name' => $i['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $i['text']],
        ])->all(),
    ];
@endphp

@section('seo')
<x-iz.seo :seo="$seo" :title="($seo->title ?? null) ?: __('legalization_page.title')" :canonical="($seo->canonical_url ?? null) ?: $pageUrl" />
@if($seoKeywords)
<meta name="keywords" content="{{ $seoKeywords }}">
@endif
@endsection

@push('head')
@foreach($jsonLd as $block)
<script type="application/ld+json">{!! json_encode($block, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endforeach
@endpush

@section('content')
<x-iz.service-page
    class="iz-legalization"
    :eyebrow="__('legalization_page.eyebrow')"
    :title="__('legalization_page.title')"
    :subtitle="$pageSubtitle"
    :breadcrumb="[['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')], ['label' => __('legalization_page.breadcrumb')]]"
    :for-whom-title="__('legalization_page.for_whom.title')"
    :includes-title="__('legalization_page.includes.title')"
    :steps-eyebrow="__('legalization_page.steps.eyebrow')"
    :steps-title="__('legalization_page.steps.title')"
    :faq-eyebrow="__('legalization_page.faq.eyebrow')"
    :faq-title="__('legalization_page.faq.title')"
    :cta-title="__('legalization_page.cta.title')"
    :cta-text="__('legalization_page.cta.text')">

    <x-slot:actions>
        <x-iz.button :href="route('frontend.form-import')" icon="arrow-right">{{ __('legalization_page.cta_primary') }}</x-iz.button>
    </x-slot:actions>

    @if(filled($pageDescription))
    <x-slot:intro>{!! RichText::display($pageDescription) !!}</x-slot:intro>
    @endif

    <x-slot:for_whom><x-iz.check-list :items="__('legalization_page.for_whom.items')" /></x-slot:for_whom>
    <x-slot:includes><x-iz.check-list :items="__('legalization_page.includes.items')" /></x-slot:includes>

    @if($cmsSteps)
    <x-slot:steps>
        @foreach($cmsSteps as $step)
        <x-iz.step :n="$loop->iteration" :title="$step['title'] ?? ''" class="iz-reveal">
            @if(filled($step['content'] ?? null))<div class="iz-step__text iz-import-rich">{!! RichText::display($step['content']) !!}</div>@endif
        </x-iz.step>
        @endforeach
    </x-slot:steps>
    @endif

    <x-slot:faq>
        <x-iz.faq :items="collect($faqItems)->map(fn ($i) => ['q' => $i['q'], 'a' => $i['a']])->all()" class="iz-reveal" />
    </x-slot:faq>

    <x-slot:cta>
        <x-iz.button :href="route('frontend.form-import')" icon="arrow-right">{{ __('legalization_page.cta_primary') }}</x-iz.button>
        @if($phone !== '')
        <x-iz.button :href="'tel:'.$phone" variant="secondary">
            <x-iz.icon name="phone" size="20" />{{ __('legalization_page.cta_phone') }}
        </x-iz.button>
        @endif
    </x-slot:cta>
</x-iz.service-page>
@endsection
