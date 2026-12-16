@extends('layouts.iz')

{{-- Homepage (spec §6): hero, serviços, como funciona, confiança, viaturas em destaque e CTA final.
     Dados do VehiclesController@index: $page (seo), $last_vehicles, $reviews (testemunhos publicados). --}}
@php
    $seo = $page->seo;
    $seoKeywords = trim(($seo->meta_keywords ?? '').', '.($seo->meta_secundary_keywords ?? ''), ', ');
    $homePhone = App\Models\Setting::cached()->where('label', 'phone')->first()?->value ?? '';
    $homeServices = ['import' => ['route' => 'frontend.import', 'icon' => 'route'], 'legalization' => ['route' => 'frontend.legalization', 'icon' => 'file-check'], 'vehicles' => ['route' => 'vehicles.list', 'icon' => 'car']];
    $heroSrcset = asset('img/hero-640.webp').' 640w, '.asset('img/hero-1024.webp').' 1024w';
    $heroSizes = '(min-width: 900px) 55vw, 100vw';
@endphp

@section('seo')
<x-iz.seo :seo="$seo" :canonical="($seo->canonical_url ?? null) ?: route('frontend.home')" />
@if($seoKeywords)
<meta name="keywords" content="{{ $seoKeywords }}">
@endif
@endsection

@section('header', 'overlay')

@push('head')
{{-- Imagem LCP pré-carregada com o mesmo srcset/sizes do <img> do hero --}}
<link rel="preload" as="image" type="image/webp" fetchpriority="high" imagesrcset="{{ $heroSrcset }}" imagesizes="{{ $heroSizes }}">
@endpush

@section('content')

{{-- 1. Hero --}}
<x-iz.section tone="dark" class="iz-home-hero">
    <div class="iz-home-hero__grid">
        <div class="iz-home-hero__copy">
            <p class="iz-eyebrow">{{ __('home.hero.eyebrow') }}</p>
            <h1 class="iz-h1 iz-home-hero__title">{{ __('home.hero.title') }}</h1>
            <p class="iz-lead iz-home-hero__lead">{{ __('home.hero.subtitle') }}</p>
            <div class="iz-actions iz-home-hero__actions">
                <x-iz.button :href="route('frontend.form-import')" icon="arrow-right">{{ __('home.hero.cta_primary') }}</x-iz.button>
                <x-iz.button href="#servicos" variant="ghost">{{ __('home.hero.cta_secondary') }}</x-iz.button>
            </div>
        </div>
        <div class="iz-home-hero__media">
            <img src="{{ asset('img/hero-1024.webp') }}" srcset="{{ $heroSrcset }}" sizes="{{ $heroSizes }}"
                 alt="{{ __('home.hero.image_alt') }}" width="1024" height="1536" loading="eager" fetchpriority="high" decoding="async">
        </div>
    </div>
</x-iz.section>

{{-- 2. Serviços --}}
<x-iz.section id="servicos" class="iz-home-services">
    <x-iz.heading :eyebrow="__('home.services.eyebrow')" :title="__('home.services.title')" class="iz-reveal" />
    <ul class="iz-home-services__list">
        @foreach($homeServices as $key => $service)
        <li class="iz-home-services__item iz-reveal">
            <x-iz.icon :name="$service['icon']" size="28" class="iz-home-services__icon" />
            <h3 class="iz-home-services__title">{{ __("home.services.items.$key.title") }}</h3>
            <p class="iz-home-services__text">{{ __("home.services.items.$key.text") }}</p>
            <x-iz.link-arrow :href="route($service['route'])" class="iz-home-services__link">{{ __("home.services.items.$key.link") }}</x-iz.link-arrow>
        </li>
        @endforeach
    </ul>
</x-iz.section>

{{-- 3. Como funciona --}}
<x-iz.section tone="soft">
    <x-iz.heading :eyebrow="__('home.steps.eyebrow')" :title="__('home.steps.title')" class="iz-reveal" />
    <ol class="iz-step-list">
        @foreach(range(1, 4) as $n)
        <x-iz.step :n="$n" :title="__('home.steps.items.'.$n.'.title')" :text="__('home.steps.items.'.$n.'.text')" class="iz-reveal" />
        @endforeach
    </ol>
</x-iz.section>

{{-- 4. Confiança e transparência --}}
<x-iz.section class="iz-home-trust">
    <div class="iz-home-trust__grid">
        <x-iz.heading :eyebrow="__('home.trust.eyebrow')" :title="__('home.trust.title')" class="iz-reveal" />
        <ul class="iz-home-trust__list">
            @foreach(range(1, 3) as $n)
            <li class="iz-home-trust__item iz-reveal">
                <x-iz.icon name="check" size="24" class="iz-home-trust__icon" />
                <div>
                    <h3 class="iz-home-trust__title">{{ __("home.trust.items.$n.title") }}</h3>
                    <p class="iz-home-trust__text">{{ __("home.trust.items.$n.text") }}</p>
                </div>
            </li>
            @endforeach
        </ul>
    </div>
</x-iz.section>

{{-- 4b. Testemunhos (só publicados; texto original, apenas encurtado). Média visível (só avaliações com nota); sem JSON-LD de avaliações (auto-promoção). --}}
@php
    $ratedReviews = ($reviews ?? collect())->filter(fn ($r) => (float) $r->rating > 0);
    $avgRating = $ratedReviews->isNotEmpty() ? (float) $ratedReviews->avg('rating') : null;
    $homeReviews = ($reviews ?? collect())->filter(fn ($r) => filled(trim((string) $r->comment)))->take(9);
    $reviewUrl = config('services.google.review_url');
    $reviewUrl = App\Support\SafeUrl::isHttp($reviewUrl) ? trim($reviewUrl) : null;
@endphp
@if($homeReviews->isNotEmpty())
<x-iz.section tone="soft" class="iz-home-testimonials">
    <div class="iz-home-testimonials__head iz-reveal">
        <div class="iz-home-testimonials__title">
            <x-iz.heading :eyebrow="__('home.testimonials.eyebrow')" :title="__('home.testimonials.title')" />
            @if($avgRating !== null)
            @php $avgStars = max(0, min(5, (int) round($avgRating))); @endphp
            <p class="iz-home-testimonials__avg">
                <span class="iz-stars" role="img" aria-label="{{ __('home.testimonials.average_label', ['rating' => App\Support\ReviewText::score($avgRating)]) }}">
                    @for($i = 1; $i <= 5; $i++)<x-iz.icon name="star" size="18" @class(['iz-stars__star', 'is-on' => $i <= $avgStars]) />@endfor
                </span>
                <strong aria-hidden="true">{{ App\Support\ReviewText::score(round($avgRating, 1)) }}/5</strong>
                <span class="iz-home-testimonials__avg-text">{{ __('home.testimonials.average') }}</span>
            </p>
            @endif
        </div>
        @if($reviewUrl)
        <x-iz.link-arrow :href="$reviewUrl" target="_blank" rel="noopener noreferrer">{{ __('home.testimonials.leave_review') }}<span class="iz-visually-hidden">{{ __('home.testimonials.new_tab') }}</span></x-iz.link-arrow>
        @endif
    </div>
    <x-iz.carousel :label="__('home.testimonials.title')" class="iz-carousel--quotes">
        <ul class="iz-carousel__track iz-quotes" data-carousel-track tabindex="0">
            @foreach($homeReviews as $review)
            @include('frontend.partials.iz.testimonial', ['review' => $review])
            @endforeach
        </ul>
    </x-iz.carousel>
</x-iz.section>
@endif

{{-- 5. Viaturas em destaque (só com stock publicado) --}}
@if($last_vehicles->isNotEmpty())
<x-iz.section tone="soft" class="iz-home-vehicles">
    <div class="iz-home-vehicles__head iz-reveal">
        <x-iz.heading :eyebrow="__('home.vehicles.eyebrow')" :title="__('home.vehicles.title')" />
        <x-iz.link-arrow :href="route('vehicles.list')">{{ __('home.vehicles.all') }}</x-iz.link-arrow>
    </div>
    <div class="iz-home-vehicles__grid">
        @foreach($last_vehicles as $vehicle)
        <div class="iz-reveal">@include('frontend.partials.iz.vehicle-card', ['vehicle' => $vehicle])</div>
        @endforeach
    </div>
</x-iz.section>
@endif

{{-- 6. CTA final --}}
<x-iz.cta-band :title="__('home.cta.title')" :text="__('home.cta.text')" class="iz-home-cta">
    <x-iz.button :href="route('frontend.form-import')" icon="arrow-right">{{ __('home.cta.primary') }}</x-iz.button>
    @php $homeWa = preg_replace('/\D+/', '', (string) $homePhone); @endphp
    @if($homeWa !== '')
    <x-iz.button :href="'https://wa.me/'.$homeWa.'?text='.rawurlencode(__('site.whatsapp.message'))" variant="secondary" target="_blank" rel="noopener">
        <x-iz.icon name="whatsapp" size="20" />{{ __('home.cta.whatsapp') }}
    </x-iz.button>
    @endif
</x-iz.cta-band>

@endsection
{{-- Oportunidades de Importação (esconde-se sem oportunidades ativas ou com a opção desligada) --}}
@php $homeDeals = App\Services\ImportDealPricing::homeDeals(); @endphp
@if($homeDeals->isNotEmpty())
<x-iz.section class="iz-home-deals">
    <div class="iz-home-vehicles__head iz-reveal">
        <x-iz.heading :title="__('import_deals.home.title')" :subtitle="__('import_deals.home.text')" />
        <x-iz.link-arrow :href="route('frontend.import-deals.index')">{{ __('import_deals.home.all') }}</x-iz.link-arrow>
    </div>
    <div class="iz-home-vehicles__grid">
        @foreach($homeDeals as $deal)
        <div class="iz-reveal">@include('frontend.import-deals._card', ['deal' => $deal])</div>
        @endforeach
    </div>
</x-iz.section>
@push('head')<link rel="stylesheet" href="{{ asset('css/izzy-import-deals.css') }}?v={{ @filemtime(public_path('css/izzy-import-deals.css')) }}">@endpush
@endif

