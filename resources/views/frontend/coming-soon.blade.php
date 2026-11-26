@extends('layouts.iz')

{{-- /brevemente e página de manutenção (BlockInProduction com a definição maintenance_mode). Página isolada como
     antes (chrome "bare"). Mudanças: Google Analytics e Hotjar deixam de carregar sem consentimento (passam pelo
     aviso de cookies do layout); telefone e email vêm das definições (antes: +351 914 250 947 e
     "izzycarpt@gmail", sem domínio). Título e descrição vêm de lang/pt/seo.php (pages.frontend.coming-soon), seguindo a rota pedida. --}}
@section('chrome', 'bare')
@section('seo')
<x-iz.seo />
@endsection
@section('robots', 'index, follow')

@php
    $s = App\Models\Setting::cached();
    $csPhone = $s->where('label', 'phone')->first()?->value ?? '';
    $csEmail = $s->where('label', 'email')->first()?->value ?? '';
    $csTel = preg_replace('/[^\d+]/', '', (string) $csPhone);
@endphp

@section('content')
<div class="iz-page-bare iz-page-soon">
    @include('frontend.partials.iz.bare-brand')
    <div class="iz-page-bare__card">
        <h1 class="iz-h2">{{ __('pages.coming_soon.heading') }}</h1>
        <p class="iz-page-bare__text">{{ __('pages.coming_soon.text') }}</p>
        <p class="iz-page-bare__text">{{ __('pages.coming_soon.soon') }}</p>

        @if($csTel || $csEmail)
        <h2 class="iz-eyebrow iz-page-soon__title">{{ __('pages.coming_soon.contacts') }}</h2>
        <ul class="iz-page-soon__list">
            @if($csTel)<li><a href="tel:{{ $csTel }}"><x-iz.icon name="phone" size="20" />{{ $csPhone }}</a></li>@endif
            @if($csEmail)<li><a href="mailto:{{ $csEmail }}"><x-iz.icon name="mail" size="20" />{{ $csEmail }}</a></li>@endif
        </ul>
        @endif

        <ul class="iz-page-soon__list iz-page-soon__social" aria-label="{{ __('pages.coming_soon.social') }}">
            <li><a href="https://www.instagram.com/izzycarpt/" target="_blank" rel="noopener noreferrer">{{ __('pages.coming_soon.instagram') }}</a></li>
            <li><a href="https://www.facebook.com/profile.php?id=61572831810539" target="_blank" rel="noopener noreferrer">{{ __('pages.coming_soon.facebook') }}</a></li>
        </ul>

        <p class="iz-page-bare__note">© {{ date('Y') }} IzzyCar. {{ __('footer.rights') }}</p>
    </div>
</div>
@endsection
