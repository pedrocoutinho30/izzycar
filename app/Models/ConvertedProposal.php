<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConvertedProposal extends Model
{
    use HasFactory;

    /** "Cancelado" é o valor antigo (V1); o V2 grava "Cancelada". */
    public const CANCELLED_STATUSES = ['Cancelada', 'Cancelado'];

    /** Etapas do processo, por ordem (as mesmas da timeline do cliente). */
    public const PIPELINE_STATUSES = [
        'Iniciada', 'Negociação Carro', 'Pagamento do Carro', 'Transporte', 'IPO', 'DAV',
        'ISV', 'Matriculação', 'IMT', 'Entrega', 'Registo automóvel', 'Concluido',
    ];

    /**
     * Etapas em que, por omissão, não se propõe avisar o cliente por email
     * (são burocracia interna e geravam emails a mais). O utilizador decide
     * sempre ao mudar o estado.
     */
    public const SILENT_BY_DEFAULT = ['IPO', 'DAV', 'ISV', 'Matriculação'];

    /** Coluna do kanban: etapa do pipeline, ou 'done' / 'cancelled'. Estados desconhecidos contam como Iniciada. */
    public function boardColumn(): string
    {
        $status = $this->status ?: 'Iniciada';

        return match (true) {
            $this->isCancelled() => 'cancelled',
            $status === 'Concluido' => 'done',
            in_array($status, self::PIPELINE_STATUSES, true) => $status,
            default => 'Iniciada',
        };
    }

    /**
     * Total do serviço Izzycar: custos do processo + comissão. Fora ficam o ISV
     * e o valor do carro, que não passam pela Izzycar.
     */
    public function serviceTotal(): float
    {
        return (float) $this->custo_inspecao_origem
            + (float) $this->custo_transporte
            + (float) $this->custo_ipo
            + (float) $this->custo_imt
            + (float) $this->custo_matricula
            + (float) $this->custo_registo_automovel
            + (float) $this->valor_comissao;
    }

    /** VIN em maiúsculas e sem espaços; vazio fica null. */
    public function setVinAttribute($value): void
    {
        $vin = strtoupper(preg_replace('/\s+/', '', (string) $value));

        $this->attributes['vin'] = $vin !== '' ? $vin : null;
    }

    public function isCancelled(): bool
    {
        return self::isCancelledStatus($this->status);
    }

    /** Aceita as duas grafias ("Cancelada" e "Cancelado"). */
    public static function isCancelledStatus(?string $status): bool
    {
        return in_array($status, self::CANCELLED_STATUSES, true);
    }

    /**
     * Normaliza só na leitura: qualquer grafia de cancelada passa a "Cancelada",
     * sem tocar nos dados gravados (o enum antigo do sqlite só tem "Cancelado").
     */
    public static function normalizeStatus(?string $status): ?string
    {
        return self::isCancelledStatus($status) ? 'Cancelada' : $status;
    }

    protected $fillable = [
        'status',
        'motivo_cancelamento',
        'url',
        'client_id',
        'owner_id',
        'angariador_commission',
        'proposal_id',
        'v3_vehicle_id',
        'brand',
        'modelCar',
        'version',
        'year',
        'km',
        'matricula_origem',
        'vin',
        'matricula_destino',
        'custo_inspecao_origem',
        'inspecao_origem_pago',
        'custo_transporte',
        'transporte_pago',
        'custo_ipo',
        'ipo_pago',
        'isv',
        'isv_pago',
        'custo_imt',
        'imt_pago',
        'custo_matricula',
        'matricula_pago_impressa',
        'custo_registo_automovel',
        'registo_pago',
        'valor_primeira_tranche',
        'valor_segunda_tranche',
        'primeira_tranche_pago',
        'segunda_tranche_pago',
        'valor_carro',
        'carro_pago',
        'valor_comissao',
        'valor_comissao_final',
        'primeira_tranche_paga_em',
        'segunda_tranche_paga_em',
        'comissao_paga',
        'comissao_paga_em',
        'comprovativo_pagamento',
        'contactos_stand',
        'observacoes',
    ];

    protected $casts = [
        'angariador_commission' => 'decimal:2',
        'primeira_tranche_paga_em' => 'date',
        'segunda_tranche_paga_em' => 'date',
        'comissao_paga' => 'boolean',
        'comissao_paga_em' => 'date',
    ];

    // Relacionamentos
    /** Só as que estão realmente convertidas (exclui as canceladas). */
    public function scopeNotCancelled($query)
    {
        return $query->where(fn ($q) => $q->whereNotIn('status', self::CANCELLED_STATUSES)->orWhereNull('status'));
    }

    public function client() {
        return $this->belongsTo(Client::class);
    }

    public function proposal() {
        return $this->belongsTo(Proposal::class);
    }

    public function statusHistories()
    {
        return $this->hasMany(StatusProposalHistory::class, 'converted_proposal_id');
    }

    /**
     * Angariador desta cotação convertida — independente do owner_id do
     * Client, para que uma segunda cotação/venda ao mesmo cliente possa não
     * estar associada a nenhum angariador (ou a um diferente).
     */
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** Viatura do cliente criada a partir desta cotação convertida. */
    public function v3Vehicle()
    {
        return $this->belongsTo(V3Vehicle::class, 'v3_vehicle_id');
    }

        public function documents()
    {
        return $this->hasMany(ConvertedProposalDocument::class);
    }

    /**
     * Ligação pública de acompanhamento do processo. Usa um código aleatório
     * (nunca o id); marca/modelo/versão são segmentos decorativos, em slug.
     */
    public function trackingUrl(): string
    {
        return route('converted-proposals.timeline', [
            'brand' => \Illuminate\Support\Str::slug((string) $this->brand) ?: 'carro',
            'model' => \Illuminate\Support\Str::slug((string) $this->modelCar) ?: 'importado',
            'version' => \Illuminate\Support\Str::slug((string) $this->version) ?: 'na',
            'code' => $this->tracking_code,
        ]);
    }

    protected static function booted()
    {
        static::creating(function (ConvertedProposal $proposal) {
            $proposal->tracking_code ??= \Illuminate\Support\Str::random(24);
        });

        // Data em que cada tranche foi recebida: fixada ao marcar como paga,
        // limpa ao desmarcar (não há campo para a escrever à mão).
        static::saving(function (ConvertedProposal $proposal) {
            foreach (['primeira_tranche' => 'primeira_tranche_pago', 'segunda_tranche' => 'segunda_tranche_pago'] as $prefix => $flag) {
                $dateField = "{$prefix}_paga_em";
                if (!$proposal->isDirty($flag)) {
                    continue;
                }
                $proposal->{$dateField} = $proposal->{$flag} ? now()->toDateString() : null;
            }
        });

        // Tranches recebidas e comissão paga entram nos movimentos financeiros.
        static::saved(fn (ConvertedProposal $proposal) => Expense::syncFromConvertedProposal($proposal));
        static::deleted(fn (ConvertedProposal $proposal) => Expense::forgetConvertedProposal($proposal));

        // Comissão do angariador fixada quando é associado (ou trocado).
        static::saving(function (ConvertedProposal $proposal) {
            if ($proposal->isDirty('owner_id') && !$proposal->isDirty('angariador_commission')) {
                $proposal->angariador_commission = $proposal->owner_id
                    ? User::whereKey($proposal->owner_id)->value('commission_fixed_value')
                    : null;
            }
        });

        static::updated(function ($proposal) {
            if ($proposal->wasChanged('status')) {
                \App\Models\StatusProposalHistory::create([
                    'converted_proposal_id' => $proposal->id,
                    'old_status' => $proposal->getOriginal('status'),
                    'new_status' => $proposal->status,
                ]);
            }
        });
    }

    /**
     * Processos de um angariador: os que lhe ficaram atribuídos (owner_id, base da
     * comissão) e os dos clientes que tem atribuídos hoje. Assim, se o cliente passar
     * para outro parceiro ao fim dos 12 meses, o anterior continua a ver os seus.
     */
    public function scopeDoAngariador(\Illuminate\Database\Eloquent\Builder $query, int $userId): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where(fn ($q) => $q->where('owner_id', $userId)
            ->orWhereHas('client', fn ($c) => $c->where('owner_id', $userId)));
    }

    /**
     * Momento em que esta cotação convertida entrou no estado "Entrega",
     * lido do histórico de estados (não há campo manual separado para isto).
     */
    public function deliveredAt(): ?\Illuminate\Support\Carbon
    {
        return $this->statusHistories()
            ->where('new_status', 'Entrega')
            ->latest('created_at')
            ->first()?->created_at;
    }

    /**
     * Comissão do angariador desta cotação convertida — fixada quando o
     * angariador é associado (valor de users.commission_fixed_value nesse
     * momento), para que mudar o perfil não altere comissões passadas. Null
     * sem angariador ou se este não tiver comissão definida.
     */
    public function angariadorCommissionAmount(): ?float
    {
        if (!$this->owner_id || $this->angariador_commission === null) {
            return null;
        }

        return round((float) $this->angariador_commission, 2);
    }

    /**
     * A comissão está em atraso quando a cotação já está (ou já esteve) no
     * estado "Entrega" há mais de 48h e a comissão ainda não foi paga.
     */
    public function isCommissionOverdue(): bool
    {
        if ($this->comissao_paga || $this->isCancelled()) {
            return false;
        }

        $deliveredAt = $this->deliveredAt();

        if (!$deliveredAt) {
            return false;
        }

        return $deliveredAt->copy()->addHours(48)->isPast();
    }

    /**
     * Soma os totais [recebido, pendente] de uma coleção de cotações convertidas.
     */
    public static function commissionTotals($convertedProposals): array
    {
        $recebido = 0.0;
        $pendente = 0.0;

        foreach ($convertedProposals as $convertedProposal) {
            // Processo cancelado: não há comissão a receber.
            if ($convertedProposal->isCancelled()) {
                continue;
            }
            $amount = $convertedProposal->angariadorCommissionAmount();
            if ($amount === null) {
                continue;
            }
            if ($convertedProposal->comissao_paga) {
                $recebido += $amount;
            } else {
                $pendente += $amount;
            }
        }

        return [round($recebido, 2), round($pendente, 2)];
    }
}
