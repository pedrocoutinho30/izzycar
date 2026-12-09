@extends('layouts.admin-v2')

@section('title', 'Simulador de Mobilidade Elétrica')

@section('content')
@include('components.admin.page-header', [
    'breadcrumbs' => [
        ['icon' => 'bi bi-house-door', 'label' => 'Dashboard', 'href' => route('admin.v2.dashboard')],
        ['icon' => 'bi bi-lightning-charge', 'label' => 'Simulador Elétrico'],
    ],
    'title' => 'Simulador de Mobilidade Elétrica',
    'subtitle' => 'Estatísticas das simulações concluídas no site.',
    'actionHref' => route('admin.v2.ev-simulator.settings.edit'),
    'actionLabel' => 'Valores de referência',
])

<form method="get" class="modern-card mb-3">
    <div class="modern-card-body row g-2 align-items-end">
        <div class="col-6 col-md-2"><label class="form-label">De</label><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control"></div>
        <div class="col-6 col-md-2"><label class="form-label">Até</label><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control"></div>
        <div class="col-6 col-md-3"><label class="form-label">Motivo</label>
            <select name="reason" class="form-select"><option value="">Todos</option>
                @foreach(__('ev_simulator.opts.reason') as $k => $l)<option value="{{ $k }}" @selected(($filters['reason'] ?? '') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><label class="form-label">Segmento</label>
            <select name="segment" class="form-select"><option value="">Todos</option>
                @foreach(__('ev_simulator.opts.segment') as $k => $l)<option value="{{ $k }}" @selected(($filters['segment'] ?? '') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><label class="form-label">Compatibilidade</label>
            <select name="rating" class="form-select"><option value="">Todas</option>
                @foreach(__('ev_simulator.result.ratings') as $k => $l)<option value="{{ $k }}" @selected(($filters['rating'] ?? '') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-6 col-md-1"><button class="btn btn-primary w-100">Filtrar</button></div>
    </div>
</form>

@include('components.admin.stats-cards', ['stats' => $stats])
<p class="text-muted small">Os cliques no CTA contam quem abriu o formulário de importação; não são pedidos submetidos.</p>

<div class="row g-3">
    @foreach($distributions as $title => $rows)
    @php $max = max(array_merge([1], array_values($rows))); @endphp
    <div class="col-12 col-lg-6">
        <div class="modern-card h-100">
            <div class="modern-card-header"><h5 class="modern-card-title">{{ $title }}</h5></div>
            <div class="modern-card-body">
                @forelse($rows as $label => $n)
                <div class="mb-2">
                    <div class="d-flex justify-content-between small"><span>{{ $label }}</span><strong>{{ $n }}</strong></div>
                    <div class="progress" style="height: 8px"><div class="progress-bar" style="width: {{ $n / $max * 100 }}%"></div></div>
                </div>
                @empty
                <p class="text-muted mb-0">Sem dados.</p>
                @endforelse
            </div>
        </div>
    </div>
    @endforeach
</div>
@endsection
