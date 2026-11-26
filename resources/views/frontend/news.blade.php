@extends('layouts.iz')

{{-- Lista pública de notícias (/noticias, spec §7): uma só view responsiva, sem variantes desktop/mobile.
     Dados do NewsController@getNewsPage (inalterado): $news (publicadas, mais recentes primeiro; sem paginação) e $seo.
     SEO e JSON-LD (Blog, BreadcrumbList, ItemList dos 10 primeiros; App\Support\StructuredData) com o mesmo conteúdo da página anterior. --}}
@php
    $listUrl = route('frontend.news');
    $seoKeywords = trim(($seo->meta_keywords ?? '').', '.($seo->meta_secundary_keywords ?? ''), ', ');

    // Dados estruturados (App\Support\StructuredData): Blog, BreadcrumbList e ItemList dos 10 primeiros, como antes.
    $jsonLd = [
        App\Support\StructuredData::blog(__('news.seo.blog_name'), __('news.seo.blog_description')),
        App\Support\StructuredData::breadcrumb([
            ['name' => __('news.seo.breadcrumb_home'), 'url' => App\Support\StructuredData::SITE_URL],
            ['name' => __('news.seo.breadcrumb_list'), 'url' => App\Support\StructuredData::SITE_URL.'/noticias'],
        ]),
        App\Support\StructuredData::itemList(
            $news->take(10)->values()->map(fn ($a) => ['url' => route('frontend.news-details', $a->slug), 'name' => (string) $a->title]),
            ['name' => __('news.seo.item_list_name'), 'url' => App\Support\StructuredData::SITE_URL.'/noticias']
        ),
    ];
@endphp

@section('seo')
<x-iz.seo :seo="$seo" :canonical="($seo->canonical_url ?? null) ?: $listUrl" />
@if($seoKeywords !== '')
<meta name="keywords" content="{{ $seoKeywords }}">
@endif
@endsection

@push('head')
<x-iz.jsonld :data="$jsonLd" />
@endpush

@section('content')
<x-iz.section tone="soft" class="iz-news-hero">
    <x-iz.breadcrumb :items="[
        ['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')],
        ['label' => __('news.list.breadcrumb')],
    ]" />
    <header class="iz-news-head">
        <p class="iz-eyebrow">{{ __('news.list.eyebrow') }}</p>
        <h1 class="iz-h1">{{ __('news.list.title') }}</h1>
        <p class="iz-lead">{{ __('news.list.intro') }}</p>
    </header>
</x-iz.section>

<x-iz.section class="iz-news-list">
    @if($news->isEmpty())
    <p class="iz-news-empty">{{ __('news.list.empty') }}</p>
    @else
    <h2 class="iz-visually-hidden">{{ __('news.list.articles') }}</h2>
    <div class="iz-news-grid">
        @foreach($news as $article)
        @include('frontend.partials.iz.news-card', ['article' => $article, 'heading' => 'h3'])
        @endforeach
    </div>
    @endif
</x-iz.section>

<x-iz.cta-band :title="__('news.cta.title')" :text="__('news.cta.text')">
    <x-iz.button :href="route('frontend.cost-simulator')" icon="arrow-right">{{ __('news.cta.simulator') }}</x-iz.button>
</x-iz.cta-band>
@endsection
