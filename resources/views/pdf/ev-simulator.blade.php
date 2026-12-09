<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="utf-8">
<title>{{ __('ev_simulator.pdf.title') }}</title>
<style>
    @page { margin: 36px 40px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; line-height: 1.5; }
    h1 { font-size: 22px; margin: 14px 0 2px; }
    h2 { font-size: 13px; margin: 20px 0 6px; padding-bottom: 3px; border-bottom: 1px solid #e8e4dd; color: #92642D; }
    .muted { color: #5f5f5f; font-size: 10px; }
    .rating { font-size: 18px; font-weight: bold; color: #92642D; margin: 8px 0 2px; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 4px 6px; text-align: left; vertical-align: top; border-bottom: 1px solid #f0ede7; }
    th { width: 55%; font-weight: normal; color: #5f5f5f; }
    .kpi td { font-size: 13px; font-weight: bold; }
    .footer { margin-top: 24px; font-size: 10px; color: #5f5f5f; }
    a { color: #92642D; }
</style>
</head>
<body>
@php
    $r = 'ev_simulator.result.';
    $money = fn ($v, $d = 2) => $v === null ? '—' : iz_money((float) $v, 'EUR', $d);
    $costs = $results['costs'];
    $roi = $results['roi'];
    $rating = $compat['rating'];
    $opts = __('ev_simulator.opts');
    $A = $answers;
@endphp
@if($logo)<img src="{{ $logo }}" alt="Izzycar" style="height: 34px;">@else<strong>Izzycar</strong>@endif
<h1>{{ __('ev_simulator.pdf.title') }}</h1>
<p class="muted">{{ __('ev_simulator.pdf.date') }}: {{ iz_date($sim->created_at) }}</p>

<p class="rating">{{ __($r.'ratings.'.$rating) }}</p>
<p>{{ __($first ? $r.'conclusion_first.'.$rating : $r.'conclusion.'.$rating) }}</p>

<h2>{{ __('ev_simulator.pdf.answers') }}</h2>
<table>
    <tr><th>{{ __('ev_simulator.q.reason') }}</th><td>{{ $opts['reason'][$A['reason']] }}</td></tr>
    @unless($first)
    <tr><th>{{ __('ev_simulator.q.fuel') }}</th><td>{{ $opts['fuel'][$A['fuel']] }}</td></tr>
    <tr><th>{{ __('ev_simulator.q.km_band') }}</th><td>{{ $opts['km_band'][$A['km_band']] }}</td></tr>
    @endunless
    <tr><th>{{ __('ev_simulator.q.home') }}</th><td>{{ $opts['home'][$A['home']] }}@if(!empty($A['home_time'])) ({{ $opts['time'][$A['home_time']] }})@endif</td></tr>
    <tr><th>{{ __('ev_simulator.q.work') }}</th><td>{{ $opts['work'][$A['work']] }}@if(!empty($A['work_time'])) ({{ $opts['time'][$A['work_time']] }})@endif</td></tr>
    @if(!empty($A['public']))<tr><th>{{ __('ev_simulator.q.public') }}</th><td>{{ $opts['public'][$A['public']] }}</td></tr>@endif
    <tr><th>{{ __($first ? 'ev_simulator.q.daily_km_first' : 'ev_simulator.q.daily_km') }}</th><td>{{ $opts['daily_km'][$A['daily_km']] }}</td></tr>
    <tr><th>{{ __('ev_simulator.q.long_trips') }}</th><td>{{ $opts['long_trips'][$A['long_trips']] }}</td></tr>
    <tr><th>{{ __('ev_simulator.q.segment') }}</th><td>{{ $opts['segment'][$A['segment']] }}</td></tr>
    <tr><th>{{ __($r.'budget') }}</th><td>{{ $money($effective['budget'], 0) }}</td></tr>
</table>

<h2>{{ __($r.'compat_title') }}</h2>
<table>
@foreach($compat['categories'] as $cat => $status)
    <tr><th>{{ __($r.'cats.'.$cat) }}</th><td><strong>{{ __($r.'status.'.$status) }}</strong>. {{ __('ev_simulator.cat.'.$cat.'.'.$status) }}
        @if($cat === 'time' && $compat['charge_hours'] !== null) {{ __($r.'time_estimate', ['hours' => iz_number($compat['charge_hours'], 1), 'kw' => iz_number($compat['charge_power'], 1)]) }}@endif</td></tr>
@endforeach
</table>

@if($first)
<h2>{{ __($r.'first_title') }}</h2>
<p><strong>{{ __($r.'first_cost', ['value' => iz_number($costs['ev_100'], 2)]) }}</strong><br><span class="muted">{{ __($r.'first_cost_note') }}</span></p>
@else
<h2>{{ __($r.'costs_title') }}</h2>
<table class="kpi">
    <tr><th>{{ __($r.'saving_month') }}</th><td>{{ $money($costs['saving_monthly']) }}</td></tr>
    <tr><th>{{ __($r.'saving_year') }}</th><td>{{ $money($costs['saving_annual']) }}</td></tr>
    <tr><th>{{ __($r.'saving_5y') }}</th><td>{{ $money($costs['saving_5y']) }}</td></tr>
    <tr><th>{{ __($r.'reduction') }}</th><td>@if($costs['saving_pct'] === null) — @else {{ iz_number(abs($costs['saving_pct']), 0) }} % {{ __($r.($costs['saving_pct'] >= 0 ? 'less' : 'more')) }}@endif</td></tr>
</table>
@if($results['flags']['saving_negative'])<p>{{ __($r.'extra_cost') }}</p>@endif
<table>
    <tr><th>{{ __($r.'current_car') }}</th><td>{{ $money($costs['fuel_annual']) }} {{ __($r.'per_year') }} · {{ $money($costs['fuel_100']) }} {{ __($r.'per_100') }}</td></tr>
    <tr><th>{{ __($r.'ev') }}</th><td>{{ $money($costs['ev_annual']) }} {{ __($r.'per_year') }} · {{ $money($costs['ev_100']) }} {{ __($r.'per_100') }}</td></tr>
</table>
<p class="muted">{{ __($r.'costs_note') }}</p>

@if($roi['status'] !== 'incomplete')
<h2>{{ __('ev_simulator.roi.title') }}</h2>
<table>
    <tr><th>{{ __('ev_simulator.roi.ev_price') }}</th><td>{{ $money($roi['ev_price'], 0) }}</td></tr>
    <tr><th>{{ __('ev_simulator.roi.alt_price_'.($A['reason'] === 'need' ? 'need' : 'considering')) }}</th><td>{{ $money($roi['alt_price'], 0) }}</td></tr>
    <tr><th>{{ __('ev_simulator.roi.charger_cost') }}</th><td>{{ $money($roi['charger_cost'], 0) }}</td></tr>
    <tr><th>{{ __('ev_simulator.roi.additional') }}</th><td>{{ $money($roi['additional'], 0) }}</td></tr>
    <tr><th>{{ __('ev_simulator.roi.annual_total') }}</th><td>{{ $money($roi['annual_total']) }}</td></tr>
    <tr><th>{{ __('ev_simulator.roi.five_years') }}</th><td>{{ $money($roi['five_years']) }}</td></tr>
    <tr><th>{{ __('ev_simulator.roi.payback') }}</th><td>{{ $roi['payback_text'] }}</td></tr>
</table>
<p>{{ $roi['message'] }}</p>
<p class="muted">{{ __('ev_simulator.roi.limits') }}</p>
@endif
@endif

<h2>{{ __('ev_simulator.pdf.values') }}</h2>
<table>
    @unless($first)
    <tr><th>{{ __('ev_simulator.pdf.annual_km') }}</th><td>{{ iz_number($effective['annual_km']) }} km</td></tr>
    <tr><th>{{ __('ev_simulator.pdf.fuel_consumption') }}</th><td>{{ iz_number($effective['fuel_consumption'], 1) }} L/100 km</td></tr>
    <tr><th>{{ __('ev_simulator.pdf.fuel_price') }}</th><td>{{ iz_number($effective['fuel_price'], 2) }} €/L</td></tr>
    @endunless
    <tr><th>{{ __('ev_simulator.pdf.ev_consumption') }}</th><td>{{ iz_number($effective['ev_consumption'], 1) }} kWh/100 km</td></tr>
    <tr><th>{{ __('ev_simulator.pdf.prices') }}</th><td>{{ iz_number($effective['prices']['home'], 2) }} / {{ iz_number($effective['prices']['work'], 2) }} / {{ iz_number($effective['prices']['public'], 2) }} €/kWh</td></tr>
    <tr><th>{{ __('ev_simulator.pdf.mix') }}</th><td>{{ iz_number($effective['mix']['home']) }}% / {{ iz_number($effective['mix']['work']) }}% / {{ iz_number($effective['mix']['public']) }}%</td></tr>
    <tr><th>{{ __('ev_simulator.pdf.weighted') }}</th><td>{{ iz_number($costs['weighted_price'], 3) }} €/kWh</td></tr>
</table>

<h2>{{ __($r.'recs_title') }}</h2>
<ul>
@foreach($compat['recommendations'] as $key)<li>{{ __('ev_simulator.rec.'.$key) }}</li>@endforeach
<li>{{ __($r.'rec_general') }}</li>
</ul>
<p class="muted"><strong>{{ __($r.'limits_title') }}.</strong> {{ __($r.'limits', ['date' => iz_date($pricesDate)]) }}</p>

<p class="footer">
    {{ __('ev_simulator.pdf.link') }}: <a href="{{ route('frontend.ev-simulator.show', $sim) }}">{{ route('frontend.ev-simulator.show', $sim) }}</a><br>
    {{ __('ev_simulator.pdf.quote') }}: <a href="{{ route('frontend.ev-simulator.cta', $sim) }}">{{ route('frontend.ev-simulator.cta', $sim) }}</a><br>
    <a href="{{ url('/') }}">{{ __('ev_simulator.pdf.website') }}</a>
</p>
</body>
</html>
