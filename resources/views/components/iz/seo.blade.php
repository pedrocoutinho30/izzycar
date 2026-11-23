@props(['title' => null, 'description' => null, 'canonical' => null, 'image' => null, 'noindex' => false, 'seo' => null, 'type' => 'website'])
@php
    use App\Support\Locale;

    $loc = Locale::current();
    $title = $title ?? ($seo->title ?? null);
    $fullTitle = ($title ? $title.' | ' : '').__('seo.title_suffix');
    $description = $description ?? ($seo->meta_description ?? __('seo.default_description'));
    $image = $image ?? ($seo->og_image ?? $seo->meta_image ?? null);
    $canonical = $canonical ?? ($seo->canonical_url ?? null);

    // Caminho sem host nem prefixo de idioma, base dos URLs alternativos.
    $rawPath = $canonical ? (parse_url($canonical, PHP_URL_PATH) ?: '/') : '/'.ltrim(request()->path(), '/');
    $basePath = preg_replace('#^/('.implode('|', array_map('preg_quote', Locale::enabled())).')(?=/|$)#', '', $rawPath) ?: '/';
    $canonicalUrl = $canonical && preg_match('#^https?://#', $canonical) ? $canonical : locale_url($basePath, $loc);
    $imageUrl = $image ? (preg_match('#^https?://#', $image) ? $image : url($image)) : null;
    $regional = config("locales.available.$loc.regional", 'pt_PT');
    // Campos sociais próprios do registo SEO (quando existem) têm prioridade, como no partial antigo.
    $ogTitle = ($seo->og_title ?? null) ?: ($title ?? __('seo.site_name'));
    $ogDescription = ($seo->og_description ?? null) ?: $description;
    $twTitle = ($seo->twitter_title ?? null) ?: ($title ?? __('seo.site_name'));
    $twDescription = ($seo->twitter_description ?? null) ?: $description;
@endphp
<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $description }}">
@if($noindex)
<meta name="robots" content="noindex, nofollow">
@endif
<link rel="canonical" href="{{ $canonicalUrl }}">
@if(Locale::isMultilingual())
@foreach(Locale::enabled() as $l)
<link rel="alternate" hreflang="{{ $l }}" href="{{ locale_url($basePath, $l) }}">
@endforeach
<link rel="alternate" hreflang="x-default" href="{{ locale_url($basePath, Locale::defaultLocale()) }}">
@endif
<meta property="og:title" content="{{ $ogTitle }}">
<meta property="og:description" content="{{ $ogDescription }}">
<meta property="og:url" content="{{ $canonicalUrl }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:site_name" content="{{ __('seo.site_name') }}">
<meta property="og:locale" content="{{ $regional }}">
@if($imageUrl)
<meta property="og:image" content="{{ $imageUrl }}">
@endif
<meta name="twitter:card" content="{{ $imageUrl ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $twTitle }}">
<meta name="twitter:description" content="{{ $twDescription }}">
@if($imageUrl)
<meta name="twitter:image" content="{{ $imageUrl }}">
@endif
