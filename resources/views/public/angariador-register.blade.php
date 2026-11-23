@extends('layouts.iz')

{{-- Candidatura a angariador (AngariadorRegistrationController@create/store, inalterado). Mesmo formulário da
     página antiga: POST multipart para public.angariador.register.store, @csrf, honeypot, os mesmos nomes de
     campos, required e accept. A página antiga era isolada (sem header/rodapé do site); passa a ter o layout
     do site, porque faz parte do percurso público /seja-angariador → candidatura. --}}
@section('title', 'Candidatura a Angariador - Izzycar')

@section('content')
<x-iz.section tone="soft" class="iz-service__hero">
    <header class="iz-service__head">
        <p class="iz-eyebrow">Programa de Angariadores</p>
        <h1 class="iz-h1 iz-service__title">Candidatura a Angariador</h1>
        <p class="iz-lead iz-service__lead">Junte-se ao programa de angariadores Izzycar</p>
    </header>
</x-iz.section>

<x-iz.section width="narrow" class="iz-page-register">
    @if(session('success'))
    <p class="iz-page-alert iz-page-alert--ok" role="status">{{ session('success') }}</p>
    @endif

    @if ($errors->any())
    <div class="iz-page-alert iz-page-alert--error" role="alert">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form method="POST" action="{{ route('public.angariador.register.store') }}" enctype="multipart/form-data" class="iz-page-form">
        @csrf
        @include('frontend.partials._honeypot')

        <p class="iz-page-form__note">{{ __('forms.required_note') }}</p>

        <div class="iz-page-form__grid">
            <x-iz.field name="name" label="Nome" required autofocus autocomplete="given-name" />
            <x-iz.field name="last_name" label="Apelido" required autocomplete="family-name" />
            <x-iz.field name="email" type="email" label="Email" required autocomplete="email" />
            <x-iz.field name="phone" type="tel" label="Telemóvel" placeholder="9XX XXX XXX" required autocomplete="tel" />
        </div>

        <x-iz.field name="location" label="Localização" placeholder="ex: Porto" optional />

        <div class="iz-page-form__grid">
            <x-iz.field name="nif" label="NIF" optional />
            <x-iz.field name="iban" label="IBAN" placeholder="PT50..." optional />
        </div>

        <fieldset class="iz-page-form__group">
            <legend class="iz-field__label">Documento de identificação</legend>
            <p class="iz-field__hint">
                Cartão de cidadão, passaporte ou carta de condução. JPG, PNG ou PDF, até 5 MB cada.
                Usamos o documento apenas para confirmar a sua identidade; fica guardado de forma privada e só a administração o consulta.
            </p>
            <div class="iz-page-form__grid">
                <x-iz.field name="documento_frente" type="file" label="Frente" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required />
                <x-iz.field name="documento_verso" type="file" label="Verso" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required />
            </div>
        </fieldset>

        <x-iz.field name="message" label="Mensagem" optional>
            <x-iz.input type="textarea" rows="3" placeholder="Fale-nos um pouco sobre si e porque quer ser angariador Izzycar" />
        </x-iz.field>

        <x-iz.button type="submit" icon="arrow-right">Enviar Candidatura</x-iz.button>
    </form>

    <p class="iz-page-form__foot">
        Ainda não sabe como funciona? <a href="{{ route('public.angariador.landing') }}">Conheça o programa de angariadores</a>
    </p>
</x-iz.section>
@endsection
