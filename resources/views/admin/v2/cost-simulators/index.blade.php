@extends('layouts.admin-v2')

@section('title', 'Clientes')

@section('content')

<!-- PAGE HEADER -->
@include('components.admin.page-header', [
'breadcrumbs' => [
['icon' => 'bi bi-house-door', 'label' => 'Dashboard', 'href' => route('admin.v2.dashboard')],
['icon' => 'bi bi-people', 'label' => 'Simulador de Custos', 'href' => ''],
],
'title' => 'Simulador de Custos',
'subtitle' => 'Gestão de todas as simulações de custos realizadas pelos clientes.',
'actionHref' => '',
'actionLabel' => ''
])
<!-- STATS CARDS -->
@include('components.admin.stats-cards', ['stats' => $stats])

<!-- FILTROS -->
@include('components.admin.filter-bar', [
'filters' => [
[
'type' => 'text',
'name' => 'search',
'label' => 'Pesquisar',
'placeholder' => 'Pesquisar por nome, email, telefone, viatura...',
'value' => request('search')
],
[
'type' => 'select',
'name' => 'estado',
'label' => 'Estado',
'options' => $estados,
'value' => request('estado')
],
[
'type' => 'select',
'name' => 'origem',
'label' => 'Origem',
'options' => $origens,
'value' => request('origem')
],
]
])

<!-- LISTA DE CLIENTES -->
<div class="modern-card">
    <div class="modern-card-header">
        <h5 class="modern-card-title">
            <i class="bi bi-list-ul"></i>
            Lista de Simulações
        </h5>
        <span class="badge bg-secondary rounded-pill">{{ $costSimulators->total() }} total</span>
    </div>

    @forelse($costSimulators as $costSimulator)
    @php

    $client = $costSimulator->client;//App\Models\Client::find($costSimulator->client_id);
    @endphp
    @include('components.admin.item-card', [
    'title' => trim($costSimulator->brand . ' ' . $costSimulator->model) ?: 'Simulação de custos',
    'subtitle' => $client ? $client->name : ($costSimulator->shared_email ?: 'Visitante não identificado'),
    'image' => null,
    'badges' => array_values(array_filter([
    ['text' => \App\Models\CostSimulator::estadoLabels()[$costSimulator->identificationState()], 'color' => ['lead' => 'success', 'email' => 'info', 'anonima' => 'secondary', 'legado' => 'dark'][$costSimulator->identificationState()], 'icon' => 'bi-person-badge'],
    $costSimulator->originLabel() ? ['text' => 'Origem: ' . $costSimulator->originLabel(), 'color' => 'secondary', 'icon' => 'bi-bullseye'] : null,
    [
    'text' => 'Custo do carro: ' . number_format($costSimulator->car_value, 2, ',', '.') . '€',
    'color' => 'primary',
    'icon' => 'bi-calculator'
    ],
     [
    'text' => 'ISV: ' . number_format($costSimulator->isv_cost, 2, ',', '.') . '€',
    'color' => 'warning',
    'icon' => 'bi-calculator'
    ],
    [
    'text' => 'Custo Total: ' . number_format($costSimulator->total_cost, 2, ',', '.') . '€',
    'color' => 'success',
    'icon' => 'bi-calculator'
    ],
    $client ? ['text' => 'Telemóvel: ' . $client->phone, 'color' => 'info', 'icon' => 'bi-telephone'] : null,
    $client || $costSimulator->shared_email ? ['text' => 'Email: ' . ($client->email ?? $costSimulator->shared_email), 'color' => 'danger', 'icon' => 'bi-envelope'] : null,
    ])),
    'meta' => [
    [
    'icon' => 'bi-phone',
    'text' => 'Criada em ' . $costSimulator->created_at->format('d/m/Y H:i') . ($costSimulator->referencia() ? ' · Ref. ' . $costSimulator->referencia() : '')
    ]
    ],
    'actions' => array_values(array_filter([
    [
    'href' => route('admin.v2.cost-simulators.show', $costSimulator->id),
    'icon' => 'bi-eye',
    'label' => 'Ver Detalhes',
    'color' => 'primary',
    ],
    $client ? [
    'href' => route($client->is_lead ? 'admin.v2.leads.show' : 'admin.v2.clients.show', $client->id),
    'icon' => 'bi-person',
    'label' => $client->is_lead ? 'Ver Lead' : 'Ver Cliente',
    'color' => 'info',
    ] : null,
    [
    'href' => route('admin.v2.cost-simulators.destroy', $costSimulator->id),
    'icon' => 'bi-trash',
    'label' => 'Eliminar',
    'color' => 'danger',
    'method' => 'delete',
    'confirm' => 'Tem a certeza que pretende eliminar esta simulação?'
    ]
    ]))
    ])


    @empty
    @include('components.admin.empty-state', [
    'icon' => 'bi-people',
    'title' => 'Nenhuma simulação encontrada',
    'description' => 'Ainda não existem simulações de custos registadas ou não há resultados para os filtros aplicados.',
    'actionUrl' => '',
    'actionText' => ''
    ])
    @endforelse
</div>
</div>

<!-- Pagination -->

@include('components.admin.pagination-footer', [
'items' => $costSimulators,
'label' => 'simulações'
])


<style>
    /* Animação de entrada para os cards */
    .content-grid>* {
        animation: fadeInUp 0.4s ease-out backwards;
    }

    .content-grid>*:nth-child(1) {
        animation-delay: 0.05s;
    }

    .content-grid>*:nth-child(2) {
        animation-delay: 0.1s;
    }

    .content-grid>*:nth-child(3) {
        animation-delay: 0.15s;
    }

    .content-grid>*:nth-child(4) {
        animation-delay: 0.2s;
    }

    .content-grid>*:nth-child(5) {
        animation-delay: 0.25s;
    }

    .content-grid>*:nth-child(6) {
        animation-delay: 0.3s;
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>
@endsection