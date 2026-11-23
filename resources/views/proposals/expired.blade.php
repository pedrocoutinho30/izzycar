@extends('layouts.iz')

{{-- Cotação expirada (ProposalController@detail quando Proposal::isExpired(); controller inalterado).
     Texto igual ao da página antiga (em lang/pt/pages.php, expired.*). Mantém noindex, nofollow (antes vinha num <meta> solto antes do doctype). --}}
@section('title', __('pages.expired.title'))
@section('robots', 'noindex, nofollow')

@section('content')
<div class="iz-page-expired">
    <x-iz.section tone="soft" class="iz-status__hero">
        <header class="iz-status__head">
            <p class="iz-eyebrow">{{ __('pages.expired.title') }}</p>
            <h1 class="iz-h1 iz-status__title">{{ __('pages.expired.heading') }}</h1>
            <p class="iz-lead iz-status__sub">
                {!! __('pages.expired.validity') !!}
                {{ __('pages.expired.quote') }}
                @if($proposal->brand && $proposal->model)
                    {{ __('pages.expired.for') }} <strong>{{ $proposal->brand }} {{ $proposal->model }}</strong>
                @endif
                {{ __('pages.expired.dates', ['created' => $proposal->created_at->format('d/m/Y'), 'expired' => $proposal->created_at->addDays(15)->format('d/m/Y')]) }}
            </p>
        </header>
    </x-iz.section>

    <x-iz.section width="narrow">
        <div class="iz-page-card">
            <h2 class="iz-h3">{{ __('pages.expired.what_now') }}</h2>
            <p class="iz-page-card__text">{{ __('pages.expired.what_now_text') }}</p>
            <div class="iz-actions iz-page-card__actions">
                <x-iz.button :href="route('frontend.form-import')" icon="arrow-right">{{ __('pages.expired.new_quote') }}</x-iz.button>
                <a href="https://wa.me/351928459346?text={{ rawurlencode(__('pages.expired.whatsapp_text')) }}"
                   class="iz-btn iz-btn--secondary" target="_blank" rel="noopener noreferrer">
                    <x-iz.icon name="whatsapp" size="20" />
                    {{ __('pages.expired.contact') }}
                </a>
            </div>
            <p class="iz-page-card__note">{{ __('pages.expired.questions') }}</p>
        </div>
    </x-iz.section>
</div>
@endsection
