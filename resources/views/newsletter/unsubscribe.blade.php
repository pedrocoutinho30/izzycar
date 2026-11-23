@extends('layouts.iz')

{{-- Pedido de cancelamento da newsletter recebido (NewsletterController@unsubscribe). Página isolada como antes
     (chrome "bare"); volta ao site ao fim de 4 segundos (meta refresh e script, como antes). --}}
@section('chrome', 'bare')
@section('title', __('pages.newsletter.unsubscribe_title'))

@push('head')
<meta http-equiv="refresh" content="4;url={{ url('/') }}">
@endpush

@section('content')
<div class="iz-page-bare">
    @include('frontend.partials.iz.bare-brand')
    <div class="iz-page-bare__card">
        <h1 class="iz-h3">{{ __('pages.newsletter.unsubscribe_title') }}</h1>
        <p class="iz-page-bare__text">{{ __('pages.newsletter.unsubscribe_text') }}</p>
        <p class="iz-page-bare__note">{{ __('pages.newsletter.unsubscribe_redirect') }}</p>
    </div>
</div>
@endsection

@push('scripts')
<script>
    setTimeout(function () {
        window.location.href = "{{ url('/') }}";
    }, 4000);
</script>
@endpush
