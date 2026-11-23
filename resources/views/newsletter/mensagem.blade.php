@extends('layouts.iz')

{{-- Mensagem da newsletter (NewsletterController@confirm/@unsubscribe: confirmação, link inválido). Página
     isolada como antes (chrome "bare": sem header, rodapé nem WhatsApp flutuante); mantém noindex. --}}
@section('chrome', 'bare')
@section('title', $titulo)
@section('robots', 'noindex')

@section('content')
<div class="iz-page-bare">
    @include('frontend.partials.iz.bare-brand')
    <div class="iz-page-bare__card">
        <h1 class="iz-h3">{{ $titulo }}</h1>
        <p class="iz-page-bare__text">{{ $mensagem }}</p>
        <p class="iz-page-bare__back"><a href="{{ url('/') }}">{{ __('pages.newsletter.back') }}</a></p>
    </div>
</div>
@endsection
