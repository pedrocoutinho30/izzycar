@extends('layouts.iz')

{{-- Resultado da simulação de custos (spec §7). CostSimulatorController@result: os valores vêm do que ficou
     guardado em cost_simulators, por token (48 caracteres), sem pedir qualquer dado pessoal. Aqui o visitante
     pode descarregar o PDF, receber o resumo por email e, se quiser, pedir acompanhamento (só isso cria lead).
     Valores com 2 casas decimais e separadores PT (iz_number). Página com noindex: o endereço é privado. --}}
@php
    $t = 'simulator.result.';
    $c = 'simulator.contact.';
    $token = $simulation->token;
    $pageUrl = route('frontend.cost-simulator.result', $token);
    $eur = fn ($v) => iz_number((float) $v, 2)."\u{00A0}€";
    $isvValue = (float) $isv;

    // Eventos GA4 reais do servidor (avisos de uso único) e parâmetros sem dados pessoais.
    $events = array_values(array_filter([
        session('sim_completed') ? 'simulation_completed' : null,
        session('sim_email_requested') ? 'simulation_email_requested' : null,
        session('sim_lead_created') ? 'simulation_lead_created' : null,
    ]));
    $car = (float) $breakdown['car'];
    $band = $car < 10000 ? '<10k' : ($car < 20000 ? '10-20k' : ($car < 30000 ? '20-30k' : ($car < 50000 ? '30-50k' : '50k+')));
    $gaParams = ['combustivel' => (string) $simulation->fuel, 'faixa_valor' => $band];
    $contactErrors = $errors->hasAny(['contact_name', 'contact_email', 'contact_phone', 'situacao', 'prazo', 'observacoes', 'contact_consent']);
    $openContact = $contactErrors || request()->query('contacto') !== null;
@endphp

@section('seo')
<x-iz.seo :title="__('simulator.seo.result_title')" :canonical="$pageUrl" :noindex="true" />
@endsection

@section('content')
<x-iz.section tone="soft" class="iz-service__hero iz-import-form__hero">
    <x-iz.breadcrumb :items="[['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')], ['label' => __('simulator.breadcrumb'), 'url' => route('frontend.cost-simulator')], ['label' => __($t.'eyebrow')]]" class="iz-service__crumbs" />
    <x-iz.heading as="h1" :eyebrow="__($t.'eyebrow')" :title="$name ? __($t.'title_named', ['name' => $name]) : __($t.'title')" :subtitle="__($t.'subtitle')" class="iz-service__head" />
    @if($vehicle !== '')<p><strong>{{ $vehicle }}</strong></p>@endif
    <p class="iz-sim__hero-total">
        <span class="iz-sim__hero-total-label">{{ __($t.'total_hero') }}</span>
        <strong class="iz-sim__hero-total-value">{{ $eur($breakdown['total']) }}</strong>
    </p>
</x-iz.section>

<x-iz.section width="narrow" class="iz-sim iz-sim--result" data-sim-result data-sim-ref="{{ substr($token, 0, 12) }}" data-sim-params="{{ json_encode($gaParams) }}" data-sim-events="{{ json_encode($events) }}">
    @if(session('sim_email_sent'))
    <p class="iz-sim__notice" role="status">{{ __($t.'email.sent', ['email' => session('sim_email_sent')]) }}</p>
    @endif
    @if(session('sim_contact_sent'))
    <p class="iz-sim__notice" role="status"><strong>{{ __($t.'cta.done_title') }}.</strong> {{ __($t.'cta.done_text') }}</p>
    @endif
    @error('limite')
    <p class="iz-import-form__alert" role="alert">{{ $message }}</p>
    @enderror

    <x-iz.heading :title="__($t.'breakdown.title')" :subtitle="__($t.'breakdown.text')" />

    <dl class="iz-sim__costs">
        <div class="iz-sim__cost">
            <dt>{{ __($t.'car.name') }}<span>{{ __($t.'car.hint') }}</span></dt>
            <dd>{{ $eur($breakdown['car']) }}</dd>
        </div>
        <div class="iz-sim__cost">
            <dt>{{ __($t.'isv.name') }}<span>{{ __($t.'isv.hint') }}</span></dt>
            <dd>{{ $eur($breakdown['isv']) }}</dd>
        </div>
        <div class="iz-sim__cost">
            <dt>{{ __($t.'services.name') }}<span>{{ __($t.'services.hint') }}</span></dt>
            <dd>{{ $eur($breakdown['services']) }}</dd>
        </div>
        <div class="iz-sim__cost iz-sim__cost--total">
            <dt>{{ __($t.'total') }}</dt>
            <dd>{{ $eur($breakdown['total']) }}</dd>
        </div>
    </dl>

    <p class="iz-sim__disclaimer">{{ __($t.'disclaimer') }}</p>

    {{-- Fase 3: pedido de acompanhamento (opcional). <details> funciona sem JS. --}}
    @if($leadRequested)
    <section class="iz-sim__cta" aria-labelledby="sim-cta-title">
        <h2 class="iz-h3" id="sim-cta-title">{{ __($t.'cta.done_title') }}</h2>
        <p>{{ __($t.'cta.done_text') }}</p>
    </section>
    @else
    <details class="iz-sim__cta" id="pedido-contacto" @if($openContact) open @endif
             data-click-url="{{ route('frontend.cost-simulator.contact-click', $token) }}" data-csrf="{{ csrf_token() }}">
        <summary>
            <div class="iz-sim__cta-head">
                <h2 class="iz-h3">{{ __($t.'cta.title') }}</h2>
                <p>{{ __($t.'cta.text') }}</p>
            </div>
            <span class="iz-btn iz-btn--primary">{{ __($t.'cta.button') }}</span>
        </summary>

        <form action="{{ route('frontend.cost-simulator.contact', $token) }}" method="post" novalidate>
            @csrf
            @include('frontend.partials._honeypot')
            <h3 class="iz-h3">{{ __($c.'title') }}</h3>
            <p class="iz-sim__group-text">{{ __($c.'intro') }}</p>
            @if($contactErrors)
            <p class="iz-import-form__alert" role="alert">{{ __('forms.status.check_fields') }}</p>
            @endif
            <div class="iz-import-form__grid">
                <x-iz.field name="contact_name" :label="__($c.'fields.name')" required autocomplete="name" maxlength="255" />
                <x-iz.field name="contact_email" type="email" :label="__($c.'fields.email')" required autocomplete="email" maxlength="255" />
                <x-iz.field name="contact_phone" type="tel" :label="__($c.'fields.phone')" required autocomplete="tel" inputmode="tel" />
                <x-iz.field name="situacao" :label="__($c.'fields.situacao')">
                    <x-iz.select :placeholder="__($c.'select')" :options="$situacoes" required />
                </x-iz.field>
                <x-iz.field name="prazo" :label="__($c.'fields.prazo')">
                    <x-iz.select :placeholder="__($c.'select')" :options="$prazos" required />
                </x-iz.field>
            </div>
            <x-iz.field name="observacoes" type="textarea" :label="__($c.'fields.observacoes')" :optional="true" rows="3" maxlength="2000" />

            <div class="iz-import-form__consents">
                <x-iz.checkbox name="contact_consent" required>
                    {{ __($c.'consent') }}
                    <a href="{{ route('frontend.privacy') }}" target="_blank" rel="noopener">{{ __($c.'privacy_link') }}<span class="iz-visually-hidden"> {{ __($c.'new_tab') }}</span></a>
                </x-iz.checkbox>
                <x-iz.checkbox name="newsletter_consent">{{ __($c.'newsletter') }}</x-iz.checkbox>
            </div>
            <p style="margin-top: var(--iz-s-6)"><x-iz.button type="submit" icon="arrow-right">{{ __($c.'submit') }}</x-iz.button></p>
        </form>
    </details>
    @endif

    <div class="iz-sim__tools">
        <section class="iz-sim__tool" aria-labelledby="sim-pdf-title">
            <h2 class="iz-h3" id="sim-pdf-title">{{ __($t.'pdf.title') }}</h2>
            <p>{{ __($t.'pdf.text') }}</p>
            <x-iz.button :href="route('frontend.cost-simulator.pdf', $token)" icon="arrow-right" data-sim-track="simulation_pdf_download">{{ __($t.'pdf.button') }}</x-iz.button>
        </section>

        <section class="iz-sim__tool" aria-labelledby="sim-email-title">
            <h2 class="iz-h3" id="sim-email-title">{{ __($t.'email.title') }}</h2>
            <p>{{ __($t.'email.text') }}</p>
            <form action="{{ route('frontend.cost-simulator.email', $token) }}" method="post" novalidate>
                @csrf
                @include('frontend.partials._honeypot')
                <x-iz.field name="share_email" type="email" :label="__($t.'email.label')" required autocomplete="email" maxlength="255" />
                <p style="margin-top: var(--iz-s-4)"><x-iz.button type="submit">{{ __($t.'email.button') }}</x-iz.button></p>
            </form>
        </section>
    </div>

    @if(count($vehicleRows) > 0)
    <div style="margin-top: var(--iz-s-10)"></div>
    <x-iz.heading :title="__($t.'vehicle.title')" :subtitle="__($t.'vehicle.text')" />
    <dl class="iz-sim__vehicle">
        @if($vehicle !== '')
        <div><dt>{{ __('simulator.form.fields.brand') }} / {{ __('simulator.form.fields.model') }}</dt><dd>{{ $vehicle }}</dd></div>
        @endif
        @foreach($vehicleRows as [$label, $value])
        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
        @endforeach
    </dl>
    @endif


    @if($isvValue > 0)
    <section class="iz-sim__isv-wrap" aria-labelledby="sim-isv-title">
        <header class="iz-heading">
            <h2 class="iz-heading__title iz-h2" id="sim-isv-title">{{ __($t.'isv_detail.title') }}</h2>
            <p class="iz-heading__subtitle">{{ __($t.'isv_detail.text') }}</p>
        </header>
        <div class="iz-sim__isv" role="region" aria-labelledby="sim-isv-title" tabindex="0">
            {!! \App\Support\IsvTable::sanitize($tableIsv) !!}
        </div>
    </section>
    @endif

    <div class="iz-sim__actions">
        <x-iz.button :href="route('frontend.cost-simulator')" variant="secondary">{{ __($t.'new') }}</x-iz.button>
    </div>
</x-iz.section>
@endsection

@push('scripts')
<script src="{{ asset('js/izzy-sim-events.js') }}?v={{ @filemtime(public_path('js/izzy-sim-events.js')) }}" defer></script>
@endpush
