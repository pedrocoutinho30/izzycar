@extends('layouts.iz')

{{-- Página de serviço de legalização (spec §7), sobre <x-iz.service-page>.
     Dados do LegalizationController@getLegalizationPage (inalterado): $data (Page "legalizacao-automovel";
     $data->contents é uma Collection com subtitle, content e enum = passos {title, content}, todos do CMS).
     O texto do CMS continua a ser editado no backoffice; o texto fixo está em lang/pt/legalization_page.php.
     O SellingController@getSellingPage (inalterado) também renderiza esta view, com a página "venda-automovel"
     (mesmos campos: subtitle, content, enum = enum_venda). Nesse caso o texto fixo vem de lang/pt/selling.php,
     sem o texto nem os dados estruturados da legalização. --}}
@php
    use App\Support\RichText;
    use Illuminate\Support\HtmlString;

    // Página de venda (mesma estrutura, outro texto fixo, outra rota)
    $isSelling = ($data->slug ?? null) === 'venda-automovel';
    $t = $isSelling ? 'selling' : 'legalization_page';

    $seo = $data->seo;
    $seoKeywords = trim(($seo->meta_keywords ?? '').', '.($seo->meta_secundary_keywords ?? ''), ', ');
    $cms = collect($data->contents);

    $pageSubtitle = $cms->get('subtitle');
    $pageDescription = $cms->get('content');
    $cmsSteps = is_array($cms->get('enum')) ? array_values($cms->get('enum')) : [];

    $faqItems = $isSelling ? [] : collect(__('legalization_page.faq.items'))->map(fn ($i) => $i + ['text' => $i['a']])->all();

    $phone = preg_replace('/[^\d+]/', '', (string) \App\Models\Setting::cachedValue('phone', ''));
    $pageUrl = route($isSelling ? 'frontend.selling' : 'frontend.legalization');
    $ctaUrl = $isSelling ? route('vehicles.list') : route('frontend.legalization-form');

    // Dados estruturados: os mesmos tipos e texto da página anterior (Service, BreadcrumbList, HowTo),
    // mais a FAQPage da FAQ visível. Na venda só o BreadcrumbList (não há texto de serviço/FAQ para a venda).
    $breadcrumbLd = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => __('site.breadcrumb_home'), 'item' => route('frontend.home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => __($t.'.schema.breadcrumb'), 'item' => $pageUrl],
        ],
    ];
    $jsonLd = $isSelling ? [$breadcrumbLd] : [[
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
    ], $breadcrumbLd];
    if ($cmsSteps && ! $isSelling) {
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
    $isvRegimes = $isSelling ? [] : __('legalization_page.isv_regimes.items');
    if ($isvRegimes) $jsonLd[] = [
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => __('legalization_page.isv_regimes.schema_name'),
        'url' => $pageUrl.'#regimes-especiais-isv',
        'itemListElement' => collect($isvRegimes)->values()->map(fn ($r, $i) => [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'name' => $r['title'],
            'description' => $r['text'],
        ])->all(),
    ];
    if ($faqItems) $jsonLd[] = [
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
<x-iz.seo :seo="$seo" :title="($seo->title ?? null) ?: __($t.'.title')" :canonical="($seo->canonical_url ?? null) ?: $pageUrl" />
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
    :class="$isSelling ? 'iz-selling' : 'iz-legalization'"
    :eyebrow="__($t.'.eyebrow')"
    :title="__($t.'.title')"
    :subtitle="$pageSubtitle"
    :breadcrumb="[['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')], ['label' => __($t.'.breadcrumb')]]"
    :for-whom-title="$isSelling ? null : __($t.'.for_whom.title')"
    :includes-title="$isSelling ? null : __($t.'.includes.title')"
    :steps-eyebrow="__($t.'.steps.eyebrow')"
    :steps-title="__($t.'.steps.title')"
    :steps-carousel="true"
    :faq-eyebrow="$isSelling ? null : __($t.'.faq.eyebrow')"
    :faq-title="$isSelling ? null : __($t.'.faq.title')"
    :cta-title="__($t.'.cta.title')"
    :cta-text="__($t.'.cta.text')">

    <x-slot:actions>
        <x-iz.button :href="$ctaUrl" icon="arrow-right">{{ __($t.'.cta_primary') }}</x-iz.button>
        @unless($isSelling)<x-iz.button href="#regimes-especiais-isv" variant="secondary">{{ __('legalization_page.isv_regimes.nav') }}</x-iz.button>@endunless
    </x-slot:actions>

    @if(filled($pageDescription))
    <x-slot:intro>{!! RichText::display($pageDescription, true) !!}</x-slot:intro>
    @endif

    @unless($isSelling)
    <x-slot:for_whom><x-iz.check-list :items="__($t.'.for_whom.items')" /></x-slot:for_whom>
    <x-slot:includes><x-iz.check-list :items="__($t.'.includes.items')" /></x-slot:includes>
    @endunless

    @if($cmsSteps)
    <x-slot:steps>
        @foreach($cmsSteps as $step)
        <x-iz.step :n="$loop->iteration" :title="preg_replace('/^\s*\d+\s*[.)\-–:]\s*/u', '', (string) ($step['title'] ?? ''))" class="iz-reveal">
            @if(filled($step['content'] ?? null))<div class="iz-step__text iz-import-rich">{!! RichText::display($step['content'], true) !!}</div>@endif
        </x-iz.step>
        @endforeach
    </x-slot:steps>
    @endif

    @unless($isSelling)
    <x-iz.section id="regimes-especiais-isv" class="iz-isv-regimes">
        <x-iz.heading :eyebrow="__('legalization_page.isv_regimes.eyebrow')" :title="__('legalization_page.isv_regimes.title')" :subtitle="__('legalization_page.isv_regimes.subtitle')" class="iz-reveal" />
        <ul class="iz-import-list iz-import-list--2">
            @foreach($isvRegimes as $regime)
            <li class="iz-import-list__item iz-reveal">
                <h3 class="iz-import-list__title">{{ $regime['title'] }}</h3>
                <p class="iz-import-list__text">{{ $regime['text'] }}</p>
            </li>
            @endforeach
        </ul>
        <p class="iz-import-list__text iz-reveal">{{ __('legalization_page.isv_regimes.note') }}</p>
        <x-iz.link-arrow :href="$ctaUrl" class="iz-import-costs__link">{{ __('legalization_page.isv_regimes.cta') }}</x-iz.link-arrow>
    </x-iz.section>
    @endunless

    @if($faqItems)
    <x-slot:faq>
        <x-iz.faq :items="collect($faqItems)->map(fn ($i) => ['q' => $i['q'], 'a' => $i['a']])->all()" class="iz-reveal" />
    </x-slot:faq>
    @endif

    <x-slot:cta>
        <x-iz.button :href="$ctaUrl" icon="arrow-right">{{ __($t.'.cta_primary') }}</x-iz.button>
        @if($phone !== '')
        <x-iz.button :href="'tel:'.$phone" variant="secondary">
            <x-iz.icon name="phone" size="20" />{{ __($t.'.cta_phone') }}
        </x-iz.button>
        @endif
    </x-slot:cta>
</x-iz.service-page>
@endsection
