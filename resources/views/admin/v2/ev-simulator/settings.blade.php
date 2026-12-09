@extends('layouts.admin-v2')

@section('title', 'Simulador elétrico — valores de referência')

@php
    $in = fn ($name, $value, $step = '0.01') => '<input type="number" step="'.$step.'" min="0" class="form-control" name="'.$name.'" value="'.e(old(str_replace(['[', ']'], ['.', ''], $name), $value)).'" required>';
    $opts = __('ev_simulator.opts');
@endphp

@section('content')
@include('components.admin.page-header', [
    'breadcrumbs' => [
        ['icon' => 'bi bi-house-door', 'label' => 'Dashboard', 'href' => route('admin.v2.dashboard')],
        ['icon' => 'bi bi-lightning-charge', 'label' => 'Simulador Elétrico', 'href' => route('admin.v2.ev-simulator.index')],
        ['icon' => '', 'label' => 'Valores de referência'],
    ],
    'title' => 'Valores de referência',
    'subtitle' => 'Última atualização: '.($updatedAt ? $updatedAt->format('d/m/Y H:i') : 'valores iniciais (nunca alterados)').'. Cada simulação guarda os valores usados no momento: alterar aqui não muda simulações já feitas.',
])

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<form method="post" action="{{ route('admin.v2.ev-simulator.settings.update') }}">
    @csrf @method('PUT')

    <div class="modern-card mb-3"><div class="modern-card-header"><h5 class="modern-card-title">Preços</h5></div><div class="modern-card-body row g-3">
        <div class="col-6 col-md-3"><label class="form-label">Gasóleo (€/L)</label>{!! $in('fuel_prices[diesel]', $s['fuel_prices']['diesel']) !!}</div>
        <div class="col-6 col-md-3"><label class="form-label">Gasolina (€/L)</label>{!! $in('fuel_prices[petrol]', $s['fuel_prices']['petrol']) !!}</div>
        <div class="col-6 col-md-2"><label class="form-label">Casa (€/kWh)</label>{!! $in('electricity[home]', $s['electricity']['home']) !!}</div>
        <div class="col-6 col-md-2"><label class="form-label">Trabalho (€/kWh)</label>{!! $in('electricity[work]', $s['electricity']['work']) !!}</div>
        <div class="col-6 col-md-2"><label class="form-label">Público (€/kWh)</label>{!! $in('electricity[public]', $s['electricity']['public']) !!}</div>
    </div></div>

    <div class="modern-card mb-3"><div class="modern-card-header"><h5 class="modern-card-title">Consumos elétricos (kWh/100 km, com perdas)</h5></div><div class="modern-card-body row g-3">
        @foreach($opts['segment'] as $k => $label)
        <div class="col-6 col-md-2"><label class="form-label">{{ $k === 'unknown' ? 'Desconhecido' : $label }}</label>{!! $in('consumption['.$k.']', $s['consumption'][$k], '0.1') !!}</div>
        @endforeach
    </div></div>

    <div class="modern-card mb-3"><div class="modern-card-header"><h5 class="modern-card-title">Outros valores</h5></div><div class="modern-card-body row g-3">
        <div class="col-6 col-md-3"><label class="form-label">Poupança anual em manutenção (€)</label>{!! $in('maintenance_saving', $s['maintenance_saving'], '1') !!}</div>
        <div class="col-6 col-md-3"><label class="form-label">Instalação de carregador (€)</label>{!! $in('charger_cost', $s['charger_cost'], '1') !!}</div>
        <div class="col-6 col-md-3"><label class="form-label">Potência em casa (kW)</label>{!! $in('power[home]', $s['power']['home'], '0.1') !!}</div>
        <div class="col-6 col-md-3"><label class="form-label">Potência no trabalho (kW)</label>{!! $in('power[work]', $s['power']['work'], '0.1') !!}</div>
    </div></div>

    <div class="modern-card mb-3"><div class="modern-card-header"><h5 class="modern-card-title">Valores representativos dos intervalos</h5></div><div class="modern-card-body row g-3">
        @foreach($opts['km_band'] as $k => $label)<div class="col-6 col-md-3"><label class="form-label">{{ $label }} (km/ano)</label>{!! $in('annual_km['.$k.']', $s['annual_km'][$k], '100') !!}</div>@endforeach
        @foreach(['up_30', '30_70', '70_150', 'gt150'] as $k)<div class="col-6 col-md-3"><label class="form-label">{{ $opts['daily_km'][$k] }} (km/dia)</label>{!! $in('daily_km['.$k.']', $s['daily_km'][$k], '1') !!}</div>@endforeach
        @foreach(['up_2h', '2_5h', 'overnight'] as $k)<div class="col-6 col-md-3"><label class="form-label">{{ $opts['time'][$k] }} (horas)</label>{!! $in('hours['.$k.']', $s['hours'][$k], '0.5') !!}</div>@endforeach
    </div></div>

    <div class="modern-card mb-3"><div class="modern-card-header"><h5 class="modern-card-title">Distribuição do carregamento por perfil (%, soma 100)</h5></div><div class="modern-card-body">
        @foreach(['home' => 'Só casa', 'home_work' => 'Casa e trabalho', 'work' => 'Só trabalho', 'public' => 'Só rede pública'] as $p => $pl)
        <div class="row g-2 mb-2 align-items-end"><div class="col-12 col-md-3"><strong>{{ $pl }}</strong></div>
            @foreach(['home' => 'Casa', 'work' => 'Trabalho', 'public' => 'Público'] as $w => $wl)
            <div class="col-4 col-md-3"><label class="form-label small">{{ $wl }}</label>{!! $in('mix['.$p.']['.$w.']', $s['mix'][$p][$w], '1') !!}</div>
            @endforeach
        </div>
        @endforeach
    </div></div>

    <div class="modern-card mb-3"><div class="modern-card-header"><h5 class="modern-card-title">Slider de orçamento (€)</h5></div><div class="modern-card-body row g-3">
        @foreach(['min' => 'Mínimo', 'max' => 'Máximo', 'step' => 'Incremento', 'default' => 'Valor inicial'] as $k => $l)
        <div class="col-6 col-md-3"><label class="form-label">{{ $l }}</label>{!! $in('budget['.$k.']', $s['budget'][$k], '1') !!}</div>
        @endforeach
    </div></div>

    <button class="btn btn-primary">Guardar</button>
</form>
@endsection
