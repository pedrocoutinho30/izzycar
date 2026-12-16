@extends('layouts.admin-v2')

@section('title', 'As Minhas Leads')

@section('content')

@include('components.admin.page-header', [
    'breadcrumbs' => [
        ['icon' => 'bi bi-house-door', 'label' => 'Início', 'href' => route('admin.angariador.dashboard')],
        ['icon' => '', 'label' => 'As Minhas Leads'],
    ],
    'title' => 'As Minhas Leads',
    'subtitle' => 'Pessoas que chegaram através do seu código de angariador',
])

<div class="modern-card">
    <div class="modern-card-header">
        <h5 class="modern-card-title"><i class="bi bi-people"></i> Leads</h5>
        <span class="badge bg-secondary rounded-pill">{{ $leads->count() }} total</span>
    </div>

    @forelse($leads as $lead)
    <div class="lead-card">
        <div class="lead-card__avatar">{{ mb_strtoupper(mb_substr($lead->name, 0, 1)) }}</div>
        <div class="lead-card__info">
            <div class="lead-card__name">{{ $lead->name }}</div>
            <div class="lead-card__meta">
                <span><i class="bi bi-clock"></i> Desde {{ $lead->created_at->format('d/m/Y') }}</span>
            </div>
        </div>
        <div class="lead-card__badges">
            @if($lead->processos_count > 0)
                <span class="badge bg-success">Processo iniciado</span>
            @elseif($lead->cotacoes_enviadas_count > 0)
                <span class="badge bg-info">Cotação enviada</span>
            @else
                <span class="badge bg-secondary">Cotação ainda não enviada</span>
            @endif
        </div>
    </div>
    @empty
    @include('components.admin.empty-state', [
        'icon' => 'bi-people',
        'title' => 'Ainda sem leads',
        'message' => 'Partilhe o seu link de angariador para começar a gerar leads.',
    ])
    @endforelse
</div>

@endsection

@push('styles')
<style>
.lead-card { display: flex; align-items: center; gap: 1rem; padding: 1rem 1.25rem; border-bottom: 1px solid var(--admin-border); }
.lead-card:last-child { border-bottom: none; }
.lead-card__avatar { width: 42px; height: 42px; flex-shrink: 0; border-radius: 50%; background: linear-gradient(135deg, var(--admin-primary), #990000); color: #fff; font-size: .95rem; font-weight: 700; display: flex; align-items: center; justify-content: center; }
.lead-card__info { flex: 1; min-width: 0; }
.lead-card__name { font-weight: 600; color: #111; font-size: .95rem; }
.lead-card__meta { display: flex; flex-wrap: wrap; gap: .75rem; font-size: .78rem; color: #6c757d; margin-top: .2rem; }
.lead-card__meta span { display: flex; align-items: center; gap: .3rem; }
.lead-card__badges { flex-shrink: 0; }
</style>
@endpush
