@extends('layouts.iz')

{{-- /brevemente e página de manutenção (BlockInProduction com a definição maintenance_mode). Página isolada como
     antes (chrome "bare"). Mudanças: Google Analytics e Hotjar deixam de carregar sem consentimento (passam pelo
     aviso de cookies do layout); telefone e email vêm das definições (antes: +351 914 250 947 e
     "izzycarpt@gmail", sem domínio). Título e descrição iguais aos de antes. --}}
@section('chrome', 'bare')
@section('title', 'IzzyCar - Compre o seu carro com facilidade e segurança')
@section('meta_description', 'IzzyCar - Compre o seu carro com facilidade e segurança. Rápido, prático e seguro, sem complicações.')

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
        <h1 class="iz-h2">Brevemente disponível</h1>
        <p class="iz-page-bare__text">Estamos a trabalhar para melhorar a sua experiência</p>
        <p class="iz-page-bare__text">Em breve teremos novidades</p>

        @if($csTel || $csEmail)
        <h2 class="iz-eyebrow iz-page-soon__title">CONTACTOS</h2>
        <ul class="iz-page-soon__list">
            @if($csTel)<li><a href="tel:{{ $csTel }}"><x-iz.icon name="phone" size="20" />{{ $csPhone }}</a></li>@endif
            @if($csEmail)<li><a href="mailto:{{ $csEmail }}"><x-iz.icon name="mail" size="20" />{{ $csEmail }}</a></li>@endif
        </ul>
        @endif

        <ul class="iz-page-soon__list iz-page-soon__social" aria-label="{{ __('pages.coming_soon.social') }}">
            <li><a href="https://www.instagram.com/izzycarpt/" target="_blank" rel="noopener noreferrer">{{ __('pages.coming_soon.instagram') }}</a></li>
            <li><a href="https://www.facebook.com/profile.php?id=61572831810539" target="_blank" rel="noopener noreferrer">{{ __('pages.coming_soon.facebook') }}</a></li>
        </ul>

        <p class="iz-page-bare__note">© {{ date('Y') }} IzzyCar. Todos os direitos reservados.</p>
    </div>
</div>
@endsection
