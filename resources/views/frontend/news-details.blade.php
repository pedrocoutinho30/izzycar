@extends('layouts.iz')

{{-- Artigo público (/noticias/{slug}, spec §7): coluna de leitura única, sem barra lateral nem variantes.
     Dados do NewsController@getNewsPageBySlug (inalterado): $news (só publicados; rascunho = 404) e $recentNews
     (até 3, sem o artigo atual). O corpo, o subtítulo e o resumo passam pelo RichText::display (sanitizado, como antes);
     um <h1> do texto passa a <h2> (o único h1 é o título). SEO e JSON-LD (Article, BreadcrumbList) como na página anterior.
     Sem JS: partilha por links; com JS (public/js/izzy-news.js): botão "Copiar link". --}}
@php
    use Illuminate\Support\Str;

    $url = url()->current();
    $ldFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;

    // Datas: um artigo sem data de publicação não mostra data (e o JSON-LD usa o momento atual, como antes).
    $published = $news->published_at;
    $isoPublished = $published ? $published->toIso8601String() : now()->toIso8601String();
    $isoModified = $news->updated_at ? $news->updated_at->toIso8601String() : $isoPublished;

    $coverUrl = ! empty($news->cover_image) ? asset('storage/'.$news->cover_image) : null;
    $schemaImage = $coverUrl ?: asset('img/logo-simples.png');
    $metaDescription = $news->seo_description ?: trim(html_entity_decode(strip_tags((string) ($news->subtitle ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

    // <title> e twitter:title = seo_title ou "título | Izzycar" (compostos por x-iz.seo); og:title = seo_title ou título.
    $newsSeo = (object) [
        'title' => $news->seo_title ?: null,
        'og_title' => $news->seo_title ?: $news->title,
        'og_description' => $metaDescription,
    ];
    $pageTitle = $news->seo_title ?: $news->title;

    $articleLd = [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => (string) $news->title,
        'description' => strip_tags((string) ($news->seo_description ?: ($news->subtitle ?? ''))),
        'image' => ['@type' => 'ImageObject', 'url' => $schemaImage, 'width' => 1200, 'height' => 630],
        'datePublished' => $isoPublished,
        'dateModified' => $isoModified,
        'author' => ['@type' => 'Organization', 'name' => 'Izzycar', 'url' => 'https://izzycar.pt'],
        'publisher' => [
            '@type' => 'Organization', 'name' => 'Izzycar', 'url' => 'https://izzycar.pt',
            'logo' => ['@type' => 'ImageObject', 'url' => 'https://izzycar.pt/storage/settings/logo_redondo.png', 'width' => 192, 'height' => 192],
        ],
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
    ];
    $breadcrumbLd = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => __('news.seo.breadcrumb_home'), 'item' => 'https://izzycar.pt'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => __('news.seo.breadcrumb_list'), 'item' => 'https://izzycar.pt/noticias'],
            ['@type' => 'ListItem', 'position' => 3, 'name' => (string) $news->title, 'item' => $url],
        ],
    ];

    // O único <h1> da página é o título do artigo: um <h1> vindo do editor passa a <h2>.
    $rich = fn ($html) => new Illuminate\Support\HtmlString(preg_replace(
        ['#<h1(?=[\s>/])#i', '#</h1\s*>#i'],
        ['<h2', '</h2>'],
        \App\Support\RichText::display($html)
    ));
    $gallery = array_values(array_filter((array) ($news->gallery ?? [])));
@endphp

@section('seo')
<x-iz.seo :seo="$newsSeo" :title="$pageTitle" :description="$metaDescription ?: null" :canonical="$url" :image="$coverUrl" type="article" />
@if($news->seo_keywords)
<meta name="keywords" content="{{ $news->seo_keywords }}">
@endif
@endsection

@push('head')
<script type="application/ld+json">{!! json_encode($articleLd, $ldFlags) !!}</script>
<script type="application/ld+json">{!! json_encode($breadcrumbLd, $ldFlags) !!}</script>
@endpush

@section('content')
<x-iz.section width="narrow" class="iz-news-page" data-news-page>
    <div class="iz-news-top">
        <x-iz.breadcrumb class="iz-news-crumbs" :items="[
            ['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')],
            ['label' => __('news.list.breadcrumb'), 'url' => route('frontend.news')],
            ['label' => Str::limit($news->title, 50)],
        ]" />
    </div>

    <article class="iz-news-article">
        <header class="iz-news-article__head">
            <p class="iz-news-article__meta">
                @if($published)<time datetime="{{ $published->toDateString() }}">{{ iz_date($published, 'd MMMM y') }}</time> · @endif{{ trans_choice('news.card.read_time', $news->read_time, ['count' => $news->read_time]) }}
            </p>
            <h1 class="iz-h1 iz-news-article__title">{{ $news->title }}</h1>
            @if(! empty($news->subtitle))
            <div class="iz-lead iz-prose iz-news-article__subtitle">{{ $rich($news->subtitle) }}</div>
            @endif
        </header>

        @if($coverUrl)
        <figure class="iz-news-article__figure">
            <img src="{{ $coverUrl }}" alt="{{ $news->title }}" width="1200" height="630" loading="eager" fetchpriority="high" decoding="async">
        </figure>
        @endif

        <div class="iz-prose iz-news-article__body">{{ $rich($news->content) }}</div>

        @if(count($gallery) > 0)
        <section class="iz-news-gallery" aria-labelledby="iz-news-gallery-title">
            <h2 class="iz-news-gallery__title" id="iz-news-gallery-title">{{ __('news.article.gallery') }}</h2>
            <ul class="iz-news-gallery__grid">
                @foreach($gallery as $i => $img)
                <li>
                    <a href="{{ asset('storage/'.$img) }}" target="_blank" rel="noopener">
                        <img src="{{ asset('storage/'.$img) }}" alt="{{ __('news.article.gallery_alt', ['title' => $news->title, 'n' => $i + 1]) }}" width="400" height="300" loading="lazy" decoding="async">
                        <span class="iz-visually-hidden">{{ __('news.article.opens_new_tab') }}</span>
                    </a>
                </li>
                @endforeach
            </ul>
        </section>
        @endif

        @if(! empty($news->summary))
        <aside class="iz-news-summary" aria-labelledby="iz-news-summary-title">
            <h2 class="iz-news-summary__title" id="iz-news-summary-title">{{ __('news.article.summary') }}</h2>
            <div class="iz-prose">{{ $rich($news->summary) }}</div>
        </aside>
        @endif

        <div class="iz-news-share" data-news-share data-url="{{ $url }}">
            <p class="iz-news-share__label">{{ __('news.article.share') }}</p>
            <ul class="iz-news-share__list">
                <li><a class="iz-btn iz-btn--secondary iz-news-share__btn" href="https://wa.me/?text={{ rawurlencode($news->title.' — '.$url) }}" target="_blank" rel="noopener" aria-label="{{ __('news.article.share_whatsapp') }} {{ __('news.article.opens_new_tab') }}"><x-iz.icon name="whatsapp" size="20" />{{ __('footer.whatsapp') }}</a></li>
                <li><a class="iz-btn iz-btn--secondary iz-news-share__btn" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($url) }}" target="_blank" rel="noopener" aria-label="{{ __('news.article.share_facebook') }} {{ __('news.article.opens_new_tab') }}"><x-iz.icon name="facebook" size="20" />{{ __('footer.facebook') }}</a></li>
                <li><button type="button" class="iz-btn iz-btn--secondary iz-news-share__btn" data-news-copy hidden><x-iz.icon name="link" size="20" />{{ __('news.article.share_copy') }}</button></li>
            </ul>
            <p class="iz-news-share__status" role="status" data-news-share-status data-copied="{{ __('news.article.share_copied') }}"></p>
        </div>
    </article>

    <p class="iz-news-back"><x-iz.link-arrow :href="route('frontend.news')">{{ __('news.article.all') }}</x-iz.link-arrow></p>
</x-iz.section>

{{-- Viaturas disponíveis --}}
@if(isset($availableVehicles) && $availableVehicles->isNotEmpty())
<x-iz.section tone="soft" class="iz-home-vehicles iz-news-vehicles">
    <div class="iz-home-vehicles__head">
        <x-iz.heading :eyebrow="__('news.article.vehicles.eyebrow')" :title="__('news.article.vehicles.title')" />
        <x-iz.link-arrow :href="route('vehicles.list')">{{ __('news.article.vehicles.all') }}</x-iz.link-arrow>
    </div>
    <div class="iz-home-vehicles__grid">
        @foreach($availableVehicles as $vehicle)
        <div>@include('frontend.partials.iz.vehicle-card', ['vehicle' => $vehicle])</div>
        @endforeach
    </div>
</x-iz.section>
@endif

{{-- Serviços --}}
<x-iz.section class="iz-news-services">
    <x-iz.heading :eyebrow="__('news.article.services.eyebrow')" :title="__('news.article.services.title')" />
    <ul class="iz-news-services__grid">
        @foreach(['import' => ['frontend.import', 'route'], 'legalization' => ['frontend.legalization', 'file-check'], 'vehicles' => ['vehicles.list', 'car']] as $key => [$routeName, $icon])
        <li class="iz-news-services__card">
            <x-iz.icon :name="$icon" size="28" class="iz-news-services__icon" />
            <h3 class="iz-news-services__title">{{ __("home.services.items.$key.title") }}</h3>
            <p class="iz-news-services__text">{{ __("home.services.items.$key.text") }}</p>
            <x-iz.link-arrow :href="route($routeName)">{{ __("home.services.items.$key.link") }}</x-iz.link-arrow>
        </li>
        @endforeach
    </ul>
</x-iz.section>

@if(isset($recentNews) && $recentNews->isNotEmpty())
<x-iz.section tone="soft" class="iz-news-recent">
    <h2 class="iz-news-recent__title">{{ __('news.article.recent') }}</h2>
    <div class="iz-news-grid">
        @foreach($recentNews as $recent)
        @include('frontend.partials.iz.news-card', ['article' => $recent, 'heading' => 'h3'])
        @endforeach
    </div>
</x-iz.section>
@endif

<x-iz.cta-band :title="__('news.cta.title')" :text="__('news.cta.text')">
    <x-iz.button :href="route('frontend.cost-simulator')" icon="arrow-right">{{ __('news.cta.simulator') }}</x-iz.button>
    <x-iz.button :href="route('frontend.form-import')" variant="secondary">{{ __('news.cta.quote') }}</x-iz.button>
</x-iz.cta-band>
@endsection

@push('scripts')
<script src="{{ asset('js/izzy-news.js') }}?v={{ @filemtime(public_path('js/izzy-news.js')) }}" defer></script>
@endpush
