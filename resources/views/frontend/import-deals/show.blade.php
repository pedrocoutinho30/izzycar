@extends('layouts.iz')

{{-- Página de uma Oportunidade de Importação. $deal, $related, $channel, $preview. Só mostra campos preenchidos e nunca
     dados internos (URL do anúncio, vendedor, notas, custos individuais). Fechada = mensagem + CTA, sem preços. --}}
@php
    use Illuminate\Support\Str;
    use App\Services\ImportDealPricing as P;

    $closed = $deal->isClosed();
    $photos = $deal->photos;
    $title = $deal->displayTitle();
    $name = trim(implode(' ', array_filter([$deal->brand, $deal->model, $deal->version])));
    $url = $deal->publicUrl();
    $listUrl = route('frontend.import-deals.index');
    $ctaUrl = route('frontend.import-deals.cta', ['slug' => $deal->slug, 'canal' => $channel]);
    $showRef = P::setting('show_reference', true) && $deal->reference_price;
    $showPct = P::setting('show_percent', true) && $deal->savings_percent !== null;
    $f = 'import_deals.detail.facts.';
    $facts = array_filter([
        'brand' => $deal->brand, 'model' => $deal->model, 'version' => $deal->version, 'year' => $deal->year,
        'first_registration' => $deal->first_registration?->translatedFormat('m/Y'),
        'mileage' => $deal->mileage ? __('import_deals.card.km', ['km' => iz_number((float) $deal->mileage)]) : null,
        'fuel' => $deal->fuel,
        'power' => $deal->power ? __('import_deals.detail.power', ['power' => $deal->power]) : null,
        'transmission' => $deal->transmission, 'origin' => $deal->origin_country, 'color' => $deal->color,
    ], fn ($v) => $v !== null && $v !== '');
    $equipment = $deal->lines($deal->equipment);
    $highlights = $deal->lines($deal->highlights);
    $included = $deal->lines($deal->included);
    $reasons = $deal->lines($deal->reasons);

    $crumbs = [
        ['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')],
        ['label' => __('import_deals.breadcrumb'), 'url' => $listUrl],
        ['label' => $title],
    ];
    // Descrição por omissão a partir dos dados (sem inventar nada).
    $descDefault = trim($name.($deal->year ? ' ('.$deal->year.')' : '').($deal->mileage ? ', '.__('import_deals.card.km', ['km' => iz_number((float) $deal->mileage)]) : '').($deal->fuel ? ', '.$deal->fuel : '').($deal->origin_country ? ' · '.$deal->origin_country : ''));
    $metaDesc = $deal->meta_description ?: Str::limit(($closed || ! $deal->turnkey_price ? $descDefault : $descDefault.'. '.__('import_deals.card.turnkey').': '.iz_money((float) $deal->turnkey_price)), 160);
    $metaTitle = $deal->meta_title ?: $title;
    $ogImage = $deal->og_image ? asset('storage/'.$deal->og_image) : ($photos->first()?->url() ?? url('storage/settings/logo_redondo.png'));
    $robots = ($closed || $preview) ? 'noindex, follow' : 'index, follow';
    // WebPage, nunca Product/Offer/Vehicle: não é stock próprio nem oferta confirmada.
    $jsonLd = App\Support\StructuredData::node('WebPage', [
        'name' => $title, 'description' => $metaDesc, 'url' => $url,
        'breadcrumb' => App\Support\StructuredData::breadcrumb($crumbs, $url, nested: true),
    ]);
    $waText = __('import_deals.detail.share.message', ['title' => $title, 'url' => $deal->publicUrl(['utm_source' => 'whatsapp', 'utm_medium' => 'share'])]);
@endphp

@section('title', App\Support\SeoTitle::compose($metaTitle, false, __('import_deals.seo.detail_tail')))
@section('meta_description', $metaDesc)
@section('robots', $robots)

@push('head')
<link rel="canonical" href="{{ $url }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ __('seo.site_name') }}">
<meta property="og:url" content="{{ $url }}">
<meta property="og:title" content="{{ $metaTitle }}">
<meta property="og:description" content="{{ $metaDesc }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $metaTitle }}">
<meta name="twitter:description" content="{{ $metaDesc }}">
<meta name="twitter:image" content="{{ $ogImage }}">
<link rel="stylesheet" href="{{ asset('css/izzy-import-deals.css') }}?v={{ @filemtime(public_path('css/izzy-import-deals.css')) }}">
<x-iz.jsonld :data="$jsonLd" />
@endpush

@section('content')
<x-iz.section class="iz-vd" data-vd>
    @if($preview)<p class="iz-deal-important">{{ __('import_deals.detail.preview', ['status' => $deal->effectiveStatus()->label()]) }}</p>@endif
    <div class="iz-vd-top">
        <x-iz.breadcrumb class="iz-vd-crumbs" :items="$crumbs" />
        <a href="{{ $listUrl }}" class="iz-link-arrow iz-vd-back"><x-iz.icon name="arrow-left" size="20" /><span>{{ __('import_deals.detail.back') }}</span></a>
    </div>

    <div class="iz-vd-layout">
        {{-- Galeria (mesmos componentes e JS da página de viatura) --}}
        <div class="iz-vd-gallery" data-vd-gallery role="group" aria-label="{{ __('import_deals.detail.gallery') }}">
            @if($photos->isEmpty())
            <div class="iz-vd-gallery__empty"><x-iz.icon name="car" size="56" /><p>{{ __('import_deals.detail.no_photo') }}</p></div>
            @else
            <div class="iz-vd-gallery__stage">
                <ul class="iz-vd-gallery__track" data-vd-track>
                    @foreach($photos as $i => $photo)
                    <li class="iz-vd-gallery__slide" id="iz-vd-foto-{{ $i + 1 }}">
                        <a href="{{ $photo->url() }}" class="iz-vd-gallery__open" data-vd-open="{{ $i }}">
                            <img src="{{ $photo->url() }}" alt="{{ __('import_deals.detail.photo_alt', ['vehicle' => $name, 'n' => $i + 1]) }}" width="1200" height="900"
                                 loading="{{ $i === 0 ? 'eager' : 'lazy' }}" decoding="async" @if($i === 0) fetchpriority="high" @endif data-vd-photo>
                        </a>
                    </li>
                    @endforeach
                </ul>
                @if($photos->count() > 1)
                <button type="button" class="iz-vd-gallery__nav iz-vd-gallery__nav--prev" data-vd-prev hidden><x-iz.icon name="arrow-left" size="22" /><span class="iz-visually-hidden">{{ __('import_deals.detail.prev') }}</span></button>
                <button type="button" class="iz-vd-gallery__nav iz-vd-gallery__nav--next" data-vd-next hidden><x-iz.icon name="arrow-right" size="22" /><span class="iz-visually-hidden">{{ __('import_deals.detail.next') }}</span></button>
                <p class="iz-vd-gallery__count" data-vd-count data-tpl="{{ __('vehicles.detail.gallery.counter') }}" aria-live="polite" hidden></p>
                @endif
            </div>
            @if($photos->count() > 1)
            <ul class="iz-vd-gallery__thumbs" aria-label="{{ __('vehicles.detail.gallery.thumbs') }}">
                @foreach($photos as $i => $photo)
                <li><a href="#iz-vd-foto-{{ $i + 1 }}" class="iz-vd-gallery__thumb" data-vd-thumb="{{ $i }}" @if($i === 0) aria-current="true" @endif>
                    <img src="{{ $photo->url() }}" alt="" width="160" height="120" loading="lazy" decoding="async">
                    <span class="iz-visually-hidden">{{ __('vehicles.detail.gallery.show', ['n' => $i + 1]) }}</span></a></li>
                @endforeach
            </ul>
            @endif
            @endif
            @if($facts)
            <dl class="iz-vd-facts">
                @foreach($facts as $key => $value)
                <div class="iz-vd-facts__item"><dt>{{ __($f.$key) }}</dt><dd>{{ $value }}</dd></div>
                @endforeach
            </dl>
            @endif
        </div>

        <div class="iz-vd-summary">
            <p class="iz-eyebrow">{{ __('import_deals.badge') }}</p>
            <h1 class="iz-vd-title">{{ $title }}</h1>

            @if($closed)
            <div class="iz-deal-closed">
                <p class="iz-deal-closed__title">{{ __('import_deals.detail.closed.title') }}</p>
                <p>{{ __('import_deals.detail.closed.text') }}</p>
                <div class="iz-vd-actions"><x-iz.button :href="$ctaUrl" icon="arrow-right">{{ __('import_deals.detail.closed.cta') }}</x-iz.button></div>
            </div>
            @else
            @if($deal->turnkey_price)
            <div class="iz-deal-compare">
                <h2 class="iz-deal-compare__title">{{ __('import_deals.detail.prices.title') }}</h2>
                <p class="iz-deal-compare__row iz-deal-compare__row--main"><span>{{ __('import_deals.detail.prices.turnkey') }}</span><strong>{{ iz_money((float) $deal->turnkey_price) }}</strong></p>
                @if($showRef)<p class="iz-deal-compare__row"><span>{{ __('import_deals.detail.prices.reference') }}</span><strong>{{ iz_money((float) $deal->reference_price) }}</strong></p>@endif
                @if($deal->showSavings())
                <p class="iz-deal-compare__row iz-deal-compare__row--save"><span>{{ __('import_deals.detail.prices.savings') }}</span><strong>{{ iz_money((float) $deal->savings_amount) }}@if($showPct) ({{ iz_number((float) $deal->savings_percent, 1) }}%)@endif</strong></p>
                @endif
                @if($showRef)
                <p class="iz-deal-compare__foot">{{ $deal->reference_date ? __('import_deals.detail.prices.reference_note_date', ['date' => $deal->reference_date->translatedFormat('d/m/Y')]) : __('import_deals.detail.prices.reference_note') }}. {{ __('import_deals.detail.prices.reference_disclaimer') }}</p>
                @endif
            </div>
            @endif
            <div class="iz-vd-actions"><x-iz.button :href="$ctaUrl" icon="arrow-right">{{ __('import_deals.detail.cta') }}</x-iz.button></div>

            <div class="iz-vd-share" data-vd-share data-url="{{ $url }}" data-title="{{ $title }}" data-deal-share
                 data-token="{{ csrf_token() }}" data-channel="{{ $channel }}" data-deal-url="{{ route('frontend.import-deals.share', $deal->slug) }}">
                <p class="iz-vd-share__label">{{ __('import_deals.detail.share.title') }}</p>
                <ul class="iz-vd-share__list">
                    <li><button type="button" class="iz-btn iz-btn--secondary iz-vd-share__btn" data-vd-native hidden><x-iz.icon name="share" size="20" />{{ __('import_deals.detail.share.native') }}</button></li>
                    <li><a class="iz-btn iz-btn--secondary iz-vd-share__btn" href="https://wa.me/?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener"><x-iz.icon name="whatsapp" size="20" />{{ __('import_deals.detail.share.whatsapp') }}</a></li>
                    <li><button type="button" class="iz-btn iz-btn--secondary iz-vd-share__btn" data-vd-copy hidden><x-iz.icon name="link" size="20" />{{ __('import_deals.detail.share.copy') }}</button></li>
                </ul>
                <p class="iz-vd-share__status" role="status" data-vd-share-status data-copied="{{ __('import_deals.detail.share.copied') }}"></p>
            </div>
            @endif

        </div>
    </div>

    @if(! $closed)
    @if($deal->description)
    <div class="iz-deal-block"><h2 class="iz-vd-h2">{{ __('import_deals.detail.description') }}</h2><p>{!! nl2br(e($deal->description)) !!}</p></div>
    @endif
    @if($equipment || $highlights)
    <div class="iz-deal-block"><h2 class="iz-vd-h2">{{ __('import_deals.detail.equipment') }}</h2>
        <ul class="iz-vd-equipment__list">@foreach(array_merge($highlights, array_diff($equipment, $highlights)) as $item)<li><x-iz.icon name="check" size="18" class="iz-vd-equipment__icon" /><span>{{ $item }}</span></li>@endforeach</ul>
    </div>
    @endif
    @if($reasons)
    <div class="iz-deal-block"><h2 class="iz-vd-h2">{{ __('import_deals.detail.reasons.title') }}</h2>
        <ul class="iz-vd-equipment__list">@foreach($reasons as $r)<li><x-iz.icon name="check" size="18" class="iz-vd-equipment__icon" /><span>{{ $r }}</span></li>@endforeach</ul>
    </div>
    @endif
    @if($included && $deal->turnkey_price)
    <div class="iz-deal-block"><h2 class="iz-vd-h2">{{ __('import_deals.detail.included.title') }}</h2>
        <ul class="iz-vd-equipment__list">@foreach($included as $r)<li><x-iz.icon name="check" size="18" class="iz-vd-equipment__icon" /><span>{{ $r }}</span></li>@endforeach</ul>
    </div>
    @endif
    @if($deal->public_notes)
    <div class="iz-deal-block"><h2 class="iz-vd-h2">{{ __('import_deals.detail.notes') }}</h2><p>{!! nl2br(e($deal->public_notes)) !!}</p></div>
    @endif
    <div class="iz-deal-important"><strong>{{ __('import_deals.detail.important.title') }}.</strong> {{ __('import_deals.detail.important.text') }} {{ __('import_deals.detail.important.binding') }}</div>
    @endif
</x-iz.section>

@if($related->isNotEmpty())
<x-iz.section tone="soft" class="iz-vd-related">
    <x-iz.heading :title="__('import_deals.detail.related')" />
    <div class="iz-home-vehicles__grid">@foreach($related as $r)@include('frontend.import-deals._card', ['deal' => $r])@endforeach</div>
</x-iz.section>
@endif

@unless($closed)
<div class="iz-deal-sticky"><x-iz.button :href="$ctaUrl" icon="arrow-right">{{ __('import_deals.detail.sticky') }}</x-iz.button></div>
@endunless
@endsection

@push('scripts')
<script src="{{ asset('js/izzy-vehicle-detail.js') }}?v={{ @filemtime(public_path('js/izzy-vehicle-detail.js')) }}" defer></script>
<script src="{{ asset('js/izzy-import-deals.js') }}?v={{ @filemtime(public_path('js/izzy-import-deals.js')) }}" defer></script>
@endpush
