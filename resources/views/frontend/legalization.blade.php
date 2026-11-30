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
    use App\Support\StructuredData;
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

    // Dados estruturados (App\Support\StructuredData): os mesmos tipos e texto da página anterior (Service, BreadcrumbList,
    // HowTo), mais a ItemList dos regimes de ISV e a FAQPage da FAQ visível. Na venda só o BreadcrumbList (não há texto de
    // serviço/FAQ para a venda).
    // Trilho visível e o mesmo trilho em JSON-LD, para não divergirem.
    $crumbs = [['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')], ['label' => __($t.'.breadcrumb')]];
    $breadcrumbLd = StructuredData::breadcrumb($crumbs, $pageUrl);
    $isvRegimes = $isSelling ? [] : __('legalization_page.isv_regimes.items');
    $jsonLd = $isSelling ? [$breadcrumbLd] : [
        StructuredData::service([
            'name' => __('legalization_page.schema.service.name'),
            'alternateName' => __('legalization_page.schema.service.alternate_name'),
            'description' => __('legalization_page.schema.service.description'),
            'url' => $pageUrl,
            'provider' => StructuredData::provider(true),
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
        ]),
        $breadcrumbLd,
        StructuredData::howTo([
            'name' => __('legalization_page.schema.howto.name'),
            'description' => __('legalization_page.schema.howto.description'),
        ], $cmsSteps),
        StructuredData::itemList(
            collect($isvRegimes)->values()->map(fn ($r) => ['name' => $r['title'], 'description' => $r['text']]),
            ['name' => __('legalization_page.isv_regimes.schema_name'), 'url' => $pageUrl.'#regimes-especiais-isv']
        ),
        StructuredData::faq($faqItems),
    ];
@endphp

@php
    // Título e descrição de reserva (o CMS tem prioridade): tema pesquisado e, com os preços visíveis, o preço de entrada.
    // A descrição é uma prop, que ganharia ao CMS, por isso só se passa quando o registo de SEO não tem meta_description.
    $showPrices = ! $isSelling && \App\Support\LegalizationPricing::visible();
    $seoTitle = ($seo->title ?? null) ?: ($isSelling ? __($t.'.title') : __('legalization_page.seo_title'));
    $seoDescription = null;
    if (! $isSelling && blank($seo->meta_description ?? null)) {
        $seoDescription = $showPrices
            ? __('legalization_page.seo_description_priced', ['price' => \App\Support\LegalizationPricing::money(min(\App\Support\LegalizationPricing::standard(), \App\Support\LegalizationPricing::complete()))])
            : __('legalization_page.seo_description');
    }
@endphp

@section('seo')
<x-iz.seo :seo="$seo" :title="$seoTitle" :description="$seoDescription" :canonical="($seo->canonical_url ?? null) ?: $pageUrl" />
@if($seoKeywords)
<meta name="keywords" content="{{ $seoKeywords }}">
@endif
@endsection

@push('head')
<x-iz.jsonld :data="$jsonLd" />
@endpush

@section('content')
<x-iz.service-page
    :class="$isSelling ? 'iz-selling' : 'iz-legalization'"
    :eyebrow="__($t.'.eyebrow')"
    :title="__($t.'.title')"
    :subtitle="$pageSubtitle"
    :breadcrumb="$crumbs"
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
        @if($showPrices)<x-iz.button href="#precos" variant="secondary">{{ __('legalization_page.pricing.nav') }}</x-iz.button>@endif
        @unless($isSelling)<x-iz.button href="#regimes-especiais-isv" :variant="$showPrices ? 'ghost' : 'secondary'">{{ __('legalization_page.isv_regimes.nav') }}</x-iz.button>@endunless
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

    @unless($isSelling)
    @include('frontend.partials.iz.legalization-pricing')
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
    @unless($isSelling)
    <x-iz.related-links current="legalization" />
    <x-iz.landing-links type="origins" />
    @endunless
</x-iz.service-page>
@endsection
