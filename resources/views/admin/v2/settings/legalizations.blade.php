@extends('layouts.admin-v2')

@section('title', 'Configurações · Legalizações')

{{-- Secção "Legalizações" das configurações: preços das duas modalidades da página pública /legalizacao.
     Guarda em `settings` (App\Support\LegalizationPricing); o site lê a mesma cache, que cada gravação invalida. --}}
@section('content')

@include('components.admin.page-header', [
    'breadcrumbs' => [
        ['icon' => 'bi bi-house-door', 'label' => 'Dashboard', 'href' => route('admin.v2.dashboard')],
        ['icon' => 'bi bi-gear', 'label' => 'Configurações', 'href' => route('admin.v2.settings.index')],
        ['icon' => '', 'label' => 'Legalizações']
    ],
    'title' => 'Legalizações',
    'subtitle' => 'Preços das modalidades apresentadas na página pública de legalização',
    'actionHref' => '',
    'actionLabel' => ''
])

@php
    $fmt = fn ($n) => number_format((float) $n, 2, ',', '');
@endphp

<form action="{{ route('admin.v2.settings.legalizations.update') }}" method="POST" novalidate>
    @csrf
    @method('PUT')

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="modern-card">
                <div class="modern-card-header">
                    <h5 class="modern-card-title"><i class="bi bi-file-earmark-check"></i> Preços de legalização</h5>
                </div>

                <div class="row g-3">
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input type="hidden" name="prices_visible" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" name="prices_visible" id="prices_visible" value="1"
                                   {{ old('prices_visible', $visible ? '1' : '0') ? 'checked' : '' }}>
                            <label class="form-check-label" for="prices_visible">Mostrar preços de legalizações</label>
                        </div>
                        <div class="form-text">Desligado, a secção de preços desaparece por completo da página pública. O resto da página e os formulários não mudam.</div>
                        @error('prices_visible')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="standard_price" class="form-label">Preço Legalização Standard (IVA incluído) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" inputmode="decimal" name="standard_price" id="standard_price"
                                   class="form-control @error('standard_price') is-invalid @enderror"
                                   value="{{ old('standard_price', $fmt($standard)) }}" required>
                            <span class="input-group-text">€</span>
                            @error('standard_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-text">Preço final ao cliente, tal como aparece no site.</div>
                    </div>

                    <div class="col-md-6">
                        <label for="complete_price" class="form-label">Preço Legalização Completa (IVA incluído) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" inputmode="decimal" name="complete_price" id="complete_price"
                                   class="form-control @error('complete_price') is-invalid @enderror"
                                   value="{{ old('complete_price', $fmt($complete)) }}" required>
                            <span class="input-group-text">€</span>
                            @error('complete_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-text">Preço final ao cliente, tal como aparece no site.</div>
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
