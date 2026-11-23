@extends('layouts.iz')

{{-- Cotação expirada (ProposalController@detail quando Proposal::isExpired(); controller inalterado).
     Texto igual ao da página antiga. Mantém noindex, nofollow (antes vinha num <meta> solto antes do doctype). --}}
@section('title', 'Cotação Expirada')
@section('robots', 'noindex, nofollow')

@section('content')
<div class="iz-page-expired">
    <x-iz.section tone="soft" class="iz-status__hero">
        <header class="iz-status__head">
            <p class="iz-eyebrow">Cotação Expirada</p>
            <h1 class="iz-h1 iz-status__title">Esta cotação já não está disponível</h1>
            <p class="iz-lead iz-status__sub">
                As cotações têm validade de <strong>15 dias</strong> a partir da data de emissão.
                A cotação
                @if($proposal->brand && $proposal->model)
                    para o <strong>{{ $proposal->brand }} {{ $proposal->model }}</strong>
                @endif
                foi criada a {{ $proposal->created_at->format('d/m/Y') }} e expirou a {{ $proposal->created_at->addDays(15)->format('d/m/Y') }}.
            </p>
        </header>
    </x-iz.section>

    <x-iz.section width="narrow">
        <div class="iz-page-card">
            <h2 class="iz-h3">O que posso fazer?</h2>
            <p class="iz-page-card__text">Pode pedir uma nova cotação actualizada ou entrar em contacto connosco directamente para esclarecimentos.</p>
            <div class="iz-actions iz-page-card__actions">
                <x-iz.button :href="route('frontend.form-import')" icon="arrow-right">Pedir nova cotação</x-iz.button>
                <a href="https://wa.me/351928459346?text=Olá%2C%20gostaria%20de%20pedir%20mais%20informações%20sobre%20uma%20cotação%20expirada."
                   class="iz-btn iz-btn--secondary" target="_blank" rel="noopener noreferrer">
                    <x-iz.icon name="whatsapp" size="20" />
                    Entrar em contacto
                </a>
            </div>
            <p class="iz-page-card__note">Tem dúvidas? Contacte-nos por email ou telefone e teremos todo o gosto em ajudar.</p>
        </div>
    </x-iz.section>
</div>
@endsection
