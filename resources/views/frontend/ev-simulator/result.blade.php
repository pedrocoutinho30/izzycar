@extends('layouts.iz')

{{-- Resultado de uma simulação (também usado como página partilhada). noindex. Os números são recalculados no servidor
     (POST calcular) e o JS só atualiza os elementos [data-bind]/[data-bar]/[data-show]. --}}
@php
    $r = 'ev_simulator.result.';
    $rating = $compat['rating'];
    $costs = $results['costs'];
    $roi = $results['roi'];
    $ctaUrl = route('frontend.ev-simulator.cta', $sim);
    $money = fn ($v, $d = 2) => $v === null ? '—' : iz_money((float) $v, 'EUR', $d);
    $oa = $answers['reason'];
    $statusIcon = ['favorable' => 'check', 'consider' => 'route', 'unfavorable' => 'close', 'confirm' => 'search'];
    $maxBar = max($costs['fuel_annual'] ?? 0, $costs['ev_annual'] ?? 0, 0.01);
    $mixSum = ($effective['mix']['home'] + $effective['mix']['work'] + $effective['mix']['public']);
    $val = fn ($k, $default = null) => $overrides[$k] ?? $default;
@endphp

@section('title', __('ev_simulator.seo.result_title'))
@section('meta_description', __('ev_simulator.seo.description'))
@section('robots', 'noindex, nofollow')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/ev-simulator.css') }}?v={{ @filemtime(public_path('css/ev-simulator.css')) }}">
@endpush

@section('content')
<x-iz.section tone="soft" class="iz-service__hero ev-hero">
    <p class="iz-eyebrow">{{ __($r.'eyebrow') }}</p>
    <p class="ev-rating-label">{{ __($r.'rating_label') }}</p>
    <h1 class="ev-rating ev-rating--{{ $rating }}">{{ __($r.'ratings.'.$rating) }}</h1>
    <p class="ev-lead">{{ __($first ? $r.'conclusion_first.'.$rating : $r.'conclusion.'.$rating) }}</p>
    <p class="ev-note-small">{{ __($r.'note_compat') }}</p>
    <x-iz.button :href="$ctaUrl" icon="arrow-right" class="ev-cta">{{ __($r.'cta') }}</x-iz.button>
</x-iz.section>

<x-iz.section class="ev ev-result">
    {{-- 5.4 Compatibilidade --}}
    <h2 class="iz-h3">{{ __($r.'compat_title') }}</h2>
    <div class="ev-cats">
        @foreach($compat['categories'] as $cat => $status)
        <article class="ev-cat ev-cat--{{ $status }}">
            <header><x-iz.icon :name="$statusIcon[$status]" size="20" /><h3>{{ __($r.'cats.'.$cat) }}</h3></header>
            <p class="ev-cat__status">{{ __($r.'status.'.$status) }}</p>
            <p>{{ __('ev_simulator.cat.'.$cat.'.'.$status) }}
                @if($cat === 'time' && $compat['charge_hours'] !== null)
                {{ __($r.'time_estimate', ['hours' => iz_number($compat['charge_hours'], 1), 'kw' => iz_number($compat['charge_power'], 1)]) }}
                @endif
            </p>
        </article>
        @endforeach
    </div>

    @if($first)
    {{-- 5.3 Primeiro carro: sem comparação com combustão --}}
    <h2 class="iz-h3">{{ __($r.'first_title') }}</h2>
    <p class="ev-kpi"><strong data-bind="costs.ev_100" data-format="num2">{{ iz_number($costs['ev_100'], 2) }}</strong> € / 100 km</p>
    <p class="ev-note-small">{{ __($r.'first_cost_note') }}</p>
    @else
    {{-- 5.2 Comparação de custos --}}
    <h2 class="iz-h3">{{ __($r.'costs_title') }}</h2>
    <div class="ev-kpis">
        <div><span>{{ __($r.'saving_month') }}</span><strong data-bind="costs.saving_monthly" data-format="eur">{{ $money($costs['saving_monthly']) }}</strong></div>
        <div><span>{{ __($r.'saving_year') }}</span><strong data-bind="costs.saving_annual" data-format="eur">{{ $money($costs['saving_annual']) }}</strong></div>
        <div><span>{{ __($r.'saving_5y') }}</span><strong data-bind="costs.saving_5y" data-format="eur">{{ $money($costs['saving_5y']) }}</strong></div>
        <div><span>{{ __($r.'reduction') }}</span><strong><span data-bind="costs.saving_pct_abs" data-format="pct">{{ $costs['saving_pct'] === null ? '—' : iz_number(abs($costs['saving_pct']), 0).' %' }}</span>
            <small data-show="flags.saving_negative=0">{{ __($r.'less') }}</small><small data-show="flags.saving_negative=1" @unless($results['flags']['saving_negative']) hidden @endunless>{{ __($r.'more') }}</small></strong></div>
    </div>
    <p class="ev-warn" data-show="flags.saving_negative=1" @unless($results['flags']['saving_negative']) hidden @endunless>{{ __($r.'extra_cost') }}</p>
    <div class="ev-bars">
        <div class="ev-bar"><span>{{ __($r.'current_car') }}</span>
            <div class="ev-bar__track"><i data-bar="costs.fuel_annual" style="width: {{ $costs['fuel_annual'] / $maxBar * 100 }}%"></i></div>
            <strong><span data-bind="costs.fuel_annual" data-format="eur">{{ $money($costs['fuel_annual']) }}</span> {{ __($r.'per_year') }}</strong>
            <small><span data-bind="costs.fuel_100" data-format="eur">{{ $money($costs['fuel_100']) }}</span> {{ __($r.'per_100') }}</small></div>
        <div class="ev-bar ev-bar--ev"><span>{{ __($r.'ev') }}</span>
            <div class="ev-bar__track"><i data-bar="costs.ev_annual" style="width: {{ $costs['ev_annual'] / $maxBar * 100 }}%"></i></div>
            <strong><span data-bind="costs.ev_annual" data-format="eur">{{ $money($costs['ev_annual']) }}</span> {{ __($r.'per_year') }}</strong>
            <small><span data-bind="costs.ev_100" data-format="eur">{{ $money($costs['ev_100']) }}</span> {{ __($r.'per_100') }}</small></div>
    </div>
    <p class="ev-note-small">{{ __($r.'costs_note') }}</p>
    @endif

    <p class="ev-budget-line"><span>{{ __($r.'budget') }}</span> <strong>{{ $money($effective['budget'], 0) }}</strong></p>

    <form method="post" action="{{ route('frontend.ev-simulator.pdf', $sim) }}" id="evCustom" data-ev-result
          data-recalc="{{ route('frontend.ev-simulator.recalculate', $sim) }}" data-share="{{ route('frontend.ev-simulator.share', $sim) }}"
          data-i18n="{{ json_encode(['copied' => __('ev_simulator.share.copied'), 'error' => __('ev_simulator.share.error'), 'title' => __('ev_simulator.share.text')], JSON_UNESCAPED_UNICODE) }}">
        @csrf

        @unless($first)
        {{-- 6. Retorno do investimento --}}
        <section class="ev-block" aria-labelledby="evRoi">
            <h2 class="iz-h3" id="evRoi">{{ __('ev_simulator.roi.title') }}</h2>
            <p>{{ __('ev_simulator.roi.text') }}</p>
            <div class="ev-grid">
                <label>{{ __('ev_simulator.roi.ev_price') }}<input class="iz-input" type="number" inputmode="decimal" min="0" step="any" name="ev_price" value="{{ $roi['ev_price'] }}"></label>
                <label>{{ __('ev_simulator.roi.alt_price_'.($oa === 'need' ? 'need' : 'considering')) }}<input class="iz-input" type="number" inputmode="decimal" min="0" step="any" name="alt_price" value="{{ $roi['alt_price'] }}"><small>{{ __('ev_simulator.roi.alt_hint') }}</small></label>
                <label>{{ __('ev_simulator.roi.charger_cost') }}<input class="iz-input" type="number" inputmode="decimal" min="0" step="any" name="charger_cost" value="{{ $effective['charger_cost'] }}"></label>
                <label>{{ __('ev_simulator.roi.maintenance_saving') }}<input class="iz-input" type="number" inputmode="decimal" min="0" step="any" name="maintenance_saving" value="{{ $effective['maintenance_saving'] }}"></label>
            </div>
            <div class="ev-kpis">
                <div><span>{{ __('ev_simulator.roi.additional') }}</span><strong data-bind="roi.additional" data-format="eur0">{{ $money($roi['additional'], 0) }}</strong></div>
                <div><span>{{ __('ev_simulator.roi.annual_total') }}</span><strong data-bind="roi.annual_total" data-format="eur">{{ $money($roi['annual_total']) }}</strong></div>
                <div><span>{{ __('ev_simulator.roi.five_years') }}</span><strong data-bind="roi.five_years" data-format="eur">{{ $money($roi['five_years']) }}</strong></div>
                <div><span>{{ __('ev_simulator.roi.payback') }}</span><strong data-bind="roi.payback_text" data-format="text">{{ $roi['payback_text'] }}</strong></div>
            </div>
            <p class="ev-lead-small" data-bind="roi.message" data-format="text" role="status">{{ $roi['message'] }}</p>
            <p class="ev-note-small">{{ __('ev_simulator.roi.limits') }}</p>
        </section>
        @endunless

        {{-- 7. Personalização --}}
        <details class="ev-block ev-details">
            <summary>{{ __('ev_simulator.custom.title') }}</summary>
            <p>{{ __('ev_simulator.custom.text') }}</p>
            <div class="ev-grid">
                @unless($first)
                <label>{{ __('ev_simulator.custom.annual_km') }}<input class="iz-input" type="number" min="0" step="any" name="annual_km" value="{{ $effective['annual_km'] }}"></label>
                <label>{{ __('ev_simulator.custom.fuel_consumption') }}<input class="iz-input" type="number" min="0" step="any" name="fuel_consumption" value="{{ $effective['fuel_consumption'] }}"></label>
                <label>{{ __('ev_simulator.custom.fuel_price') }}<input class="iz-input" type="number" min="0" step="any" name="fuel_price" value="{{ $effective['fuel_price'] }}"></label>
                @endunless
                <label>{{ __('ev_simulator.custom.ev_consumption') }}<input class="iz-input" type="number" min="0" step="any" name="ev_consumption" value="{{ $effective['ev_consumption'] }}"></label>
                @foreach(['home', 'work', 'public'] as $p)
                @continue(! $availability[$p])
                <label>{{ __('ev_simulator.custom.price_'.$p) }}<input class="iz-input" type="number" min="0" step="any" name="price_{{ $p }}" value="{{ $effective['prices'][$p] }}"></label>
                @endforeach
            </div>
            <fieldset class="ev-mix">
                <legend>{{ __('ev_simulator.custom.mix_title') }}</legend>
                <div class="ev-grid">
                    @foreach(['home', 'work', 'public'] as $p)
                    <label>{{ __('ev_simulator.custom.mix_'.$p) }}
                        <input class="iz-input" type="number" min="0" max="100" step="any" name="mix_{{ $p }}" value="{{ $effective['mix'][$p] }}" @disabled(! $availability[$p]) data-mix>
                    </label>
                    @endforeach
                </div>
                <p class="ev-error" role="alert" data-mix-error hidden></p>
            </fieldset>
        </details>

        {{-- 10/11 Partilha e PDF --}}
        <section class="ev-share">
            <h2 class="iz-h3">{{ __('ev_simulator.share.title') }}</h2>
            <div class="ev-actions">
                <button type="button" class="iz-btn iz-btn--secondary" data-share-copy>{{ __('ev_simulator.share.copy') }}</button>
                <button type="button" class="iz-btn iz-btn--secondary" data-share-native hidden>{{ __('ev_simulator.share.native') }}</button>
                <button type="submit" class="iz-btn iz-btn--secondary">{{ __('ev_simulator.share.pdf') }}</button>
            </div>
            <p class="ev-ok" role="status" data-share-status></p>
        </section>
    </form>

    <h2 class="iz-h3">{{ __($r.'recs_title') }}</h2>
    <ul class="ev-recs">
        @foreach($compat['recommendations'] as $key)
        <li>{{ __('ev_simulator.rec.'.$key) }}</li>
        @endforeach
        <li>{{ __($r.'rec_general') }}</li>
    </ul>

    <p class="ev-note-small"><strong>{{ __($r.'limits_title') }}.</strong> {{ __($r.'limits', ['date' => iz_date($pricesDate)]) }}</p>
</x-iz.section>

<x-iz.section tone="dark" class="ev-final">
    <p class="ev-lead">{{ __($r.'cta_text') }}</p>
    <x-iz.button :href="$ctaUrl" icon="arrow-right">{{ __($r.'cta') }}</x-iz.button>
    <p><a class="iz-link" href="{{ route('frontend.ev-simulator') }}">{{ __('ev_simulator.redo') }}</a></p>
</x-iz.section>

<div class="ev-sticky" data-ev-sticky><x-iz.button :href="$ctaUrl" icon="arrow-right">{{ __('ev_simulator.mobile_cta') }}</x-iz.button></div>
@endsection

@push('scripts')
<script src="{{ asset('js/ev-simulator.js') }}?v={{ @filemtime(public_path('js/ev-simulator.js')) }}" defer></script>
@endpush
