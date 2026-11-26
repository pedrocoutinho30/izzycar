@extends('layouts.iz')

{{-- Página de serviço de importação (spec §7), sobre <x-iz.service-page>.
     Dados do ImportController@getImportPage (inalterado): $data (Page "importacoes"; $data->process_import com
     title/subtitle/description/process_import do CMS), $why_import, $data_custos, $faq (ordenada) e $brands.
     O texto do CMS continua a ser editado no backoffice; o texto fixo está em lang/pt/import.php e faq.php.
     O modal antigo com o formulário (import-form-modal) foi substituído por links para o formulário. --}}
@php
    use App\Support\RichText;
    use Illuminate\Support\HtmlString;

    $seo = $data->seo;
    $seoKeywords = trim(($seo->meta_keywords ?? '').', '.($seo->meta_secundary_keywords ?? ''), ', ');
    $cms = collect($data->process_import);

    $pageTitle = $cms->get('title') ?: $data->title;
    $pageSubtitle = $cms->get('subtitle');
    $pageDescription = $cms->get('description');
    $cmsSteps = is_array($cms->get('process_import')) ? array_values($cms->get('process_import')) : [];
    $whyItems = collect($why_import)->get('enum_why_import') ?: [];
    $costItems = collect($data_custos)->get('enum') ?: [];

    // FAQ do CMS (já ordenada no controller); sem FAQ no CMS, a de lang/pt/faq.php.
    $faqItems = collect($faq['enum'] ?? [])
        ->filter(fn ($i) => filled($i['question'] ?? null))
        ->map(fn ($i) => ['q' => trim(strip_tags($i['question'])), 'a' => new HtmlString(RichText::display($i['answer'] ?? '', true)), 'text' => trim(strip_tags($i['answer'] ?? ''))])
        ->values()->all();
    if (! $faqItems) {
        $faqItems = collect(__('faq.import'))->map(fn ($i) => $i + ['text' => $i['a']])->all();
    }

    // Etiqueta de cada custo, pelo título do CMS (mesma regra da página anterior).
    $costLabel = function (?string $title) {
        return match (true) {
            in_array($title, ['Inspeção, Matrícula e Legalização', 'Valor do Transporte', 'Honorários do Serviço'], true) => __('import.page.costs.labels.included'),
            in_array($title, ['Imposto Único de Circulação (IUC)', 'Imposto Sobre Veículos (ISV)'], true) => __('import.page.costs.labels.authorities'),
            $title === 'Preço da Viatura' => __('import.page.costs.labels.seller'),
            default => null,
        };
    };

    $settings = App\Models\Setting::cached();
    $importPhone = preg_replace('/\D+/', '', (string) ($settings->where('label', 'phone')->first()?->value ?? ''));
    $importUrl = route('frontend.import');

    // Dados estruturados: os mesmos tipos da página anterior (Service, BreadcrumbList, HowTo, FAQPage).
    $jsonLd = [[
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        'name' => __('import.schema.service.name'),
        'alternateName' => __('import.schema.service.alternate_name'),
        'description' => __('import.schema.service.description'),
        'url' => $importUrl,
        'provider' => [
            '@type' => 'AutoDealer',
            'name' => 'Izzycar',
            'url' => route('frontend.home'),
            'sameAs' => [
                $settings->where('label', 'facebook')->first()?->value ?: 'https://www.facebook.com/profile.php?id=61572831810539',
                $settings->where('label', 'insta')->first()?->value ?: 'https://www.instagram.com/izzycarpt/',
            ],
        ],
        'areaServed' => ['@type' => 'Country', 'name' => __('import.schema.service.country')],
        'serviceType' => __('import.schema.service.service_type'),
        'category' => __('import.schema.service.category'),
        'offers' => [
            '@type' => 'Offer',
            'description' => __('import.schema.service.offer'),
            'priceCurrency' => 'EUR',
            'availability' => 'https://schema.org/InStock',
            'url' => $importUrl,
        ],
    ], [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => __('site.breadcrumb_home'), 'item' => route('frontend.home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => __('import.schema.breadcrumb_import'), 'item' => $importUrl],
        ],
    ]];
    if ($cmsSteps) {
        $jsonLd[] = [
            '@context' => 'https://schema.org',
            '@type' => 'HowTo',
            'name' => __('import.schema.howto.name'),
            'description' => __('import.schema.howto.description'),
            'estimatedCost' => ['@type' => 'MonetaryAmount', 'currency' => 'EUR', 'description' => __('import.schema.howto.cost')],
            'step' => collect($cmsSteps)->values()->map(fn ($s, $i) => [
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
<x-iz.seo :seo="$seo" :title="($seo->title ?? null) ?: $pageTitle" :canonical="($seo->canonical_url ?? null) ?: $importUrl" />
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
    class="iz-import"
    :eyebrow="__('import.page.eyebrow')"
    :title="$pageTitle"
    :subtitle="$pageSubtitle"
    :breadcrumb="[['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')], ['label' => __('import.page.breadcrumb')]]"
    :for-whom-title="__('import.page.for_whom.title')"
    :includes-title="__('import.page.includes.title')"
    :steps-eyebrow="__('import.page.steps.eyebrow')"
    :steps-title="__('import.page.steps.title')"
    :steps-carousel="true"
    :faq-eyebrow="__('import.page.faq.eyebrow')"
    :faq-title="__('import.page.faq.title')"
    :cta-title="__('import.page.cta.title')"
    :cta-text="__('import.page.cta.text')">

    <x-slot:actions>
        <x-iz.button :href="route('frontend.form-import')" icon="arrow-right">{{ __('import.page.cta_primary') }}</x-iz.button>
        <x-iz.button :href="route('frontend.cost-simulator')" variant="secondary">{{ __('import.page.cta_simulator') }}</x-iz.button>
    </x-slot:actions>

    @if(filled($pageDescription))
    <x-slot:intro>{!! RichText::display($pageDescription, true) !!}</x-slot:intro>
    @endif

    <x-slot:for_whom><x-iz.check-list :items="__('import.page.for_whom.items')" /></x-slot:for_whom>
    <x-slot:includes><x-iz.check-list :items="__('import.page.includes.items')" /></x-slot:includes>

    <x-slot:steps>
        @forelse($cmsSteps as $step)
        <x-iz.step :n="$loop->iteration" :title="preg_replace('/^\s*\d+\s*[.)\-–:]\s*/u', '', (string) ($step['title'] ?? ''))" class="iz-reveal">
            @if(filled($step['content'] ?? null))<div class="iz-step__text iz-import-rich">{!! RichText::display($step['content'], true) !!}</div>@endif
        </x-iz.step>
        @empty
        @foreach(range(1, 4) as $n)
        <x-iz.step :n="$n" :title="__('home.steps.items.'.$n.'.title')" :text="__('home.steps.items.'.$n.'.text')" class="iz-reveal" />
        @endforeach
        @endforelse
    </x-slot:steps>

    {{-- Vantagens (CMS) --}}
    @if($whyItems)
    <x-iz.section id="vantagens">
        <x-iz.heading :eyebrow="__('import.page.why.eyebrow')" :title="__('import.page.why.title')" class="iz-reveal" />
        <ul class="iz-import-list iz-import-list--2">
            @foreach($whyItems as $item)
            <li class="iz-import-list__item iz-reveal">
                <h3 class="iz-import-list__title">{{ $item['title'] ?? '' }}</h3>
                @if(filled($item['content'] ?? null))<div class="iz-import-list__text iz-import-rich">{!! RichText::display($item['content'], true) !!}</div>@endif
            </li>
            @endforeach
        </ul>
    </x-iz.section>
    @endif

    {{-- Custos (CMS) --}}
    @if($costItems)
    <x-iz.section tone="soft" id="custos">
        <x-iz.heading :eyebrow="__('import.page.costs.eyebrow')" :title="__('import.page.costs.title')" :subtitle="__('import.page.costs.subtitle')" class="iz-reveal" />
        <ul class="iz-import-list">
            @foreach($costItems as $cost)
            @php $label = $costLabel($cost['title'] ?? null); @endphp
            <li class="iz-import-list__item iz-import-list__item--cost iz-reveal">
                <h3 class="iz-import-list__title">{{ $cost['title'] ?? '' }}</h3>
                @if(filled($cost['content'] ?? null))<div class="iz-import-list__text iz-import-rich">{!! RichText::display($cost['content'], true) !!}</div>@endif
                @if($label)<p class="iz-import-list__tag">{{ $label }}</p>@endif
            </li>
            @endforeach
        </ul>
        <x-iz.link-arrow :href="route('frontend.cost-simulator')" class="iz-import-costs__link">{{ __('import.page.costs.simulator') }}</x-iz.link-arrow>
    </x-iz.section>
    @endif

    <x-slot:faq><x-iz.faq :items="$faqItems" class="iz-reveal" /></x-slot:faq>

    <x-slot:cta>
        <x-iz.button :href="route('frontend.form-import')" icon="arrow-right">{{ __('import.page.cta.primary') }}</x-iz.button>
        @if($importPhone !== '')
        <x-iz.button :href="'https://wa.me/'.$importPhone.'?text='.rawurlencode(__('site.whatsapp.message'))" variant="secondary" target="_blank" rel="noopener">
            <x-iz.icon name="whatsapp" size="20" />{{ __('import.page.cta.whatsapp') }}
        </x-iz.button>
        @endif
    </x-slot:cta>
</x-iz.service-page>
@endsection
