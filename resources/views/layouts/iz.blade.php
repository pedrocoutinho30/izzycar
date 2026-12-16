<!doctype html>
{{-- Layout novo do site público (design system iz). O layout antigo (frontend.partials.layout) foi removido na Task 15.
     Secções: title, meta_description, robots (ou seo, com <x-iz.seo>), header (solid|overlay), content.
     chrome (full|bare): "bare" tira header, menu móvel, rodapé e WhatsApp flutuante, para páginas que nunca
     os tiveram (p. ex. /brevemente, mensagens da newsletter); aviso de cookies e analytics mantêm-se.
     $no_footer = true (como no layout antigo) tira só o rodapé. O <body> leva data-layout="iz" (e data-chrome).
     Stacks: head, styles, scripts. --}}
@php
    $s = App\Models\Setting::cached();
    $iz_phone   = $s->where('label','phone')->first()?->value   ?? '';
    $iz_email   = $s->where('label','email')->first()?->value   ?? '';
    $iz_address = $s->where('label','address')->first()?->value ?? '';
    $iz_fb      = $s->where('label','facebook')->first()?->value ?? 'https://www.facebook.com/profile.php?id=61572831810539';
    $iz_ig      = $s->where('label','insta')->first()?->value   ?? 'https://www.instagram.com/izzycarpt/';

    $iz_locale = app()->getLocale();
    $iz_html_lang = str_replace('_', '-', config("locales.available.$iz_locale.regional") ?: $iz_locale);
    $iz_header = trim($__env->yieldContent('header', 'solid')) === 'overlay' ? 'overlay' : 'solid';
    $iz_bare = trim($__env->yieldContent('chrome', 'full')) === 'bare';
@endphp
<html lang="{{ $iz_html_lang }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#92642D">
    <meta name="format-detection" content="telephone=no">

    @hasSection('seo')
        @yield('seo')
        @hasSection('robots')
    <meta name="robots" content="@yield('robots')">
        @endif
    @else
    <title>@yield('title', __('seo.default_title'))</title>
    <meta name="description" content="@yield('meta_description', __('seo.default_description'))">
    <meta name="robots" content="@yield('robots', 'index, follow')">
    @endif
    <meta name="author" content="Izzycar">
    <meta name="google-site-verification" content="8ey-yAqrOmo1lTV1ZnDmJdyRs8KDw-XoE128jpKtys4">
    <meta property="fb:app_id" content="61572831810539">

    <link rel="preload" href="{{ asset('fonts/montserrat/montserrat-latin-700-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/izzy.css') }}?v={{ @filemtime(public_path('css/izzy.css')) }}">

    <link rel="icon" href="https://izzycar.pt/storage/settings/logo_redondo2.png" type="image/png" sizes="48x48">
    <link rel="icon" type="image/png" sizes="32x32" href="https://izzycar.pt/storage/settings/logo_redondo2.png">
    <link rel="icon" type="image/png" sizes="192x192" href="https://izzycar.pt/storage/settings/logo_redondo2.png">

    @include('frontend.partials.iz.jsonld')

    @stack('head')
    @stack('styles')
</head>
<body id="top" data-layout="iz" data-chrome="{{ $iz_bare ? 'bare' : 'full' }}">
    <a class="iz-skip-link" href="#conteudo">{{ __('site.a11y.skip') }}</a>

    @unless($iz_bare)
    @include('frontend.partials.iz.header', ['mode' => $iz_header])
    @include('frontend.partials.iz.mobile-menu')
    @endunless

    <main id="conteudo" tabindex="-1">
        @yield('content')
    </main>

    @if(!$iz_bare && (!isset($no_footer) || !$no_footer))
    @include('frontend.partials.iz.footer')
    @endif

    @unless($iz_bare)
    <x-iz.whatsapp-fab :number="$iz_phone" :message="__('site.whatsapp.message')" />
    @endunless

    @include('frontend.partials.iz.cookie-banner')
    @include('frontend.partials.iz.analytics')
    @include('frontend.partials.iz.referral')

    <script src="{{ asset('js/izzy.js') }}?v={{ @filemtime(public_path('js/izzy.js')) }}" defer></script>
    <script src="{{ asset('js/izzy-utm.js') }}?v={{ @filemtime(public_path('js/izzy-utm.js')) }}" defer></script>
    <script src="{{ asset('js/izzy-select.js') }}?v={{ @filemtime(public_path('js/izzy-select.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
