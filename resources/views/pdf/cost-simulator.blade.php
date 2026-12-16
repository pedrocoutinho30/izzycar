<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="utf-8">
<title>Simulação de custos de importação — Izzycar</title>
<style>
    @page { margin: 36px 40px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; line-height: 1.5; }
    h1 { font-size: 22px; margin: 14px 0 2px; }
    h2 { font-size: 13px; margin: 20px 0 6px; padding-bottom: 3px; border-bottom: 1px solid #e8e4dd; color: #92642D; }
    .muted { color: #5f5f5f; font-size: 10px; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 4px 6px; text-align: left; vertical-align: top; border-bottom: 1px solid #f0ede7; }
    th { width: 60%; font-weight: normal; color: #5f5f5f; }
    td.v { text-align: right; white-space: nowrap; }
    .sub th, .sub td { padding-left: 18px; font-size: 10px; }
    .total td, .total th { font-size: 14px; font-weight: bold; color: #92642D; border-top: 2px solid #92642D; border-bottom: 0; padding-top: 8px; }
    .note { margin-top: 18px; padding: 8px 10px; background: #faf8f5; border: 1px solid #e8e4dd; font-size: 10px; color: #5f5f5f; }
    .isv table { font-size: 9px; }
    .isv th, .isv td { width: auto; padding: 3px 5px; }
    .footer { margin-top: 24px; font-size: 10px; color: #5f5f5f; }
</style>
</head>
<body>
@php
    $eur = fn ($v) => number_format((float) $v, 2, ',', ' ')."\u{00A0}€";
@endphp
@if($logo)<img src="{{ $logo }}" alt="Izzycar" style="height: 34px;">@else<strong>Izzycar</strong>@endif
<h1>Simulação de custos de importação</h1>
<p class="muted">
    @if($vehicle !== '')<strong>{{ $vehicle }}</strong> · @endif
    Simulação de {{ $simulation->created_at->format('d/m/Y') }} · Ref. {{ $simulation->referencia() ?? $simulation->id }}
</p>

<h2>Viatura</h2>
<table>
    @if($vehicle !== '')<tr><th>Viatura</th><td class="v">{{ $vehicle }}</td></tr>@endif
    @foreach($vehicleRows as [$label, $value])
    <tr><th>{{ $label }}</th><td class="v">{{ $value }}</td></tr>
    @endforeach
</table>

<h2>Discriminação de custos</h2>
<table>
    <tr><th>Valor de aquisição da viatura</th><td class="v">{{ $eur($breakdown['car']) }}</td></tr>
    <tr><th>ISV estimado</th><td class="v">{{ $eur($breakdown['isv']) }}</td></tr>
    <tr><th>Serviços Izzycar e encargos</th><td class="v">{{ $eur($breakdown['services']) }}</td></tr>
    <tr class="total"><th>Custo total estimado (chave na mão)</th><td class="v">{{ $eur($breakdown['total']) }}</td></tr>
</table>

<p class="note">Os valores apresentados são estimativas e podem variar em função das características e da documentação efetiva da viatura. Para uma cotação vinculativa e personalizada, contacte a Izzycar.</p>

@if($isvTable)
<h2>Detalhe do cálculo do ISV</h2>
<div class="isv">{!! \App\Support\IsvTable::sanitize($isvTable) !!}</div>
@endif

<p class="footer">Izzycar — Importação de Automóveis · geral@izzycar.pt · izzycar.pt</p>
</body>
</html>
