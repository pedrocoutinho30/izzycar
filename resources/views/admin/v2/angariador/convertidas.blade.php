@extends('layouts.admin-v2')

@section('title', 'Os Meus Processos')

@section('content')

@include('components.admin.page-header', [
    'breadcrumbs' => [
        ['icon' => 'bi bi-house-door', 'label' => 'Início', 'href' => route('admin.angariador.dashboard')],
        ['icon' => '', 'label' => 'Processos'],
    ],
    'title' => 'Processos',
    'subtitle' => 'Processos dos clientes associados a si e o estado de cada um',
])

<div class="modern-card">
    <div class="modern-card-header">
        <h5 class="modern-card-title"><i class="bi bi-check2-circle"></i> Processos</h5>
        <span class="badge bg-secondary rounded-pill">{{ $convertidas->count() }} total</span>
    </div>

    @forelse($convertidas as $cp)
    @php
        $cpStatus = $cp->status ?: 'Iniciada';
        $cpColor = $cp->isCancelled() ? 'danger' : ($cpStatus === 'Concluido' ? 'success' : 'info');
    @endphp
    <div class="lead-activity-item align-items-center">
        <div class="lad-icon" style="background:rgba(25,135,84,.1);color:#198754;"><i class="bi bi-check2-circle"></i></div>
        <div class="lad-body">
            <div class="lad-title"><x-admin.brand-logo :brand="$cp->brand" :size="24" class="me-1" />{{ trim(($cp->brand ?? '') . ' ' . ($cp->modelCar ?? '')) ?: 'Viatura por definir' }} <span class="text-muted fw-normal">· Processo #{{ $cp->id }}</span></div>
            @if($cp->client)<div class="lad-meta mb-0"><i class="bi bi-person"></i> {{ $cp->client->name }}</div>@endif
            <div class="lad-meta">
                Convertida em {{ $cp->created_at->format('d/m/Y') }}
            </div>
            <div class="lad-tags"><span class="lad-tag badge bg-{{ $cpColor }}">{{ $cp->isCancelled() ? 'Cancelada' : $cpStatus }}</span></div>
            @if($cp->isCancelled() && filled($cp->motivo_cancelamento))
            <div class="lad-meta mt-1 text-danger">Motivo: {{ $cp->motivo_cancelamento }}</div>
            @endif
        </div>
        <a href="{{ route('admin.angariador.convertidas.show', $cp->id) }}"
           class="btn btn-icon btn-primary-modern ms-auto flex-shrink-0" title="Ver processo">
            <i class="bi bi-arrow-up-right-square"></i>
        </a>
    </div>
    @empty
    @include('components.admin.empty-state', [
        'icon' => 'bi-check2-circle',
        'title' => 'Ainda sem processos',
        'message' => 'Quando um cliente associado a si aceitar uma cotação, o processo aparecerá aqui.',
    ])
    @endforelse
</div>

@endsection

@push('styles')
<style>
.lead-activity-item { display: flex; gap: 1rem; padding: 1rem 1.25rem; border-bottom: 1px solid var(--admin-border); }
.lead-activity-item:last-child { border-bottom: none; }
.lad-icon { width: 36px; height: 36px; flex-shrink: 0; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: .9rem; }
.lad-body { flex: 1; min-width: 0; }
.lad-title { font-weight: 600; font-size: .9rem; color: #111; }
.lad-meta { font-size: .75rem; color: #6c757d; margin: .15rem 0 .4rem; }
.lad-tags { display: flex; flex-wrap: wrap; gap: .35rem; }
</style>
@endpush
