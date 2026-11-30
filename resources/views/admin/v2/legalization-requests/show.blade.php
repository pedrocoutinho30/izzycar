@extends('layouts.admin-v2')

@section('title', 'Pedido '.$pedido->reference)

@section('content')

@php
    $sl = $pedido->statusInfo();
    $resposta = fn ($v) => \App\Models\LegalizationRequest::RESPOSTAS[$v] ?? $v;
    $vehicleFields = [
        ['Marca', $pedido->brand],
        ['Modelo', $pedido->model],
        ['Primeira matrícula', $pedido->first_registration_date->format('d/m/Y')],
        ['País de origem', $pedido->origin_country],
        ['Combustível', $pedido->fuelLabel()],
    ];
    $situationFields = [
        ['Já está em Portugal', $pedido->in_portugal ? 'Sim' : 'Não'],
        ['Data de entrada', $pedido->entry_date?->format('d/m/Y') ?? '—'],
        ['Possui COC', $resposta($pedido->has_coc)],
        ['Inspeção para matrícula', $resposta($pedido->inspection_done)],
        ['Regime especial de ISV', $pedido->regimeLabel()],
        ['Modalidade de serviço', $pedido->servicePlanLabel() ?? '—'],
    ];
@endphp

@include('components.admin.page-header', [
    'breadcrumbs' => [
        ['icon' => 'bi bi-house-door', 'label' => 'Dashboard', 'href' => route('admin.v2.dashboard')],
        ['icon' => 'bi bi-file-earmark-check', 'label' => 'Formulários de Legalização', 'href' => route('admin.v2.legalization-requests.index')],
        ['icon' => 'bi bi-file-text', 'label' => $pedido->reference, 'href' => ''],
    ],
    'title' => $pedido->brand.' '.$pedido->model,
    'subtitle' => $pedido->reference.' · Submetido '.$pedido->created_at->format('d/m/Y H:i'),
])

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
    <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

<div class="row g-4">
    <div class="col-lg-8">
        @foreach([['Dados do Veículo', 'bi-car-front', $vehicleFields], ['Situação do Processo', 'bi-clipboard-check', $situationFields]] as [$cardTitle, $cardIcon, $fields])
        <div class="modern-card mb-4">
            <div class="modern-card-header">
                <h5 class="modern-card-title"><i class="bi {{ $cardIcon }}"></i> {{ $cardTitle }}</h5>
            </div>
            <div class="modern-card-body">
                <div class="row g-3">
                    @foreach($fields as [$label, $value])
                    <div class="col-sm-6 col-md-4">
                        <div class="text-muted small text-uppercase fw-semibold" style="letter-spacing:.04em;font-size:.7rem;">{{ $label }}</div>
                        <div class="fw-600 mt-1">{{ $value }}</div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endforeach

        <div class="modern-card mb-4">
            <div class="modern-card-header">
                <h5 class="modern-card-title"><i class="bi bi-chat-left-text"></i> Observações do Cliente</h5>
            </div>
            <div class="modern-card-body">
                @if(filled($pedido->message))
                <div class="bg-light rounded p-3 small" style="white-space:pre-wrap;line-height:1.7">{{ $pedido->message }}</div>
                @else
                <p class="text-muted small mb-0">Sem observações.</p>
                @endif
            </div>
        </div>

        <div class="modern-card mb-4">
            <div class="modern-card-header">
                <h5 class="modern-card-title"><i class="bi bi-paperclip"></i> Documentação Anexada</h5>
                <span class="badge bg-secondary">{{ $documents->count() }}</span>
            </div>
            <div class="modern-card-body">
                @if($documents->isEmpty())
                <p class="text-muted small mb-0">O cliente não anexou documentos.</p>
                @else
                <div class="row g-2">
                    @foreach($documents as $doc)
                    <div class="col-6 col-md-4 col-lg-3">
                        <a href="{{ $doc['url'] }}" target="_blank" rel="noopener" class="text-decoration-none">
                            @if($doc['image'])
                            <img src="{{ $doc['url'] }}" class="img-fluid rounded" style="width:100%;height:120px;object-fit:cover;" alt="{{ $doc['name'] }}">
                            @else
                            <div class="bg-light rounded d-flex flex-column align-items-center justify-content-center p-3" style="height:120px;">
                                <i class="bi bi-file-earmark-pdf fs-2"></i>
                                <span class="small text-truncate w-100 text-center">{{ $doc['name'] }}</span>
                            </div>
                            @endif
                        </a>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="modern-card mb-4">
            <div class="modern-card-header">
                <h5 class="modern-card-title"><i class="bi bi-person"></i> Contacto</h5>
            </div>
            <div class="modern-card-body">
                <div class="d-flex flex-column gap-3">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold" style="font-size:.7rem;">Nome</div>
                        <div class="fw-600">{{ $pedido->name }}</div>
                    </div>
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold" style="font-size:.7rem;">Telefone</div>
                        <a href="tel:{{ $pedido->phone }}" class="fw-600 text-decoration-none">{{ $pedido->phone }}</a>
                    </div>
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold" style="font-size:.7rem;">Email</div>
                        <a href="mailto:{{ $pedido->email }}" class="fw-600 text-decoration-none small">{{ $pedido->email }}</a>
                    </div>
                </div>
                <div class="d-flex gap-2 mt-4">
                    <a href="tel:{{ $pedido->phone }}" class="btn btn-sm btn-success flex-grow-1"><i class="bi bi-telephone me-1"></i> Ligar</a>
                    <a href="mailto:{{ $pedido->email }}" class="btn btn-sm btn-primary flex-grow-1"><i class="bi bi-envelope me-1"></i> Email</a>
                </div>
                @if($pedido->client)
                @canroute('admin.v2.leads.show')
                <a href="{{ route('admin.v2.leads.show', $pedido->client) }}" class="btn btn-sm btn-outline-secondary w-100 mt-2">
                    <i class="bi bi-funnel me-1"></i> Abrir lead / cliente
                </a>
                @endcanroute
                @endif
            </div>
        </div>

        <div class="modern-card mb-4">
            <div class="modern-card-header">
                <h5 class="modern-card-title"><i class="bi bi-tag"></i> Estado</h5>
                <span class="badge bg-{{ $sl['color'] }}">{{ $sl['label'] }}</span>
            </div>
            <div class="modern-card-body">
                <form action="{{ route('admin.v2.legalization-requests.update-status', $pedido) }}" method="POST">
                    @csrf @method('PATCH')
                    <select name="status" class="form-select form-select-sm mb-3">
                        @foreach(\App\Models\LegalizationRequest::STATUS as $key => $s)
                        <option value="{{ $key }}" @selected($pedido->status === $key)>{{ $s['label'] }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary w-100">Atualizar estado</button>
                </form>
            </div>
        </div>

        <div class="modern-card mb-4">
            <div class="modern-card-header">
                <h5 class="modern-card-title"><i class="bi bi-journal-text"></i> Notas Internas</h5>
            </div>
            <div class="modern-card-body">
                <form action="{{ route('admin.v2.legalization-requests.update-notes', $pedido) }}" method="POST">
                    @csrf @method('PATCH')
                    <textarea name="notes" class="form-control form-control-sm mb-3" rows="5" placeholder="Notas internas sobre este pedido...">{{ $pedido->notes }}</textarea>
                    <button type="submit" class="btn btn-sm btn-secondary w-100">Guardar notas</button>
                </form>
            </div>
        </div>

        <div class="modern-card border-danger">
            <div class="modern-card-body">
                <form action="{{ route('admin.v2.legalization-requests.destroy', $pedido) }}" method="POST" onsubmit="return confirm('Tem a certeza que quer eliminar este pedido?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger w-100"><i class="bi bi-trash me-1"></i> Eliminar pedido</button>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
