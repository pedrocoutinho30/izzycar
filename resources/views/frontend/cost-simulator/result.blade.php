@extends('layouts.iz')

{{-- Resultado da simulação de custos (spec §7). CostSimulatorController@result (inalterado): os valores vêm do
     que ficou guardado em cost_simulators, por token. Sem noindex, como a página anterior (ver pedro-review.md, T11).
     Valores com 2 casas decimais e separadores PT (iz_number), como a tabela de detalhe do ISV, para que
     as parcelas e o total sejam lidos com os mesmos cêntimos. --}}
@php
    $t = 'simulator.result.';
    $pageUrl = route('frontend.cost-simulator.result', request()->route('token'));
    // Valores guardados em decimal(10,2) chegam como texto: converter e proteger contra nulos.
    $eur = fn ($v) => iz_number((float) $v, 2)."\u{00A0}€";
    $isvValue = (float) $isv;
@endphp

@section('seo')
<x-iz.seo :title="__('simulator.seo.result_title')" :description="__('simulator.seo.result_description')" :canonical="$pageUrl" />
@endsection

@section('content')
<x-iz.section tone="soft" class="iz-service__hero iz-import-form__hero">
    <x-iz.breadcrumb :items="[['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')], ['label' => __('simulator.breadcrumb'), 'url' => route('frontend.cost-simulator')], ['label' => __($t.'eyebrow')]]" class="iz-service__crumbs" />
    <x-iz.heading as="h1" :eyebrow="__($t.'eyebrow')" :title="__($t.'title', ['name' => $name])" :subtitle="__($t.'subtitle')" class="iz-service__head" />
    <p class="iz-sim__hero-total">
        <span class="iz-sim__hero-total-label">{{ __($t.'total_hero') }}</span>
        <strong class="iz-sim__hero-total-value">{{ $eur($custoTotal) }}</strong>
    </p>
</x-iz.section>

<x-iz.section width="narrow" class="iz-sim iz-sim--result">
    <x-iz.heading :title="__($t.'breakdown.title')" :subtitle="__($t.'breakdown.text')" />

    <dl class="iz-sim__costs">
        <div class="iz-sim__cost">
            <dt>{{ __($t.'car.name') }}<span>{{ __($t.'car.hint') }}</span></dt>
            <dd>{{ $eur($valorCarro) }}</dd>
        </div>
        <div class="iz-sim__cost">
            <dt>{{ __($t.'isv.name') }}<span>{{ __($t.'isv.hint') }}</span></dt>
            <dd>{{ $eur($isv) }}</dd>
        </div>
        <div class="iz-sim__cost">
            <dt>{{ __($t.'services.name') }}<span>{{ __($t.'services.hint') }}</span></dt>
            <dd>{{ $eur($servicos) }}</dd>
        </div>
        <div class="iz-sim__cost iz-sim__cost--total">
            <dt>{{ __($t.'total') }}</dt>
            <dd>{{ $eur($custoTotal) }}</dd>
        </div>
    </dl>

    <p class="iz-sim__disclaimer">{{ __($t.'disclaimer') }}</p>

    <div class="iz-sim__actions">
        <x-iz.button :href="route('frontend.form-import')" icon="arrow-right">{{ __($t.'import') }}</x-iz.button>
        <x-iz.button :href="route('frontend.cost-simulator')" variant="secondary">{{ __($t.'new') }}</x-iz.button>
    </div>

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
</x-iz.section>
@endsection
