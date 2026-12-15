@extends('layouts.admin-v2')

@section('title', 'Configurações · Honorários')

{{-- Secção "Honorários": honorários = MAX(mínimo, % × preço de aquisição), IVA incluído.
     Guarda em `settings` (App\Services\ImportFeeCalculator); simulador, API e cotações novas leem a mesma cache. --}}
@section('content')

@include('components.admin.page-header', [
    'breadcrumbs' => [
        ['icon' => 'bi bi-house-door', 'label' => 'Dashboard', 'href' => route('admin.v2.dashboard')],
        ['icon' => 'bi bi-gear', 'label' => 'Configurações', 'href' => route('admin.v2.settings.index')],
        ['icon' => '', 'label' => 'Honorários']
    ],
    'title' => 'Honorários',
    'subtitle' => 'Regra de cálculo dos honorários de importação',
    'actionHref' => '',
    'actionLabel' => ''
])

@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 4, ',', ''), '0'), ',');
@endphp

<form action="{{ route('admin.v2.settings.fees.update') }}" method="POST" novalidate>
    @csrf
    @method('PUT')

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="modern-card">
                <div class="modern-card-header">
                    <h5 class="modern-card-title"><i class="bi bi-percent"></i> Honorários de importação</h5>
                </div>

                <p class="text-muted small">O cliente paga o maior entre o mínimo e a percentagem sobre o <strong>preço de aquisição</strong> da viatura (sem transporte, ISV, legalização ou outras despesas). Ambos os valores incluem IVA. Simulações e cotações já guardadas não são alteradas.</p>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="minimum_fee" class="form-label">Honorário mínimo (IVA incl.) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" inputmode="decimal" name="minimum_fee" id="minimum_fee"
                                   class="form-control @error('minimum_fee') is-invalid @enderror"
                                   value="{{ old('minimum_fee', $fmt($params['minimum'])) }}" required>
                            <span class="input-group-text">€</span>
                            @error('minimum_fee')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label for="fee_percentage" class="form-label">Percentagem sobre o preço <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" inputmode="decimal" name="fee_percentage" id="fee_percentage"
                                   class="form-control @error('fee_percentage') is-invalid @enderror"
                                   value="{{ old('fee_percentage', $fmt($params['percentage'])) }}" required>
                            <span class="input-group-text">%</span>
                            @error('fee_percentage')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label for="vat_rate" class="form-label">Taxa de IVA <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" inputmode="decimal" name="vat_rate" id="vat_rate"
                                   class="form-control @error('vat_rate') is-invalid @enderror"
                                   value="{{ old('vat_rate', $fmt($params['vat'])) }}" required>
                            <span class="input-group-text">%</span>
                            @error('vat_rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-text">Só serve para separar base e IVA; nunca é somada por cima.</div>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Guardar</button>
                    <a href="{{ route('admin.v2.settings.index') }}" class="btn btn-outline-secondary">Voltar</a>
                </div>
            </div>
        </div>
    </div>
</form>

@endsection
