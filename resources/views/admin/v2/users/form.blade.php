@extends('layouts.admin-v2')

@section('title', isset($user) ? 'Editar Utilizador' : 'Novo Utilizador')

@section('content')

<!-- Page Header -->
@php
$existAction = isset($user) ? 'Editar' : 'Criar';
@endphp
@include('components.admin.page-header', [
    'breadcrumbs' => [
        ['icon' => 'bi bi-house-door', 'label' => 'Dashboard', 'href' => route('admin.v2.dashboard')],
        ['icon' => 'bi bi-people', 'label' => 'Utilizadores', 'href' => route('admin.v2.users.index')],
        ['icon' => '', 'label' => $existAction]
    ],
    'title' => $existAction . ' Utilizador',
    'subtitle' => '',
    'actionHref' => '',
    'actionLabel' => ''
])

<!-- Formulário -->
<form action="{{ isset($user) ? route('admin.v2.users.update', $user->id) : route('admin.v2.users.store') }}" 
      method="POST">
    @csrf
    @if(isset($user))
        @method('PUT')
    @endif

    <div class="row g-4">
        <!-- Coluna Principal -->
        <div class="col-lg-8">
            <!-- Informações Básicas -->
            <div class="modern-card">
                <div class="modern-card-header">
                    <h5 class="modern-card-title">
                        <i class="bi bi-person"></i>
                        Informações do Utilizador
                    </h5>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">Nome <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" 
                               class="form-control @error('name') is-invalid @enderror" 
                               value="{{ old('name', $user->name ?? '') }}" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="last_name" class="form-label">Apelido <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" id="last_name" 
                               class="form-control @error('last_name') is-invalid @enderror" 
                               value="{{ old('last_name', $user->last_name ?? '') }}" required>
                        @error('last_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="email" 
                               class="form-control @error('email') is-invalid @enderror" 
                               value="{{ old('email', $user->email ?? '') }}" required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="phone" class="form-label">Telemóvel</label>
                        <input type="text" name="phone" id="phone"
                               class="form-control @error('phone') is-invalid @enderror"
                               value="{{ old('phone', $user->phone ?? '') }}" placeholder="9XX XXX XXX">
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="location" class="form-label">Localização</label>
                        <input type="text" name="location" id="location"
                               class="form-control @error('location') is-invalid @enderror"
                               value="{{ old('location', $user->location ?? '') }}" placeholder="ex: Porto">
                        @error('location')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="nif" class="form-label">NIF</label>
                        <input type="text" name="nif" id="nif"
                               class="form-control @error('nif') is-invalid @enderror"
                               value="{{ old('nif', $user->nif ?? '') }}">
                        @error('nif')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="iban" class="form-label">IBAN</label>
                        <input type="text" name="iban" id="iban"
                               class="form-control @error('iban') is-invalid @enderror"
                               value="{{ old('iban', $user->iban ?? '') }}" placeholder="PT50...">
                        <div class="form-text">Usado para pagamento de comissões, quando aplicável.</div>
                        @error('iban')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label">Perfis <span class="text-danger">*</span></label>
                        @php $selectedRoles = old('roles', isset($user) ? $user->roles->pluck('name')->all() : array_filter([request('role')])); @endphp
                        <div class="d-flex flex-wrap gap-3 @error('roles') is-invalid @enderror">
                            @foreach($roles as $role)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="roles[]" value="{{ $role->name }}"
                                       id="role_{{ $role->id }}" data-role-checkbox
                                       @checked(in_array($role->name, $selectedRoles, true))>
                                <label class="form-check-label" for="role_{{ $role->id }}">{{ $role->name }}</label>
                            </div>
                            @endforeach
                        </div>
                        <div class="form-text">As permissões do utilizador são a soma das dos seus perfis (prevalece o âmbito mais abrangente).</div>
                        @error('roles')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                        @error('roles.*')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                        @if($canManageMobile ?? false)
                        <div class="form-check mt-3">
                            <input type="hidden" name="access_mobile" value="0">
                            <input class="form-check-input" type="checkbox" name="access_mobile" value="1" id="access_mobile"
                                   @checked(old('access_mobile', isset($user) ? $user->access_mobile : false))>
                            <label class="form-check-label" for="access_mobile">Acesso à versão mobile</label>
                        </div>
                        @endif
                    </div>

                    <div class="col-12" id="angariadorFields" style="display:none">
                        <div class="row g-3 p-3 mb-2" style="background:var(--admin-light);border-radius:var(--border-radius)">
                            <div class="col-md-6">
                                <label for="referral_code" class="form-label">Código de Angariador</label>
                                <input type="text" name="referral_code" id="referral_code"
                                       class="form-control @error('referral_code') is-invalid @enderror"
                                       value="{{ old('referral_code', $user->referral_code ?? '') }}" placeholder="ex: joao123">
                                <div class="form-text">Usado no link pessoal: izzycar.pt/formulario-importacao?angariador=<strong id="referralPreview">CODIGO</strong></div>
                                @error('referral_code')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="commission_fixed_value" class="form-label">Comissão</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0" name="commission_fixed_value" id="commission_fixed_value"
                                           class="form-control @error('commission_fixed_value') is-invalid @enderror"
                                           value="{{ old('commission_fixed_value', $user->commission_fixed_value ?? (isset($user) ? '' : 100)) }}">
                                    <span class="input-group-text">€</span>
                                </div>
                                <div class="form-text">Valor fixo pago por cada proposta convertida das leads deste angariador.</div>
                                @error('commission_fixed_value')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="entity_type" class="form-label">Tipo de entidade</label>
                                <select name="entity_type" id="entity_type" class="form-select @error('entity_type') is-invalid @enderror">
                                    @foreach(['singular' => 'Pessoa singular', 'coletiva' => 'Pessoa coletiva'] as $valor => $etiqueta)
                                    <option value="{{ $valor }}" @selected(old('entity_type', $user->entity_type ?? 'singular') === $valor)>{{ $etiqueta }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">Define os campos de identificação do contrato. Para pessoa coletiva, o NIF acima é o NIPC e a morada é a sede social.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="collaboration_type" class="form-label">Tipo de colaboração</label>
                                <select name="collaboration_type" id="collaboration_type" class="form-select">
                                    @foreach(['angariador' => 'Angariador', 'parceiro' => 'Parceiro comercial'] as $valor => $etiqueta)
                                    <option value="{{ $valor }}" @selected(old('collaboration_type', $user->collaboration_type ?? 'angariador') === $valor)>{{ $etiqueta }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="legal_name" class="form-label">Designação social (pessoa coletiva)</label>
                                <input type="text" name="legal_name" id="legal_name" class="form-control @error('legal_name') is-invalid @enderror"
                                       value="{{ old('legal_name', $user->legal_name ?? '') }}">
                                @error('legal_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="trade_name" class="form-label">Nome comercial (se aplicável)</label>
                                <input type="text" name="trade_name" id="trade_name" class="form-control" value="{{ old('trade_name', $user->trade_name ?? '') }}">
                            </div>
                            <div class="col-md-6">
                                <label for="legal_representative" class="form-label">Representante legal (pessoa coletiva)</label>
                                <input type="text" name="legal_representative" id="legal_representative" class="form-control" value="{{ old('legal_representative', $user->legal_representative ?? '') }}">
                            </div>
                            <div class="col-md-6">
                                <label for="website" class="form-label">Website (se aplicável)</label>
                                <input type="text" name="website" id="website" class="form-control" value="{{ old('website', $user->website ?? '') }}" placeholder="https://">
                            </div>
                            <div class="col-md-6">
                                <label for="commission_vat_treatment" class="form-label">IVA da comissão</label>
                                <select name="commission_vat_treatment" id="commission_vat_treatment" class="form-select @error('commission_vat_treatment') is-invalid @enderror">
                                    <option value="">— Por definir —</option>
                                    @foreach(\App\Enums\TratamentoIvaComissao::options() as $valor => $etiqueta)
                                    <option value="{{ $valor }}" @selected(old('commission_vat_treatment', $user->commission_vat_treatment ?? '') === $valor)>{{ $etiqueta }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">Sem escolha, o contrato deixa o tratamento do IVA em branco: não é assumido nenhum.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="commission_payment_hours" class="form-label">Prazo de pagamento da comissão (horas)</label>
                                <input type="number" min="1" max="720" name="commission_payment_hours" id="commission_payment_hours" class="form-control"
                                       value="{{ old('commission_payment_hours', $user->commission_payment_hours ?? config('angariadores.prazo_pagamento_horas')) }}">
                            </div>
                        </div>
                    </div>

                    @if(!isset($user))
                    <div class="col-12">
                        <div class="alert alert-info d-flex align-items-center gap-2 mb-0">
                            <i class="bi bi-envelope-check fs-5"></i>
                            <div>Não precisa de definir uma password. Ao criar o utilizador, é enviado um email com um link para o próprio definir a sua password no primeiro acesso.</div>
                        </div>
                    </div>
                    @else
                    <div class="col-md-6">
                        <label for="password" class="form-label">
                            Password (deixe em branco para manter)
                        </label>
                        <input type="password" name="password" id="password"
                               class="form-control @error('password') is-invalid @enderror">
                        <div class="form-text">Mínimo 10 caracteres, com maiúsculas, minúsculas e números.</div>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label">
                            Confirmar Password
                        </label>
                        <input type="password" name="password_confirmation" id="password_confirmation"
                               class="form-control">
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Coluna Lateral -->
        <div class="col-lg-4">
            <!-- Botões de Ação -->
            @include('components.admin.action-card', [
                'cancelButtonHref' => route('admin.v2.users.index'),
                'submitButtonLabel' => isset($user) ? 'Atualizar Utilizador' : 'Criar Utilizador',
                'timestamps' => isset($user) ? [
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at
                ] : null
            ])
        </div>
    </div>
</form>

<script>
function toggleAngariadorFields() {
    const isAngariador = !!document.querySelector('[data-role-checkbox][value="angariador"]:checked');
    document.getElementById('angariadorFields').style.display = isAngariador ? '' : 'none';
}
document.addEventListener('change', function (event) {
    if (event.target.matches('[data-role-checkbox]')) toggleAngariadorFields();
});
document.addEventListener('DOMContentLoaded', function () {
    toggleAngariadorFields();

    const codeInput = document.getElementById('referral_code');
    const preview = document.getElementById('referralPreview');
    function updatePreview() { preview.textContent = codeInput.value || 'CODIGO'; }
    codeInput.addEventListener('input', updatePreview);
    updatePreview();
});
</script>

@endsection
