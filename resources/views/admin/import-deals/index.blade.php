@extends('layouts.admin-v2')

@section('title', 'Oportunidades de Importação')

@section('content')
@include('components.admin.page-header', [
'breadcrumbs' => [
['icon' => 'bi bi-house-door', 'label' => 'Dashboard', 'href' => route('admin.v2.dashboard')],
['icon' => 'bi bi-globe-europe-africa', 'label' => 'Oportunidades de Importação', 'href' => ''],
],
'title' => 'Oportunidades de Importação',
'subtitle' => 'Viaturas identificadas no mercado europeu, com estimativa chave na mão. Análise e publicação manuais.',
])

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(! \App\Services\ImportDealPricing::enabled())
<div class="alert alert-warning">A funcionalidade está <strong>desativada</strong> nas Configurações (import_deals_enabled): as oportunidades não aparecem no site. Os dados estão preservados.</div>
@endif

<div class="row g-3 mb-4">
    @foreach([['Publicadas', $summary['published']], ['Ativas', $summary['active']], ['Visualizações', $summary['views']], ['Pedidos de cotação', $summary['requests']], ['Importações concretizadas', $summary['imports']]] as [$label, $value])
    <div class="col-6 col-lg"><div class="card h-100"><div class="card-body"><div class="text-muted small">{{ $label }}</div><div class="fs-3 fw-semibold">{{ number_format($value, 0, ',', '.') }}</div></div></div></div>
    @endforeach
</div>
@if($summary['best']->isNotEmpty() && $summary['best']->sum('requests') + $summary['views'] > 0)
<div class="card mb-4"><div class="card-header fw-semibold">Melhor desempenho</div><ul class="list-group list-group-flush">
    @foreach($summary['best'] as $b)
    <li class="list-group-item d-flex justify-content-between"><a href="{{ route('admin.import-deals.edit', $b['deal']) }}">{{ $b['deal']->displayTitle() }}</a><span class="text-muted">{{ $b['requests'] }} pedidos · {{ $b['deal']->views_count }} visualizações</span></li>
    @endforeach
</ul></div>
@endif

<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
    <form method="get" class="d-flex gap-2">
        <input name="q" class="form-control" placeholder="Pesquisar…" value="{{ request('q') }}">
        <select name="estado" class="form-select" onchange="this.form.submit()">
            <option value="">Todos os estados</option>
            @foreach($statuses as $k => $l)<option value="{{ $k }}" @selected($currentStatus === $k)>{{ $l }}</option>@endforeach
        </select>
    </form>
    <a href="{{ route('admin.import-deals.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nova oportunidade</a>
</div>

<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th></th><th>Viatura</th><th>Estado</th><th class="text-end">Chave na mão</th><th class="text-end">Poupança</th><th class="text-end">Vis.</th><th class="text-end">Pedidos</th><th></th></tr></thead>
    <tbody>
    @forelse($deals as $d)
    @php $st = $d->effectiveStatus(); @endphp
    <tr>
        <td style="width:70px">@if($d->coverPhoto())<img src="{{ $d->coverPhoto()->url() }}" alt="" style="width:60px;height:45px;object-fit:cover;border-radius:4px">@endif</td>
        <td><a href="{{ route('admin.import-deals.edit', $d) }}" class="fw-semibold">{{ $d->displayTitle() }}</a>@if($d->featured) <span class="badge bg-warning text-dark">Destaque</span>@endif<div class="text-muted small">{{ $d->origin_country }}</div></td>
        <td><span class="badge bg-{{ $st->color() }}">{{ $st->label() }}</span></td>
        <td class="text-end">{{ $d->turnkey_price ? number_format($d->turnkey_price, 0, ',', '.') . ' €' : '—' }}</td>
        <td class="text-end">@if($d->savings_amount !== null)<span class="{{ $d->savings_amount > 0 ? 'text-success' : 'text-danger' }}">{{ number_format($d->savings_amount, 0, ',', '.') }} €</span>@else — @endif</td>
        <td class="text-end">{{ $d->views_count }}</td>
        <td class="text-end">{{ $d->form_proposals_count }}</td>
        <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.import-deals.edit', $d) }}">Editar</a></td>
    </tr>
    @empty
    <tr><td colspan="8" class="text-center text-muted py-4">Ainda não há oportunidades.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
@endsection
