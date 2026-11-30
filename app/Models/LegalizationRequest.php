<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pedido enviado pelo formulário público de legalização (/formulario-legalizacao). */
class LegalizationRequest extends Model
{
    protected $fillable = [
        'reference', 'client_id', 'name', 'email', 'phone',
        'brand', 'model', 'first_registration_date', 'origin_country', 'fuel',
        'in_portugal', 'entry_date', 'has_coc', 'inspection_done', 'isv_regime',
        'service_plan', 'documents', 'message', 'data_processing_consent', 'status', 'notes',
    ];

    protected $casts = [
        'first_registration_date' => 'date',
        'entry_date' => 'date',
        'in_portugal' => 'boolean',
        'data_processing_consent' => 'boolean',
        'documents' => 'array',
    ];

    public const STATUS = [
        'novo' => ['label' => 'Novo', 'color' => 'primary'],
        'contactado' => ['label' => 'Contactado', 'color' => 'info'],
        'proposta_enviada' => ['label' => 'Proposta enviada', 'color' => 'warning'],
        'convertido' => ['label' => 'Convertido', 'color' => 'success'],
        'cancelado' => ['label' => 'Cancelado', 'color' => 'danger'],
    ];

    /** Resposta sim/não/não sei. */
    public const RESPOSTAS = ['sim' => 'Sim', 'nao' => 'Não', 'nao_sei' => 'Não sei'];

    /** Modalidades de serviço dos cartões de preços do site (chave = valor guardado em service_plan). */
    public const SERVICE_PLANS = [
        'standard' => 'Legalização Standard',
        'completa' => 'Legalização Completa',
    ];

    public const REGIMES = [
        'nao' => 'Não',
        'nao_sei' => 'Não sei',
        'transferencia_residencia' => 'Transferência de residência',
        'deficiencia' => 'Pessoa com deficiência',
        'familia_numerosa' => 'Família numerosa',
        'eletrico_hibrido' => 'Elétrico ou híbrido plug-in',
        'outro' => 'Outro',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function statusInfo(): array
    {
        return self::STATUS[$this->status] ?? ['label' => $this->status, 'color' => 'secondary'];
    }

    public function regimeLabel(): string
    {
        return self::REGIMES[$this->isv_regime] ?? (string) $this->isv_regime;
    }

    public function servicePlanLabel(): ?string
    {
        return self::SERVICE_PLANS[$this->service_plan] ?? null;
    }

    public function fuelLabel(): string
    {
        return __('forms.fuel.'.$this->fuel) !== 'forms.fuel.'.$this->fuel ? __('forms.fuel.'.$this->fuel) : (string) $this->fuel;
    }
}
