@extends('layouts.admin-v2')

@section('title', 'Formulários de Legalização')

@section('content')

@include('components.admin.page-header', [
    'breadcrumbs' => [
        ['icon' => 'bi bi-house-door', 'label' => 'Dashboard', 'href' => route('admin.v2.dashboard')],
        ['icon' => 'bi bi-file-earmark-check', 'label' => 'Formulários de Legalização', 'href' => ''],
    ],
    'title' => 'Formulários de Legalização',
    'subtitle' => 'Pedidos de legalização submetidos pelo site',
])

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
    <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

@include('components.admin.stats-cards', ['stats' => $stats])

@include('components.admin.filter-bar', [
    'filters' => [
        [
            'type' => 'text',
            'name' => 'search',
            'label' => 'Pesquisar',
            'placeholder' => 'Nome, email, telefone, marca, modelo, ref...',
            'value' => request('search'),
        ],
        [
            'type' => 'select',
            'name' => 'status',
            'label' => 'Estado',
            'value' => request('status'),
            'options' => ['' => 'Todos os estados'] + collect(\App\Models\LegalizationRequest::STATUS)->map(fn ($s) => $s['label'])->all(),
        ],
    ],
])

<div class="modern-card">
    <div class="modern-card-header">
        <h5 class="modern-card-title"><i class="bi bi-list-ul"></i> Lista de Pedidos</h5>
        <span class="badge bg-secondary rounded-pill">{{ $requests->total() }} total</span>
    </div>

    @forelse($requests as $r)
    @php $sl = $r->statusInfo(); @endphp
    @include('components.admin.item-card', [
        'image' => null,
        'initials' => strtoupper(mb_substr($r->brand, 0, 1).mb_substr($r->model, 0, 1)),
        'color' => '#92642D',
        'title' => $r->brand.' '.$r->model,
        'subtitle' => $r->name.' · '.$r->phone,
        'badges' => array_values(array_filter([
            ['text' => $sl['label'], 'color' => $sl['color']],
            ['text' => $r->reference, 'color' => 'secondary'],
            $r->servicePlanLabel() ? ['text' => $r->servicePlanLabel(), 'color' => 'warning text-dark'] : null,
            $r->isv_regime !== 'nao' ? ['text' => 'ISV: '.$r->regimeLabel(), 'color' => 'light text-dark'] : null,
        ])),
        'meta' => [
            ['icon' => 'bi-geo-alt', 'text' => $r->origin_country],
            ['icon' => 'bi-fuel-pump', 'text' => $r->fuelLabel()],
            ['icon' => 'bi-flag', 'text' => $r->in_portugal ? 'Já em Portugal' : 'Ainda no estrangeiro'],
            ['icon' => 'bi-paperclip', 'text' => count((array) $r->documents).' anexo(s)'],
            ['icon' => 'bi-clock', 'text' => $r->created_at->diffForHumans()],
        ],
        'actions' => [
            ['label' => 'Ver', 'href' => route('admin.v2.legalization-requests.show', $r), 'icon' => 'bi-eye', 'color' => 'primary'],
            [
                'label' => 'Eliminar',
                'href' => route('admin.v2.legalization-requests.destroy', $r),
                'icon' => 'bi-trash',
                'color' => 'danger',
                'method' => 'DELETE',
                'confirm' => 'Tem a certeza que quer eliminar este pedido?',
            ],
        ],
    ])
    @empty
    @include('components.admin.empty-state', [
        'icon' => 'bi-inbox',
        'title' => 'Ainda não existem pedidos de legalização',
        'message' => 'Os pedidos submetidos no site aparecem aqui automaticamente.',
    ])
    @endforelse
</div>

@include('components.admin.pagination-footer', ['items' => $requests, 'label' => 'pedidos'])

@endsection
