{{--
    ==================================================================
    PROPOSTAS - FORM (Criar/Editar) V2
    ==================================================================
    
    Formulário moderno e organizado para criar ou editar cotações
    
    FUNCIONALIDADES:
    - Secções colapsáveis
    - Validação client-side
    - Auto-save draft (futura)
    - Upload de imagens
    - Cálculo automático de custos
    
    @extends layouts.admin-v2
    ==================================================================
--}}

@extends('layouts.admin-v2')

@section('title', isset($proposal->id) ? 'Editar Cotação' : 'Nova Cotação')

@section('content')

<!-- Page Header -->
@php
$existAction = isset($proposal->id) ? 'Editar' : 'Criar';
// Mesmos parâmetros do backend (Configurações → Honorários): mínimo e % sobre o valor do carro.
$feeParams = app(\App\Services\ImportFeeCalculator::class)->params();
@endphp
<!-- Page Header -->
@include('components.admin.page-header', [
'breadcrumbs' => [
['icon' => 'bi bi-house-door', 'label' => 'Dashboard', 'href' => route('admin.v2.dashboard')],
['icon' => 'bi bi-file-earmark-text', 'label' => 'Cotações', 'href' => route('admin.v2.proposals.index')],
['icon' => '', 'label' => $existAction]
],
'title' => $existAction . ' Cotação',
'titleBrandLogo' => $proposal->brand ?? null,
'subtitle' => "",
'actionHref' => "",
'actionLabel' => ''
])

@if(isset($formProposal))
<div style="background:linear-gradient(135deg,#eff6ff,#dbeafe);border:1px solid #bfdbfe;border-left:4px solid #3b82f6;border-radius:12px;padding:1rem 1.25rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
    <i class="bi {{ isset($importOpportunity) ? 'bi-car-front-fill' : 'bi-envelope-fill' }}" style="font-size:1.3rem;color:#3b82f6;flex-shrink:0"></i>
    <div style="flex:1">
        @isset($importOpportunity)
        <strong style="display:block;font-size:0.9rem;color:#1e40af">Cotação a partir da oportunidade {{ $importOpportunity->title }} — pedido de {{ $formProposal->name }}</strong>
        <span style="font-size:0.8rem;color:#3b82f6">Os dados foram pré-preenchidos com o carro da oportunidade. Confirma e completa antes de guardar.</span>
        @if(!empty($catalogWarning))
        <span style="display:block;font-size:0.8rem;color:#b45309;margin-top:0.25rem"><i class="bi bi-exclamation-triangle"></i> {{ $catalogWarning }}</span>
        @endif
        @else
        <strong style="display:block;font-size:0.9rem;color:#1e40af">Cotação a partir do formulário de {{ $formProposal->name }}</strong>
        <span style="font-size:0.8rem;color:#3b82f6">Os dados foram pré-preenchidos com as preferências do pedido. Confirma e completa antes de guardar.</span>
        @endisset
    </div>
    <a href="{{ isset($importOpportunity) ? route('admin.v2.form-proposals.opportunities.show', [$formProposal->id, $importOpportunity->id]) : route('admin.v2.form-proposals.show', $formProposal->id) }}"
       style="font-size:0.8rem;font-weight:600;color:#3b82f6;text-decoration:none;padding:0.4rem 0.8rem;border:1.5px solid #3b82f6;border-radius:8px;white-space:nowrap">
        <i class="bi bi-arrow-left"></i> {{ isset($importOpportunity) ? 'Ver oportunidade' : 'Ver formulário' }}
    </a>
</div>
@endif

<!-- Formulário -->
<form
    action="{{ isset($proposal) && isset($proposal->id) ? route('admin.v2.proposals.update', $proposal->id) : route('admin.v2.proposals.store') }}"
    method="POST"
    enctype="multipart/form-data"
    id="proposalForm">
    @csrf
    @if(isset($proposal) && isset($proposal->id))
    @method('PUT')
    @endif

    @if(isset($formProposal))
    <input type="hidden" name="form_proposal_id" value="{{ $formProposal->id }}">
    @endif
    @isset($importOpportunity)
    <input type="hidden" name="import_opportunity_id" value="{{ $importOpportunity->id }}">
    @endisset

    <div class="row g-4">
        <!-- Coluna Principal (Esquerda) -->
        <div class="col-lg-8">

            {{-- SECÇÃO 1: Informações Básicas --}}
            <div class="modern-card">
                <div class="modern-card-header">
                    <h5 class="modern-card-title">
                        <i class="bi bi-info-circle"></i>
                        Informações Básicas
                    </h5>
                </div>

                <div class="row g-3">
                    <!-- Cliente -->
                    <div class="col-md-6">
                        <label for="client_id" class="form-label">
                            Cliente <span class="text-danger">*</span>
                        </label>
                        <select
                            name="client_id"
                            id="client_id"
                            class="@error('client_id') is-invalid @enderror"
                            required>
                            <option value="">Selecione um cliente ou lead...</option>
                            @if($clients->isNotEmpty())
                            <optgroup label="Clientes">
                                @foreach($clients as $c)
                                <option value="{{ $c->id }}"
                                    {{ (old('client_id', $proposal->client_id ?? '') == $c->id) ? 'selected' : '' }}>
                                    {{ $c->name }}{{ $c->email ? ' — ' . $c->email : '' }}
                                </option>
                                @endforeach
                            </optgroup>
                            @endif
                            @if($leads->isNotEmpty())
                            <optgroup label="Leads">
                                @foreach($leads as $l)
                                <option value="{{ $l->id }}"
                                    {{ (old('client_id', $proposal->client_id ?? '') == $l->id) ? 'selected' : '' }}>
                                    {{ $l->name }}{{ $l->email ? ' — ' . $l->email : '' }}
                                </option>
                                @endforeach
                            </optgroup>
                            @endif
                        </select>
                        @error('client_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Status -->
                    <div class="col-md-6">
                        <label for="status" class="form-label">Estado</label>
                        <select
                            name="status"
                            id="status"
                            class="form-select @error('status') is-invalid @enderror">
                            <option value="Pendente" {{ old('status', $proposal->status ?? 'Pendente') == 'Pendente' ? 'selected' : '' }}>Pendente</option>
                            <option value="Aprovada" {{ old('status', $proposal->status ?? '') == 'Aprovada' ? 'selected' : '' }}>Aprovada</option>
                            <option value="Reprovada" {{ old('status', $proposal->status ?? '') == 'Reprovada' ? 'selected' : '' }}>Reprovada</option>
                            <option value="Enviado" {{ old('status', $proposal->status ?? '') == 'Enviado' ? 'selected' : '' }}>Enviado</option>
                            <option value="Sem resposta" {{ old('status', $proposal->status ?? '') == 'Sem resposta' ? 'selected' : '' }}>Sem resposta</option>
                        </select>
                        @error('status')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- URL do Anúncio -->
                    <div class="col-12">
                        <label for="url" class="form-label">
                            <i class="bi bi-link-45deg"></i>
                            URL do Anúncio
                        </label>
                        <input
                            type="url"
                            name="url"
                            id="url"
                            class="form-control @error('url') is-invalid @enderror"
                            placeholder="https://exemplo.com/anuncio"
                            value="{{ old('url', $proposal->url ?? '') }}">
                        @error('url')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <button type="button" class="btn btn-outline-secondary mt-2" id="importListingBtn">
                            <i class="bi bi-magic"></i> Importar dados do anúncio
                        </button>
                        <div id="importListingResult" class="small mt-1"></div>
                    </div>
                </div>
            </div>

            {{-- SECÇÃO 2: Detalhes do Veículo --}}
            <div class="modern-card">
                <div class="modern-card-header">
                    <h5 class="modern-card-title">
                        <i class="bi bi-car-front"></i>
                        Detalhes do Veículo
                    </h5>
                </div>

                <div class="row g-3">
                    <!-- Marca -->
                    <div class="col-md-4">
                        <label for="brand" class="form-label">
                            Marca <span class="text-danger">*</span>
                        </label>
                        <select
                            name="brand"
                            id="brand"
                            class="form-select @error('brand') is-invalid @enderror"
                            required>
                            <option value="">Selecione</option>
                            @foreach($brands as $brand)
                            <option
                                value="{{ $brand->name }}"
                                {{ (old('brand', $proposal->brand ?? '') == $brand->name) ? 'selected' : '' }}
                                data-models="{{ json_encode($brand->models->pluck('name')) }}">
                                {{ $brand->name }}
                            </option>
                            @endforeach
                        </select>
                        @error('brand')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Modelo -->
                    <div class="col-md-4">
                        <label for="model" class="form-label">
                            Modelo <span class="text-danger">*</span>
                        </label>
                        <select
                            name="model"
                            id="model"
                            class="form-select @error('model') is-invalid @enderror"
                            required
                            disabled>
                            <option value="">Primeiro selecione a marca</option>
                        </select>
                        @error('model')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Versão -->
                    <div class="col-md-4">
                        <label for="version" class="form-label">Versão</label>
                        <input
                            type="text"
                            name="version"
                            id="version"
                            class="form-control @error('version') is-invalid @enderror"
                            value="{{ old('version', $proposal->version ?? '') }}"
                            placeholder="Ex: AMG Line">
                        @error('version')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Ano -->
                    <div class="col-md-3">
                        <label for="year" class="form-label">Ano</label>
                        <input
                            type="text"
                            name="proposed_car_year_month"
                            id="proposed_car_year_month"
                            class="form-control @error('proposed_car_year_month') is-invalid @enderror"
                            value="{{ old('proposed_car_year_month', $proposal->proposed_car_year_month ?? '') }}"
                            min="1900"
                            max="{{ date('Y') + 1 }}"
                            placeholder="{{ date('Y') }}">
                        @error('proposed_car_year_month')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Quilometragem -->
                    <div class="col-md-3">
                        <label for="proposed_car_mileage" class="form-label">Quilómetros</label>
                        <input
                            type="number"
                            name="proposed_car_mileage"
                            id="proposed_car_mileage"
                            class="form-control @error('proposed_car_mileage') is-invalid @enderror"
                            value="{{ old('proposed_car_mileage', $proposal->proposed_car_mileage ?? '') }}"
                            min="0"
                            placeholder="0">
                        @error('proposed_car_mileage')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Combustível -->
                    <div class="col-md-3">
                        <label for="fuel" class="form-label">Combustível</label>
                        <select
                            name="fuel"
                            id="fuel"
                            class="form-select @error('fuel') is-invalid @enderror">
                            <option value="">Selecione</option>
                            <option value="Gasolina" {{ old('fuel', $proposal->fuel ?? '') == 'Gasolina' ? 'selected' : '' }}>Gasolina</option>
                            <option value="Diesel" {{ old('fuel', $proposal->fuel ?? '') == 'Diesel' ? 'selected' : '' }}>Diesel</option>
                            <option value="Elétrico" {{ old('fuel', $proposal->fuel ?? '') == 'Elétrico' ? 'selected' : '' }}>Elétrico</option>
                            <option value="Gasolina (HEV)" {{ old('fuel', $proposal->fuel ?? '') == 'Gasolina (HEV)' ? 'selected' : '' }}>Gasolina (HEV)</option>
                            <option value="Diesel (HEV)" {{ old('fuel', $proposal->fuel ?? '') == 'Diesel (HEV)' ? 'selected' : '' }}>Diesel (HEV)</option>
                            <option value="Híbrido Plug-in/Gasolina" {{ old('fuel', $proposal->fuel ?? '') == 'Híbrido Plug-in/Gasolina' ? 'selected' : '' }}>Híbrido Plug-in/Gasolina</option>
                            <option value="Híbrido Plug-in/Diesel" {{ old('fuel', $proposal->fuel ?? '') == 'Híbrido Plug-in/Diesel' ? 'selected' : '' }}>Híbrido Plug-in/Diesel</option>
                        </select>
                        @error('fuel')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Valor do Carro -->
                    <div class="col-md-3">
                        <label for="proposed_car_value" class="form-label">Valor do Carro (€)</label>
                        <input
                            type="number"
                            name="proposed_car_value"
                            id="proposed_car_value"
                            class="form-control @error('proposed_car_value') is-invalid @enderror"
                            value="{{ old('proposed_car_value', $proposal->proposed_car_value ?? '') }}"
                            min="0"
                            step="0.01"
                            placeholder="0.00">
                        @error('proposed_car_value')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Cilindrada -->
                    <div class="col-md-4">
                        <label for="engine_capacity" class="form-label">Cilindrada (cc)</label>
                        <input
                            type="number"
                            name="engine_capacity"
                            id="engine_capacity"
                            class="form-control @error('engine_capacity') is-invalid @enderror"
                            value="{{ old('engine_capacity', $proposal->engine_capacity ?? '') }}"
                            min="0"
                            placeholder="1500">
                        @error('engine_capacity')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- CO2 -->
                    <div class="col-md-4">
                        <label for="co2" class="form-label">CO₂ (g/km)</label>
                        <input
                            type="number"
                            name="co2"
                            id="co2"
                            class="form-control @error('co2') is-invalid @enderror"
                            value="{{ old('co2', $proposal->co2 ?? '') }}"
                            min="0"
                            step="0.01"
                            placeholder="120">
                        @error('co2')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Notas -->
                    <div class="col-12">
                        <label for="notes" class="form-label">Notas</label>
                        <textarea
                            name="notes"
                            id="notes"
                            class="form-control @error('notes') is-invalid @enderror"
                            rows="3"
                            placeholder="Observações adicionais sobre o veículo...">{{ old('notes', $proposal->notes ?? '') }}</textarea>
                        @error('notes')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- SECÇÃO 3: Custos de Importação --}}
            <div class="modern-card">
                <div class="modern-card-header">
                    <h5 class="modern-card-title">
                        <i class="bi bi-currency-euro"></i>
                        Custos de Importação
                    </h5>
                    <button type="button" class="btn btn-sm btn-secondary-modern" onclick="calculateTotal()">
                        <i class="bi bi-calculator"></i>
                        Calcular Total
                    </button>
                </div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="transport_cost" class="form-label">
                            Transporte (€) <span class="text-danger">*</span>
                        </label>
                        <input
                            type="number"
                            name="transport_cost"
                            id="transport_cost"
                            class="form-control cost-input @error('transport_cost') is-invalid @enderror"
                            value="{{ old('transport_cost', $proposal->transport_cost ?? $defaults['transport_cost'] ?? 1250) }}"
                            min="0"
                            step="0.01"
                            required>
                    </div>

                    <div class="col-md-4">
                        <label for="ipo_cost" class="form-label">IPO (€)</label>
                        <input
                            type="number"
                            name="ipo_cost"
                            id="ipo_cost"
                            class="form-control cost-input @error('ipo_cost') is-invalid @enderror"
                            value="{{ old('ipo_cost', $proposal->ipo_cost ?? $defaults['ipo_cost'] ?? 100) }}"
                            min="0"
                            step="0.01">
                    </div>

                    <div class="col-md-4">
                        <label for="imt_cost" class="form-label">IMT (€)</label>
                        <input
                            type="number"
                            name="imt_cost"
                            id="imt_cost"
                            class="form-control cost-input @error('imt_cost') is-invalid @enderror"
                            value="{{ old('imt_cost', $proposal->imt_cost ?? $defaults['imt_cost'] ?? 65) }}"
                            min="0"
                            step="0.01">
                    </div>

                    <div class="col-md-4">
                        <label for="registration_cost" class="form-label">Registo Automóvel (€)</label>
                        <input
                            type="number"
                            name="registration_cost"
                            id="registration_cost"
                            class="form-control cost-input @error('registration_cost') is-invalid @enderror"
                            value="{{ old('registration_cost', $proposal->registration_cost ?? $defaults['registration_cost'] ?? 55) }}"
                            min="0"
                            step="0.01">
                    </div>

                    <div class="col-md-4">
                        <label for="isv_cost" class="form-label d-flex align-items-center justify-content-between">
                            <span>ISV (€)</span>
                            <button type="button" class="btn btn-link btn-sm p-0" data-bs-toggle="modal" data-bs-target="#isvCalculatorModal">
                                <i class="bi bi-calculator"></i> Calcular ISV
                            </button>
                        </label>
                        <input
                            type="number"
                            name="isv_cost"
                            id="isv_cost"
                            class="form-control cost-input @error('isv_cost') is-invalid @enderror"
                            value="{{ old('isv_cost', $proposal->isv_cost ?? $defaults['isv_cost'] ?? 0) }}"
                            min="0"
                            step="0.01">
                    </div>
                    <div class="col-md-4">
                        <label for="iuc_cost" class="form-label">IUC (€) <small class="text-muted">(não incluído no total)</small></label>
                        <input
                            type="number"
                            name="iuc_cost"
                            id="iuc_cost"
                            class="form-control @error('iuc_cost') is-invalid @enderror"
                            value="{{ old('iuc_cost', $proposal->iuc_cost ?? $defaults['iuc_cost'] ?? 0) }}"
                            min="0"
                            step="0.01">
                    </div>

                    <div class="col-md-4">
                        <label for="license_plate_cost" class="form-label">Matrícula (€)</label>
                        <input
                            type="number"
                            name="license_plate_cost"
                            id="license_plate_cost"
                            class="form-control cost-input @error('license_plate_cost') is-invalid @enderror"
                            value="{{ old('license_plate_cost', $proposal->license_plate_cost ?? $defaults['license_plate_cost'] ?? 40) }}"
                            min="0"
                            step="0.01">
                    </div>

                    <div class="col-md-4">
                        <label for="inspection_commission_cost" class="form-label">Inspeção na Origem (€)</label>
                        <input
                            type="number"
                            name="inspection_commission_cost"
                            id="inspection_commission_cost"
                            class="form-control cost-input @error('inspection_commission_cost') is-invalid @enderror"
                            value="{{ old('inspection_commission_cost', $proposal->inspection_commission_cost ?? $defaults['inspection_commission_cost'] ?? 350) }}"
                            min="0"
                            step="0.01">
                    </div>

                    <div class="col-md-4">
                        <label for="commission_cost" class="form-label">Comissão Izzycar (€)</label>
                        <input
                            type="number"
                            name="commission_cost"
                            id="commission_cost"
                            class="form-control cost-input @error('commission_cost') is-invalid @enderror"
                            value="{{ old('commission_cost', $proposal->commission_cost ?? $defaults['commission_cost'] ?? $feeParams['minimum']) }}"
                            min="0"
                            step="0.01">
                    </div>

                    <!-- Total -->
                    <div class="col-12">
                        <div class="alert alert-info d-flex align-items-center justify-content-between">
                            <div>
                                <strong>Total dos Custos de Importação:</strong>
                            </div>
                            <div>
                                <h4 class="mb-0 text-primary-admin" id="totalCost">0,00 €</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Modal: Calculadora de ISV (reutiliza o cálculo do Simulador de Custos) --}}
            <div class="modal fade" id="isvCalculatorModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="bi bi-calculator"></i> Calcular ISV</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div id="isvCalcResult" class="d-none mb-3"></div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">País da matrícula</label>
                                    <select id="isv_pais_matricula" class="form-select">
                                        <option value="uniao-europeia" selected>Estado-Membro da União Europeia</option>
                                        <option value="outro">Outro país</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Data da matrícula</label>
                                    <input type="date" id="isv_data_matricula" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Combustível</label>
                                    <select id="isv_combustivel" class="form-select">
                                        <option value="gasolina" selected>Gasolina</option>
                                        <option value="diesel">Diesel</option>
                                        <option value="eletrico">Elétrico</option>
                                    </select>
                                </div>
                                <div class="col-md-6" id="isv_wrap_tipo_veiculo">
                                    <label class="form-label">Tipo de veículo</label>
                                    <select id="isv_tipo_veiculo" class="form-select">
                                        <option value="passageiros" selected>Ligeiro de passageiros</option>
                                        <option value="hibrido">Ligeiro Híbrido</option>
                                        <option value="hibrido_plug_in">Ligeiro Híbrido Plug-in</option>
                                    </select>
                                </div>
                                <div class="col-md-6" id="isv_wrap_cilindrada">
                                    <label class="form-label">Cilindrada (cc)</label>
                                    <input type="number" id="isv_cilindrada" class="form-control" placeholder="ex: 1998">
                                </div>
                                <div class="col-md-6" id="isv_wrap_tipo_medicao">
                                    <label class="form-label">Método de homolog. CO₂</label>
                                    <select id="isv_tipo_medicao" class="form-select">
                                        <option value="WLTP" selected>WLTP (após 2018)</option>
                                        <option value="NEDC">NEDC (antes de 2018)</option>
                                    </select>
                                </div>
                                <div class="col-md-6" id="isv_wrap_co2">
                                    <label class="form-label">CO₂ (g/km)</label>
                                    <input type="number" id="isv_co2" class="form-control" placeholder="ex: 120">
                                </div>
                                <div class="col-md-6" id="isv_wrap_particulas" style="display:none">
                                    <label class="form-label">Emissão de partículas (g/km)</label>
                                    <select id="isv_emissao_particulas" class="form-select">
                                        <option value="+0.0001" selected>Alto — &gt; 0.0001 g/km (Euro 5 ou anterior)</option>
                                        <option value="-0.0001">Baixo — &le; 0.0001 g/km (Euro 6)</option>
                                    </select>
                                </div>
                                <div class="col-md-6" id="isv_wrap_autonomia" style="display:none">
                                    <label class="form-label">Autonomia da bateria</label>
                                    <select id="isv_autonomia" class="form-select">
                                        <option value="igual_superior" selected>&ge; 50 km</option>
                                        <option value="inferior">&lt; 50 km</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="button" class="btn btn-secondary-modern" id="isvCalcBtn">Calcular</button>
                            <button type="button" class="btn btn-primary d-none" id="isvConcluirBtn">Concluir</button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- SECÇÃO 4: Extras e Características --}}
            <div class="modern-card">
                <div class="modern-card-header">
                    <h5 class="modern-card-title">
                        <i class="bi bi-star"></i>
                        Extras e Características
                    </h5>
                    <button type="button" class="btn btn-sm btn-secondary-modern" data-bs-toggle="collapse" data-bs-target="#extrasCollapse">
                        <i class="bi bi-chevron-down"></i>
                    </button>
                </div>

                <div class="collapse show" id="extrasCollapse">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="proposed_car_features" class="form-label">Texto de Equipamento e Extras</label>
                            <textarea
                                name="proposed_car_features"
                                id="proposed_car_features"
                                class="form-control @error('proposed_car_features') is-invalid @enderror"
                                rows="5"
                                placeholder="Ex: Apple CarPlay, heated seats, camara traseira, sensores de estacionamento, teto de abrir...">{{ old('proposed_car_features', $proposal->proposed_car_features ?? '') }}</textarea>
                            @error('proposed_car_features')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            <div class="d-flex align-items-center gap-2 mt-2 flex-wrap">
                                <button type="button" class="btn btn-sm btn-secondary-modern" id="matchAttributesBtn">
                                    <i class="bi bi-magic"></i>
                                    Fazer match de atributos
                                </button>
                                <small class="text-muted">Compara por aproximação (PT/EN) e marca automaticamente os atributos encontrados.</small>
                            </div>

                            <div id="matchAttributesResult" class="alert alert-light mt-2 mb-0 py-2 px-3 small d-none"></div>
                        </div>

                        <div class="col-12"><hr class="my-1"></div>

                        @if(isset($attributes) && count($attributes) > 0)
                        @foreach($attributes as $groupName => $groupAttributes)
                        <!-- Grupo de Atributos -->
                        <div class="col-12">
                            <div class="attribute-group-header">
                                <i class="bi bi-folder"></i>
                                <strong>{{ $groupName }}</strong>
                            </div>
                        </div>

                        @foreach($groupAttributes as $attr)
                        @php
                        $fieldName = 'attributes[' . $attr->id . ']';
                        $existingValue = old($fieldName, isset($attributeValues) && isset($attributeValues[$attr->id]) ? $attributeValues[$attr->id]->value : null);
                        $matchTerms = collect([
                            $attr->name,
                            $attr->alemao ?? null,
                            $attr->field_name_autoscout ?? null,
                            $attr->field_name_mobile ?? null,
                        ])->filter()->implode(' | ');
                        @endphp

                        <div class="col-md-4">
                            @if($attr->type === 'boolean')
                            <!-- Checkbox Switch -->
                            <div class="form-check form-switch">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    id="attr_{{ $attr->id }}"
                                    data-match-terms="{{ $matchTerms }}"
                                    name="{{ $fieldName }}"
                                    value="1"
                                    {{ $existingValue ? 'checked' : '' }}>
                                <label class="form-check-label" for="attr_{{ $attr->id }}">
                                    {{ $attr->name }}
                                </label>
                            </div>

                            @elseif($attr->type === 'select')
                            <!-- Select -->
                            <label for="attr_{{ $attr->id }}" class="form-label">{{ $attr->name }}</label>
                            <select
                                name="{{ $fieldName }}"
                                id="attr_{{ $attr->id }}"
                                data-match-terms="{{ $matchTerms }}"
                                class="form-select">
                                <option value="">Selecione</option>
                                @if(isset($attr->options) && is_array($attr->options))
                                @foreach($attr->options as $option)
                                <option value="{{ $option }}" {{ $existingValue == $option ? 'selected' : '' }}>
                                    {{ $option }}
                                </option>
                                @endforeach
                                @endif
                            </select>

                            @elseif($attr->type === 'text' || $attr->type === 'number')
                            <!-- Text/Number Input -->
                            <label for="attr_{{ $attr->id }}" class="form-label">{{ $attr->name }}</label>
                            <input
                                type="{{ $attr->type }}"
                                name="{{ $fieldName }}"
                                id="attr_{{ $attr->id }}"
                                data-match-terms="{{ $matchTerms }}"
                                class="form-control"
                                value="{{ $existingValue }}"
                                placeholder="{{ $attr->name }}">
                            @endif
                        </div>
                        @endforeach
                        @endforeach
                        @else
                        <div class="col-12">
                            <p class="text-muted mb-0">Nenhum atributo disponível</p>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

        </div>

        <!-- Coluna Lateral (Direita) -->
        <div class="col-lg-4">

            {{-- SECÇÃO: Preço Total --}}
            <div class="modern-card">
                <div class="modern-card-header">
                    <h5 class="modern-card-title">
                        <i class="bi bi-calculator"></i>
                        Resumo Financeiro
                    </h5>
                </div>

                <div class="price-summary">
                    <div class="price-row">
                        <span class="price-label">Valor do Veículo:</span>
                        <span class="price-value" id="carValueDisplay">0,00 €</span>
                    </div>
                    <div class="price-row">
                        <span class="price-label">Custos de Importação:</span>
                        <span class="price-value" id="importCostDisplay">0,00 €</span>
                    </div>
                    <hr>
                    <div class="price-row total">
                        <span class="price-label"><strong>TOTAL:</strong></span>
                        <span class="price-value"><strong id="grandTotal">0,00 €</strong></span>
                    </div>
                </div>

                <div class="alert alert-light mt-3 mb-0">
                    <small class="text-muted">
                        <i class="bi bi-info-circle me-1"></i>
                        Valor indicativo. Sujeito a confirmação.
                    </small>
                </div>
            </div>

            {{-- SECÇÃO: Upload de Imagem --}}
            <div class="modern-card">
                <div class="modern-card-header">
                    <h5 class="modern-card-title">
                        <i class="bi bi-image"></i>
                        Imagem do Veículo
                    </h5>
                </div>

                <div class="mb-3">
                    <label for="image" class="form-label">Imagem do veículo</label>
                    <input
                        type="file"
                        name="image"
                        id="image"
                        class="form-control @error('image') is-invalid @enderror"
                        accept="image/*">
                    <small class="text-muted">Formatos aceites: JPG, PNG, WEBP, GIF, SVG, AVIF (máx 16MB). Se adicionar uma nova imagem, substitui a anterior.</small>
                    @error('image')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                @if(isset($importOpportunity) && $importOpportunity->photo_url)
                <div class="d-flex align-items-center gap-2 mb-3 small text-muted">
                    <img src="{{ $importOpportunity->photo_url }}" alt="" style="width:64px;height:48px;object-fit:cover;border-radius:6px">
                    Sem nova imagem, será usada a foto da oportunidade.
                </div>
                @endif

                <!-- Preview de imagem existente -->
                @if(isset($proposal) && $proposal->images)
                <div class="existing-image">
                    <label class="form-label">Imagem atual:</label>
                    <div class="image-preview">
                        @php
                            $proposalImageRaw  = is_array($proposal->images) ? $proposal->images[0] : $proposal->images;
                            $proposalImageBase = preg_replace('/_(thumb|medium|large)\.(avif|webp)$/', '', $proposalImageRaw);
                        @endphp
                        <picture>
                            <source srcset="{{ asset('storage/' . $proposalImageBase . '_medium.avif') }}" type="image/avif">
                            <source srcset="{{ asset('storage/' . $proposalImageBase . '_medium.webp') }}" type="image/webp">
                            <img src="{{ asset('storage/' . $proposalImageBase . '_medium.webp') }}" alt="Imagem" style="max-width: 300px; border-radius: 8px;">
                        </picture>
                    </div>
                </div>
                @endif
            </div>

            {{-- SECÇÃO: Ações --}}
            @include('components.admin.action-card', [
            'cancelButtonHref' => route('admin.v2.proposals.index'),
            'submitButtonLabel' => isset($proposal->id) ? 'Atualizar Cotação' : 'Criar Cotação',
            'timestamps' => isset($proposal->id) ? [
            'created_at' => $proposal->created_at,
            'updated_at' => $proposal->updated_at
            ] : null
            ])

            {{-- SECÇÃO: Partilhar Cotação (só aparece ao editar) --}}
            @if(isset($proposal->id))
            <div class="modern-card" id="shareCard">
                <div class="modern-card-header">
                    <h5 class="modern-card-title">
                        <i class="bi bi-share"></i>
                        Partilhar Cotação
                    </h5>
                </div>

                {{-- Instrução rápida para o comercial --}}
                <p class="small text-muted mb-3">
                    Copie o link abaixo e envie ao cliente. O cliente pode ver a cotação e aceitá-la directamente.
                </p>

                {{-- Link copiável --}}
                @php $shareUrl = route('proposals.detail', $proposal->proposal_code); @endphp
                <div class="input-group input-group-sm mb-3">
                    <input type="text" id="shareLink" class="form-control font-monospace"
                           value="{{ $shareUrl }}" readonly>
                    <button class="btn btn-outline-secondary" type="button" id="copyLinkBtn"
                            onclick="copyShareLink()" title="Copiar link">
                        <i class="bi bi-clipboard" id="copyIcon"></i>
                    </button>
                </div>

                {{-- Botões de acção --}}
                @php
                    $waMessage = urlencode(
                        "Olá " . ($proposal->client?->name ?? '') . "! 👋\n\n"
                        . "Preparámos uma cotação personalizada para o seu " . $proposal->brand . " " . $proposal->model . ".\n\n"
                        . "Pode ver todos os detalhes e aceitar aqui:\n"
                        . $shareUrl . "\n\n"
                        . "Qualquer dúvida estamos à disposição. 🚗"
                    );
                    // Remove espaços e caracteres não numéricos do telefone, adiciona indicativo PT se necessário
                    $rawPhone  = preg_replace('/\D/', '', $proposal->client?->phone ?? '');
                    $waPhone   = $rawPhone ? (str_starts_with($rawPhone, '351') ? $rawPhone : '351' . $rawPhone) : '';
                    $waUrl     = 'https://wa.me/' . $waPhone . '?text=' . $waMessage;
                @endphp
                <div class="d-flex gap-2 flex-wrap">
                    <a href="{{ $shareUrl }}" target="_blank"
                       class="btn btn-sm btn-outline-primary flex-fill">
                        <i class="bi bi-eye me-1"></i>
                        Pré-visualizar
                    </a>
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                       class="btn btn-sm btn-outline-success flex-fill" style="color:#25D366;border-color:#25D366">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" class="me-1"><path d="M13.601 2.326A7.854 7.854 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.933 7.933 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.898 7.898 0 0 0 13.6 2.326zM7.994 14.521a6.573 6.573 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.557 6.557 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592zm3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.729.729 0 0 0-.529.247c-.182.198-.691.677-.691 1.654 0 .977.71 1.916.81 2.049.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232z"/></svg>
                        WhatsApp
                    </a>
                    @if($proposal->client?->email)
                    <a href="mailto:{{ $proposal->client->email }}?subject={{ urlencode('A sua cotação Izzycar — ' . $proposal->brand . ' ' . $proposal->model) }}&body={{ urlencode("Olá " . $proposal->client->name . ",\n\nSeguimos em anexo o link da sua cotação personalizada:\n\n" . $shareUrl . "\n\nQualquer dúvida estamos à disposição.\n\nIzzycar") }}"
                       class="btn btn-sm btn-outline-secondary flex-fill">
                        <i class="bi bi-envelope me-1"></i>
                        Email
                    </a>
                    @endif
                </div>

                {{-- Badge de estado de aceitação --}}
                @php $isAccepted = \App\Models\ConvertedProposal::where('proposal_id', $proposal->id)->exists(); @endphp
                @if($isAccepted)
                <div class="alert alert-success mt-3 mb-0 py-2 small">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    <strong>Cotação aceite pelo cliente.</strong>
                </div>
                @else
                <div class="alert alert-light mt-3 mb-0 py-2 small text-muted">
                    <i class="bi bi-hourglass-split me-1"></i>
                    A aguardar resposta do cliente.
                </div>
                @endif
            </div>
            @endif

            {{-- SECÇÃO: Quick Info --}}
            <div class="modern-card">
                <div class="modern-card-header">
                    <h5 class="modern-card-title">
                        <i class="bi bi-lightbulb"></i>
                        Dicas
                    </h5>
                </div>

                <ul class="list-unstyled mb-0 small text-muted">
                    <li class="mb-2">
                        <i class="bi bi-check2 text-success me-2"></i>
                        Preencha todos os campos obrigatórios
                    </li>
                    <li class="mb-2">
                        <i class="bi bi-check2 text-success me-2"></i>
                        Adicione o máximo de informação possível
                    </li>
                    <li class="mb-2">
                        <i class="bi bi-check2 text-success me-2"></i>
                        Use o botão "Calcular Total" para verificar custos
                    </li>
                    <li>
                        <i class="bi bi-check2 text-success me-2"></i>
                        Adicione uma imagem de qualidade do veículo
                    </li>
                </ul>
            </div>

        </div>
    </div>

</form>

@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<style>
    .ts-wrapper { width: 100%; }
    .ts-wrapper .ts-control { border: 1px solid #dee2e6; border-radius: .375rem; min-height: 38px; }
    .ts-wrapper.focus .ts-control { border-color: #86b7fe; box-shadow: 0 0 0 .25rem rgba(13,110,253,.25); }
    .ts-wrapper .ts-dropdown .optgroup-header {
        font-size: .7rem; font-weight: 700; text-transform: uppercase;
        letter-spacing: .08em; color: #aaa; padding: .4rem .75rem .2rem;
    }
    /* Image preview */
    .image-preview {
        width: 100%;
        height: 100px;
        border-radius: 8px;
        overflow: hidden;
        background: #f8f9fa;
        border: 2px solid #dee2e6;
    }

    .image-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* Form enhancements */
    .form-label {
        font-weight: 600;
        margin-bottom: 0.5rem;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: var(--admin-primary);
        box-shadow: 0 0 0 0.25rem rgba(146, 100, 45, 0.1);
    }

    /* Required indicator */
    .text-danger {
        color: var(--admin-primary) !important;
    }

    /* Attribute Groups */
    .attribute-group-header {
        background: linear-gradient(135deg, #f8f9fa, #e9ecef);
        padding: 0.75rem 1rem;
        border-radius: 8px;
        font-size: 0.95rem;
        font-weight: 600;
        color: var(--admin-secondary);
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 0.5rem;
    }

    .attribute-group-header i {
        color: var(--admin-primary);
    }

    /* Form switches modernos */
    .form-check-input:checked {
        background-color: var(--admin-primary);
        border-color: var(--admin-primary);
    }

    .form-check-input:focus {
        border-color: var(--admin-primary);
        box-shadow: 0 0 0 0.25rem rgba(146, 100, 45, 0.1);
    }

    /* Price Summary Card */
    .price-summary {
        padding: 1rem 0;
    }

    .price-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem 0;
        border-bottom: 1px solid #f0f0f0;
    }

    .price-row:last-child {
        border-bottom: none;
    }

    .price-row.total {
        padding-top: 1rem;
        font-size: 1.25rem;
        color: var(--admin-primary);
    }

    .price-label {
        color: #666;
        font-size: 0.95rem;
    }

    .price-value {
        font-weight: 600;
        color: var(--admin-secondary);
        font-size: 1rem;
    }

    .price-row.total .price-value {
        color: var(--admin-primary);
        font-size: 1.5rem;
    }

    .match-result-success {
        background: #eef9f1;
        color: #0f5132;
        border: 1px solid #badbcc;
    }

    .match-result-warning {
        background: #fff8e8;
        color: #664d03;
        border: 1px solid #ffecb5;
    }

    /* Collapse button animation */
    [data-bs-toggle="collapse"] i {
        transition: transform 0.3s ease;
    }

    [data-bs-toggle="collapse"][aria-expanded="true"] i {
        transform: rotate(180deg);
    }

    /* Mobile adjustments */
    @media (max-width: 768px) {
        .attribute-group-header {
            font-size: 0.875rem;
            padding: 0.5rem 0.75rem;
        }

        .price-row {
            padding: 0.5rem 0;
        }

        .price-row.total {
            font-size: 1.1rem;
        }

        .price-row.total .price-value {
            font-size: 1.25rem;
        }
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2/dist/js/tom-select.complete.min.js"></script>
<script>
    function copyShareLink() {
        const input = document.getElementById('shareLink');
        const icon  = document.getElementById('copyIcon');
        navigator.clipboard.writeText(input.value).then(() => {
            icon.className = 'bi bi-clipboard-check text-success';
            setTimeout(() => { icon.className = 'bi bi-clipboard'; }, 2000);
        }).catch(() => {
            input.select();
            document.execCommand('copy');
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        new TomSelect('#client_id', {
            placeholder: 'Pesquisar cliente ou lead...',
            searchField: ['text'],
            maxOptions: 200,
            plugins: ['dropdown_input'],
            render: {
                option: function(data, escape) {
                    return '<div>' + escape(data.text) + '</div>';
                }
            }
        });

        new TomSelect('#brand', {
            placeholder: 'Pesquisar marca...',
            searchField: ['text'],
            maxOptions: 200,
        });
    });
</script>
<script>
    /**
     * ==============================================================
     * FORM JAVASCRIPT
     * ==============================================================
     */

    document.addEventListener('DOMContentLoaded', function() {

        /**
         * MARCA/MODELO CASCADE
         * Quando marca é selecionada, carrega modelos correspondentes
         */
        const brandSelect = document.getElementById('brand');
        const modelSelect = document.getElementById('model');

        brandSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const models = JSON.parse(selectedOption.dataset.models || '[]');

            // Limpar modelos existentes
            modelSelect.innerHTML = '<option value="">Selecione o modelo</option>';

            // Adicionar novos modelos
            models.forEach(model => {
                const option = document.createElement('option');
                option.value = model;
                option.textContent = model;
                modelSelect.appendChild(option);
            });

            // Habilitar select de modelo
            modelSelect.disabled = models.length === 0;
        });

        // Se estiver em modo de edição, trigger change para carregar modelos
        @if(isset($proposal) && $proposal->brand)
        brandSelect.dispatchEvent(new Event('change'));
        modelSelect.value = '{{ $proposal->model }}';
        @endif

        /**
         * IMPORTAR DADOS DO ANÚNCIO (AutoScout24)
         * Lê o URL do anúncio e pré-preenche os campos do veículo
         */
        const importListingBtn = document.getElementById('importListingBtn');
        const importListingResult = document.getElementById('importListingResult');

        if (importListingBtn) {
            importListingBtn.addEventListener('click', function() {
                const url = document.getElementById('url').value.trim();

                if (!url) {
                    importListingResult.innerHTML = '<span class="text-danger">Cola primeiro o link do anúncio.</span>';
                    return;
                }

                const originalBtnHtml = importListingBtn.innerHTML;
                importListingBtn.disabled = true;
                importListingBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> A importar...';
                importListingResult.innerHTML = '';

                fetch('{{ route("admin.v2.proposals.importFromListing") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ url })
                })
                .then(async response => {
                    const data = await response.json();
                    if (!response.ok) throw new Error(data.message || 'Não foi possível importar os dados.');
                    return data;
                })
                .then(data => {
                    const v = data.values;

                    if (v.brand) {
                        const brandOption = Array.from(brandSelect.options).find(
                            o => o.textContent.trim().toLowerCase() === v.brand.toLowerCase()
                        );
                        if (brandOption) {
                            brandSelect.value = brandOption.value;
                            brandSelect.dispatchEvent(new Event('change'));

                            if (v.model) {
                                const modelOption = Array.from(modelSelect.options).find(
                                    o => o.textContent.trim().toLowerCase() === v.model.toLowerCase()
                                );
                                if (modelOption) {
                                    modelSelect.value = modelOption.value;
                                }
                            }
                        }
                    }

                    if (v.version) document.getElementById('version').value = v.version;
                    if (v.year) document.getElementById('proposed_car_year_month').value = v.year;
                    if (v.mileage !== null && v.mileage !== undefined) document.getElementById('proposed_car_mileage').value = v.mileage;
                    if (v.fuel) document.getElementById('fuel').value = v.fuel;
                    if (v.price !== null && v.price !== undefined) { document.getElementById('proposed_car_value').value = v.price; window.refreshCommissionFee && window.refreshCommissionFee(); }
                    if (v.engine_capacity !== null && v.engine_capacity !== undefined) document.getElementById('engine_capacity').value = v.engine_capacity;
                    if (v.co2 !== null && v.co2 !== undefined) document.getElementById('co2').value = v.co2;

                    if (typeof calculateTotal === 'function') calculateTotal();

                    importListingResult.innerHTML = '<span class="text-success">Dados importados. Confirma os campos antes de guardar.</span>';
                })
                .catch(error => {
                    importListingResult.innerHTML = `<span class="text-danger">${error.message}</span>`;
                })
                .finally(() => {
                    importListingBtn.disabled = false;
                    importListingBtn.innerHTML = originalBtnHtml;
                });
            });
        }

        /**
         * CÁLCULO AUTOMÁTICO DE CUSTOS
         * Soma todos os custos de importação
         */
        function calculateTotal() {
            const costInputs = document.querySelectorAll('.cost-input');
            let totalImport = 0;

            costInputs.forEach(input => {
                const value = parseFloat(input.value) || 0;
                totalImport += value;
            });

            // Obter valor do carro
            const carValue = parseFloat(document.getElementById('proposed_car_value').value) || 0;

            // Exibir custos de importação
            document.getElementById('totalCost').textContent =
                totalImport.toLocaleString('pt-PT', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }) + ' €';

            // Atualizar resumo financeiro (sidebar)
            document.getElementById('carValueDisplay').textContent =
                carValue.toLocaleString('pt-PT', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }) + ' €';

            document.getElementById('importCostDisplay').textContent =
                totalImport.toLocaleString('pt-PT', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }) + ' €';

            // Calcular e exibir total geral
            const grandTotal = carValue + totalImport;
            document.getElementById('grandTotal').textContent =
                grandTotal.toLocaleString('pt-PT', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }) + ' €';
        }

        // Expor função globalmente
        window.calculateTotal = calculateTotal;

        // Calcular ao carregar página
        calculateTotal();

        // Recalcular quando qualquer input mudar
        document.querySelectorAll('.cost-input').forEach(input => {
            input.addEventListener('input', calculateTotal);
        });

        // Recalcular quando valor do carro mudar
        const carValueInput = document.getElementById('proposed_car_value');
        if (carValueInput) {
            carValueInput.addEventListener('input', calculateTotal);
        }

        /**
         * HONORÁRIOS: numa cotação nova, a comissão passa a ser MAX(mínimo, % × valor do carro), IVA incluído
         * (mesma regra de App\Services\ImportFeeCalculator). Se o utilizador a editar à mão, deixa de ser recalculada.
         * Em cotações já guardadas nada é recalculado.
         */
        (function () {
            const fee = @json($feeParams);
            const comm = document.getElementById('commission_cost');
            const car = document.getElementById('proposed_car_value');
            if (!comm || !car || @json(isset($proposal->id))) return;
            let manual = false;
            comm.addEventListener('input', () => { manual = true; });
            const refresh = () => {
                if (manual) return;
                const pct = Math.round(((parseFloat(car.value) || 0) * fee.percentage / 100 + Number.EPSILON) * 100) / 100;
                comm.value = Math.max(fee.minimum, pct);
                calculateTotal();
            };
            car.addEventListener('input', refresh);
            window.refreshCommissionFee = refresh;
        })();

        /**
         * CALCULADORA DE ISV (reutiliza o cálculo do Simulador de Custos)
         */
        (function () {
            const combustivelSel = document.getElementById('isv_combustivel');
            const tipoVeiculoSel = document.getElementById('isv_tipo_veiculo');
            const calcBtn = document.getElementById('isvCalcBtn');
            const concluirBtn = document.getElementById('isvConcluirBtn');
            const resultBox = document.getElementById('isvCalcResult');

            const isvFields = {
                cilindrada: 'isv_wrap_cilindrada',
                tipo_medicao: 'isv_wrap_tipo_medicao',
                co2: 'isv_wrap_co2',
                particulas: 'isv_wrap_particulas',
                tipo_veiculo: 'isv_wrap_tipo_veiculo',
                autonomia: 'isv_wrap_autonomia',
            };

            function showIsvField(key) {
                document.getElementById(isvFields[key]).style.display = '';
            }
            function hideIsvField(key) {
                document.getElementById(isvFields[key]).style.display = 'none';
            }

            function updateIsvFieldsVisibility() {
                const c = combustivelSel.value;
                const t = tipoVeiculoSel.value;
                Object.keys(isvFields).forEach(hideIsvField);

                if (c === 'eletrico') {
                    // nada mais é necessário
                } else if (c === 'diesel') {
                    showIsvField('cilindrada'); showIsvField('tipo_medicao'); showIsvField('co2');
                    showIsvField('particulas'); showIsvField('tipo_veiculo');
                } else {
                    showIsvField('cilindrada'); showIsvField('tipo_medicao'); showIsvField('co2');
                    showIsvField('tipo_veiculo');
                }
                if (t === 'hibrido_plug_in') showIsvField('autonomia');
            }

            combustivelSel.addEventListener('change', updateIsvFieldsVisibility);
            tipoVeiculoSel.addEventListener('change', updateIsvFieldsVisibility);
            updateIsvFieldsVisibility();

            let calculatedIsv = null;

            calcBtn.addEventListener('click', function () {
                const payload = {
                    pais_matricula: document.getElementById('isv_pais_matricula').value,
                    data_matricula: document.getElementById('isv_data_matricula').value,
                    combustivel: combustivelSel.value,
                    cilindrada: document.getElementById('isv_cilindrada').value,
                    tipo_medicao: document.getElementById('isv_tipo_medicao').value,
                    co2: document.getElementById('isv_co2').value,
                    emissao_particulas: document.getElementById('isv_emissao_particulas').value,
                    tipo_veiculo: tipoVeiculoSel.value,
                    autonomia: document.getElementById('isv_autonomia').value,
                };

                if (!payload.data_matricula) {
                    alert('Indique a data da matrícula.');
                    return;
                }

                calcBtn.disabled = true;
                calcBtn.textContent = 'A calcular...';

                fetch('{{ route('isv.calcular') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
                    },
                    body: JSON.stringify(payload),
                })
                .then(r => r.json())
                .then(data => {
                    calcBtn.disabled = false;
                    calcBtn.textContent = 'Calcular';
                    calculatedIsv = data.isv;

                    resultBox.classList.remove('d-none');
                    resultBox.innerHTML = (data.html || '') +
                        `<div class="alert alert-success mt-2 mb-0"><strong>Total ISV: ${Number(data.isv).toLocaleString('pt-PT', {minimumFractionDigits: 2, maximumFractionDigits: 2})} €</strong></div>`;
                    concluirBtn.classList.remove('d-none');
                })
                .catch(() => {
                    calcBtn.disabled = false;
                    calcBtn.textContent = 'Calcular';
                    resultBox.classList.remove('d-none');
                    resultBox.innerHTML = '<div class="alert alert-danger mb-0">Erro ao calcular o ISV. Tente novamente.</div>';
                });
            });

            concluirBtn.addEventListener('click', function () {
                if (calculatedIsv === null) return;
                const isvInput = document.getElementById('isv_cost');
                isvInput.value = Number(calculatedIsv).toFixed(2);
                isvInput.dispatchEvent(new Event('input', { bubbles: true }));
                bootstrap.Modal.getInstance(document.getElementById('isvCalculatorModal'))?.hide();
            });
        })();

        /**
         * MATCH AUTOMATICO DE ATRIBUTOS (PT/EN/DE - exato)
         */
        const featuresTextarea = document.getElementById('proposed_car_features');
        const matchAttributesBtn = document.getElementById('matchAttributesBtn');
        const matchAttributesResult = document.getElementById('matchAttributesResult');

        function normalizeText(text) {
            return (text || '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/ß/g, 'ss')
                .replace(/[()\[\]{}]/g, ' ')
                .replace(/[.,;:|/\\\n\r\t\-]+/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();
        }

        function canonicalizeText(text) {
            let value = ` ${normalizeText(text)} `;

            const phraseMap = [
                [/\bar condicionado\b|\bair conditioning\b|\bac\b|\bklimaanlage\b|\bklimaautomatik\b/g, ' climatizacao '],
                [/\bnavegacao\b|\bgps\b|\bnavigation\b|\bsat nav\b|\bnavigationssystem\b/g, ' navegacao '],
                [/\bcamera traseira\b|\brear view camera\b|\brear camera\b|\bbackup camera\b|\bruckfahrkamera\b/g, ' camera traseira '],
                [/\bsensores estacionamento\b|\bparking sensors\b|\bpark assist\b|\beinparkhilfe\b|\bparksensoren\b/g, ' sensores estacionamento '],
                [/\bteto de abrir\b|\bsunroof\b|\bpanoramic roof\b|\bteto panoramico\b|\bschiebedach\b|\bpanoramadach\b/g, ' teto abrir '],
                [/\bbancos aquecidos\b|\bheated seats\b|\bsitzheizung\b/g, ' bancos aquecidos '],
                [/\bbancos em pele\b|\bleather seats\b|\bledersitze\b/g, ' bancos pele '],
                [/\bcaixa automatica\b|\bautomatic transmission\b|\bautomatikgetriebe\b/g, ' caixa automatica '],
                [/\bcaixa manual\b|\bmanual transmission\b|\bschaltgetriebe\b/g, ' caixa manual '],
                [/\bcruise control\b|\bcontrolo de velocidade\b|\btempomat\b/g, ' cruise control '],
                [/\bapple carplay\b|\bcarplay\b/g, ' apple carplay '],
                [/\bandroid auto\b/g, ' android auto '],
                [/\bkeyless\b|\bentrada sem chave\b|\barranque sem chave\b|\bschlussellos\b|\bkeyless go\b/g, ' keyless '],
                [/\bfaros led\b|\bled headlights\b|\bled scheinwerfer\b/g, ' farois led '],
                [/\bjantes de liga leve\b|\balloy wheels\b|\bleichtmetallfelgen\b|\balufelgen\b/g, ' jantes liga '],
                [/\b4x4\b|\bawd\b|\ball wheel drive\b|\btracao integral\b|\ballradantrieb\b/g, ' tracao integral '],
                [/\bblind spot assist\b|\bassistente angulo morto\b|\btotwinkelassistent\b/g, ' angulo morto '],
                [/\blane assist\b|\bassistente de faixa\b|\bspurhalteassistent\b/g, ' assistente faixa '],
            ];

            phraseMap.forEach(([pattern, replacement]) => {
                value = value.replace(pattern, replacement);
            });

            return value.replace(/\s+/g, ' ').trim();
        }

        function tokenize(text) {
            const stopWords = new Set([
                'de', 'da', 'do', 'das', 'dos', 'a', 'o', 'as', 'os', 'e', 'com', 'para', 'em',
                'the', 'and', 'with', 'for', 'in',
                'der', 'die', 'das', 'und', 'mit', 'fur', 'im', 'am', 'vom', 'von', 'ein', 'eine', 'einer', 'einem', 'den', 'dem', 'des'
            ]);

            return canonicalizeText(text)
                .split(' ')
                .map(token => token.trim())
                .filter(token => token.length > 2 && !stopWords.has(token));
        }

        function levenshteinDistance(a, b) {
            const s = canonicalizeText(a);
            const t = canonicalizeText(b);

            if (!s.length) return t.length;
            if (!t.length) return s.length;

            const matrix = Array.from({ length: s.length + 1 }, () => new Array(t.length + 1).fill(0));

            for (let i = 0; i <= s.length; i++) matrix[i][0] = i;
            for (let j = 0; j <= t.length; j++) matrix[0][j] = j;

            for (let i = 1; i <= s.length; i++) {
                for (let j = 1; j <= t.length; j++) {
                    const cost = s[i - 1] === t[j - 1] ? 0 : 1;
                    matrix[i][j] = Math.min(
                        matrix[i - 1][j] + 1,
                        matrix[i][j - 1] + 1,
                        matrix[i - 1][j - 1] + cost
                    );
                }
            }

            return matrix[s.length][t.length];
        }

        function similarity(a, b) {
            const x = canonicalizeText(a);
            const y = canonicalizeText(b);
            const maxLen = Math.max(x.length, y.length);
            if (!maxLen) return 0;
            return 1 - (levenshteinDistance(x, y) / maxLen);
        }

        function tokenOverlapScore(aTokens, bTokens) {
            if (!aTokens.length || !bTokens.length) return 0;
            const bSet = new Set(bTokens);
            const common = aTokens.filter(token => bSet.has(token)).length;
            return common / Math.max(1, aTokens.length);
        }

        function shouldMatchAttribute(attributeTerms, rawText, textParts) {
            const terms = (attributeTerms || '')
                .split('|')
                .map(term => normalizeText(term))
                .filter(Boolean);

            const normalizedParts = [normalizeText(rawText), ...textParts.map(part => normalizeText(part))]
                .filter(Boolean);

            for (const term of terms) {
                const escaped = term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&').replace(/\s+/g, '\\s+');
                const exactPattern = new RegExp(`(^|\\s)${escaped}(\\s|$)`);

                for (const part of normalizedParts) {
                    if (part === term || exactPattern.test(part)) {
                        return true;
                    }
                }
            }

            return false;
        }

        function showMatchResult(type, message) {
            if (!matchAttributesResult) return;
            matchAttributesResult.classList.remove('d-none', 'match-result-success', 'match-result-warning', 'alert-light');
            matchAttributesResult.classList.add(type === 'success' ? 'match-result-success' : 'match-result-warning');
            matchAttributesResult.textContent = message;
        }

        if (matchAttributesBtn && featuresTextarea) {
            matchAttributesBtn.addEventListener('click', function() {
                const rawText = featuresTextarea.value || '';
                const textParts = rawText
                    .split(/\n|,|;|\u2022|\-|\|/)
                    .map(part => part.trim())
                    .filter(Boolean);

                if (!rawText.trim()) {
                    showMatchResult('warning', 'Escreva primeiro o texto de equipamento/extras para fazer o match.');
                    return;
                }

                const collapseEl = document.getElementById('extrasCollapse');
                if (collapseEl && typeof bootstrap !== 'undefined') {
                    const collapse = bootstrap.Collapse.getOrCreateInstance(collapseEl, {
                        toggle: false
                    });
                    collapse.show();
                }

                const checkboxInputs = document.querySelectorAll('input.form-check-input[type="checkbox"][id^="attr_"]');
                let matched = 0;

                checkboxInputs.forEach(input => {
                    const label = document.querySelector(`label[for="${input.id}"]`);
                    if (!label) return;

                    const attributeTerms = input.dataset.matchTerms || label.textContent.trim();
                    if (shouldMatchAttribute(attributeTerms, rawText, textParts)) {
                        if (!input.checked) {
                            input.checked = true;
                            input.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                        matched++;
                    }
                });

                if (matched > 0) {
                    showMatchResult('success', `Foram encontrados e selecionados ${matched} atributo(s).`);
                } else {
                    showMatchResult('warning', 'Não foi encontrado nenhum atributo com correspondência suficiente. Tente adicionar mais detalhes ou termos alternativos.');
                }
            });
        }

        /**
         * PREVIEW DE IMAGENS
         * Mostra preview das imagens antes de upload
         */
        const imageInput = document.getElementById('image');

        if (imageInput) {
            imageInput.addEventListener('change', function(e) {
                // TODO: Implementar preview de imagens selecionadas
                const files = Array.from(e.target.files);
                console.log(`${files.length} imagens selecionadas`);
            });
        }

        /**
         * VALIDAÇÃO ANTES DE SUBMIT
         */
        const form = document.getElementById('proposalForm');

        form.addEventListener('submit', function(e) {
            // Validações adicionais podem ser adicionadas aqui
            // Por enquanto, deixar browser fazer validação nativa
        });
    });
</script>
@endpush