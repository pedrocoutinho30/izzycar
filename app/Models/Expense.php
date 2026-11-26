<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory;

    protected $fillable = [
        // Movement classification
        'movement_type',     // income | expense | transfer | salary | commission | tax | refund | other
        'expense_category',  // legacy field (Empresa / Veiculo / Outros)
        'category',          // new taxonomy: vehicle_purchase, repair, transport, tax, etc.
        // References
        'vehicle_id',
        'v3_vehicle_id',
        'legalization_id',
        'client_id',
        'partner_id',
        'supplier_id',
        // Description & financials
        'title',
        'amount',            // gross amount entered by user
        'amount_gross',      // = amount (stored explicitly)
        'vat_rate',          // % (e.g. 23)
        'vat_amount',        // computed VAT portion
        'amount_net',        // amount_gross - vat_amount
        // Date & extras
        'expense_date',
        'observations',
        'attachment_path',
        // Payment info
        'payment_method',    // cash | bank_transfer | mbway | card | financing | other
        'status',            // pending | paid | cancelled | partially_paid
        // Source tracking (auto-created from sale/vehicle)
        'source_type',
        'source_id',
    ];

    protected $casts = [
        'expense_date'  => 'date',
        'amount'        => 'float',
        'amount_gross'  => 'float',
        'vat_rate'      => 'float',
        'vat_amount'    => 'float',
        'amount_net'    => 'float',
    ];

    // ── Filtros partilhados (listagem e exportação) ─────────────────────────

    /**
     * Movimentos que contam e aparecem: só desde MovementService::DATA_INICIO,
     * sem os lançamentos do Vehicle legado (a compra é lançada pelo V3Vehicle,
     * a fonte de verdade) e, com $semCancelados, sem os cancelados.
     */
    public function scopeContabilizaveis(Builder $query, bool $semCancelados = true): Builder
    {
        $query->where('expense_date', '>=', \App\Services\MovementService::DATA_INICIO)
            ->where(fn ($q) => $q->whereNull('source_type')->orWhere('source_type', '!=', Vehicle::class));

        if ($semCancelados) {
            $query->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'cancelled'));
        }

        return $query;
    }

    /**
     * Filtros da listagem de movimentos, usados também pela exportação XLSX.
     * Valores vazios não filtram. "year": omisso = ano corrente, "all" = sem
     * limite; só se aplica quando não há date_from/date_to.
     *
     * @param  array{search?: ?string, movement_type?: ?string, category?: ?string, status?: ?string, v3_vehicle_id?: mixed, client_id?: mixed, year?: ?string, date_from?: ?string, date_to?: ?string}  $filters
     */
    public function scopeFiltrar(Builder $query, array $filters): Builder
    {
        $has = fn (string $key) => isset($filters[$key]) && is_scalar($filters[$key]) && $filters[$key] !== '';

        $query->contabilizaveis(false);

        if (!$has('date_from') && !$has('date_to')) {
            $year = $has('year') ? (string) $filters['year'] : (string) now()->year;
            if ($year !== 'all') {
                $query->whereYear('expense_date', $year);
            }
        }

        if ($has('search')) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('observations', 'like', "%{$search}%");
            });
        }

        foreach (['movement_type', 'category', 'status', 'v3_vehicle_id', 'client_id'] as $column) {
            if ($has($column)) {
                $query->where($column, $filters[$column]);
            }
        }

        if ($has('date_from')) {
            $query->where('expense_date', '>=', $filters['date_from']);
        }
        if ($has('date_to')) {
            $query->where('expense_date', '<=', $filters['date_to']);
        }

        return $query;
    }

    // ── Type helpers ────────────────────────────────────────────────────────

    public static function movementTypes(): array
    {
        return [
            'expense' => 'Despesa',
            'income'  => 'Receita',
        ];
    }

    /**
     * Categorias que se podem escolher num movimento novo, por tipo e agrupadas
     * (as chaves são o que fica gravado em expenses.category). Despesas e receitas
     * têm listas próprias; só "Honorários", "Comissão" e "Outros" servem as duas.
     *
     * @return array<string, array<string, array<string, string>>>  tipo => grupo => [chave => nome]
     */
    public static function categoryGroupsByType(): array
    {
        return [
            'expense' => [
                'Passos da importação' => [
                    'import_inspection_pre' => 'Inspeção pré-compra',
                    'vehicle_purchase'      => 'Compra do carro',
                    'transport'             => 'Transporte',
                    'import_isv'            => 'ISV',
                    'import_ipo'            => 'IPO',
                    'vehicle_washing'       => 'Lavagem',
                    'import_plates'         => 'Matrícula',
                    'import_imt'            => 'IMT',
                    'import_registration'   => 'Registo automóvel',
                ],
                'Viaturas' => [
                    'maintenance_scheduled' => 'Manutenção programada',
                    'repair'                => 'Manutenção/Reparação',
                    'insurance'             => 'Seguro',
                    'fuel'                  => 'Combustível',
                ],
                'Empresa' => [
                    'fees'             => 'Honorários',
                    'marketing'        => 'Marketing',
                    'salary'           => 'Salário',
                    'rent'             => 'Renda',
                    'commission'       => 'Comissão',
                    'general_expenses' => 'Despesas gerais (telefone, luz, água…)',
                ],
                'Outros' => [
                    'other' => 'Outros',
                ],
            ],
            'income' => [
                'Serviços' => [
                    'import_service' => 'Serviço de Importação',
                    'legalization'   => 'Serviço de legalização',
                    'fees'           => 'Honorários',
                ],
                'Outras receitas' => [
                    'vehicle_sale' => 'Venda de viatura',
                    'commission'   => 'Comissão',
                    'other'        => 'Outros',
                ],
            ],
        ];
    }

    /**
     * Categorias antigas que já não se escolhem em movimentos novos mas continuam
     * válidas nos que existem (listagem, filtros, edição sem as mudar).
     *
     * @return array<string, array<string, string>>  tipo => [chave => nome]
     */
    public static function legacyCategories(): array
    {
        return [
            'expense' => [
                'legalization' => 'Legalização',
                'tax'          => 'Imposto',
                'inspection'   => 'Inspeção',
                'office'       => 'Escritório',
            ],
            'income' => [
                'vehicle_purchase' => 'Compra do carro',
                'transport'    => 'Transporte',
                'repair'       => 'Manutenção/Reparação',
                'insurance'    => 'Seguro',
                'fuel'         => 'Combustível',
                'marketing'    => 'Marketing',
                'salary'       => 'Salário',
                'rent'         => 'Renda',
                'tax'          => 'Imposto',
                'inspection'   => 'Inspeção',
                'office'       => 'Escritório',
            ],
        ];
    }

    /** Grupos escolhíveis para um tipo (despesa/receita); tipo desconhecido = vazio. */
    public static function categoryGroups(string $type): array
    {
        return self::categoryGroupsByType()[$type] ?? [];
    }

    /** Categorias escolhíveis de um tipo, sem grupos. */
    public static function categoriesFor(string $type): array
    {
        $groups = self::categoryGroups($type);

        return $groups ? array_merge(...array_values($groups)) : [];
    }

    /** Escolhíveis nalgum tipo (inserção rápida, filtros): chave => nome. */
    public static function selectableCategories(): array
    {
        return self::categoriesFor('expense') + self::categoriesFor('income');
    }

    /** Todas as categorias conhecidas, escolhíveis ou antigas (filtros, validação de leitura). */
    public static function categories(): array
    {
        return self::selectableCategories()
            + (self::legacyCategories()['expense'] ?? [])
            + (self::legacyCategories()['income'] ?? []);
    }

    /** Nome de uma categoria, tendo em conta o tipo do movimento (ex.: "legalization"). */
    public static function categoryLabelFor(?string $category, ?string $type = null): ?string
    {
        if ($category === null || $category === '') {
            return null;
        }

        return ($type ? (self::categoriesFor($type)[$category] ?? self::legacyCategories()[$type][$category] ?? null) : null)
            ?? self::categories()[$category]
            ?? null;
    }

    /** A categoria pode ser escolhida num movimento deste tipo? */
    public static function categoryAllowed(?string $category, ?string $type): bool
    {
        return $category === null || $category === '' || isset(self::categoriesFor((string) $type)[$category]);
    }

    public static function paymentMethods(): array
    {
        return [
            'cash'             => 'Numerário',
            'bank_transfer'    => 'Transferência Bancária',
            'mbway'            => 'MBWay',
            'card'             => 'Cartão',
            'financing'        => 'Financiamento',
            'other'            => 'Outro',
        ];
    }

    public static function statuses(): array
    {
        return [
            'paid'             => 'Pago',
            'pending'          => 'Pendente',
            'partially_paid'   => 'Parcialmente Pago',
            'cancelled'        => 'Cancelado',
        ];
    }

    public function getMovementTypeLabelAttribute(): string
    {
        return self::movementTypes()[$this->movement_type] ?? $this->movement_type;
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::categoryLabelFor($this->category, $this->movement_type) ?? ($this->expense_category ?? '—');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statuses()[$this->status] ?? $this->status;
    }

    public function isIncome(): bool
    {
        return $this->movement_type === 'income';
    }

    // ── Relationships ────────────────────────────────────────────────────────

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function v3Vehicle()
    {
        return $this->belongsTo(V3Vehicle::class, 'v3_vehicle_id');
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function partner()
    {
        return $this->belongsTo(Partner::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    /** Parceiro ou fornecedor associado, como se escolhe no formulário ("partner:3" / "supplier:2"). */
    public function getCounterpartyValueAttribute(): ?string
    {
        return $this->partner_id ? 'partner:' . $this->partner_id
            : ($this->supplier_id ? 'supplier:' . $this->supplier_id : null);
    }

    /** Nome do parceiro ou do fornecedor associado. */
    public function getCounterpartyNameAttribute(): ?string
    {
        return $this->partner?->name ?? $this->supplier?->company_name;
    }

    public function legalization()
    {
        return $this->belongsTo(Legalization::class);
    }

    // ── Auto-sync from Sale ──────────────────────────────────────────────────

    /**
     * Create or update the auto-generated Expense record for a Sale (income entry).
     * The ExpenseObserver will then sync it to financial_movements.
     */
    public static function syncFromSale(Sale $sale): void
    {
        $sale->loadMissing(['vehicle', 'v3Vehicle', 'client']);

        $vehicle   = $sale->vehicle;
        $v3Vehicle = $sale->v3Vehicle;

        if (!$vehicle && !$v3Vehicle) return;

        if ($v3Vehicle) {
            // ── V3 sale ───────────────────────────────────────────────────
            $brand = $v3Vehicle->brand;
            $model = $v3Vehicle->model;
            $year  = $v3Vehicle->year;
        } else {
            // ── V2 sale ───────────────────────────────────────────────────
            $brand = $vehicle->brand;
            $model = $vehicle->model;
            $year  = $vehicle->year;
        }

        $title = 'Venda ' . $brand . ' ' . $model
            . ($year ? ' (' . $year . ')' : '');
        if ($sale->client) {
            $title .= ' – ' . $sale->client->name;
        }

        $amountGross = (float) $sale->sale_price;
        $vatAmount   = (float) ($sale->vat_settle_sale ?? 0);
        $amountNet   = $amountGross - $vatAmount;
        $vatRate     = $vatAmount > 0 && $amountGross > 0
            ? round($vatAmount / ($amountGross - $vatAmount) * 100, 2)
            : 0;

        $paymentMethodMap = [
            'Financiamento'    => 'financing',
            'Pronto pagamento' => 'cash',
        ];
        $paymentMethod = $paymentMethodMap[$sale->payment_method] ?? 'other';

        self::updateOrCreate(
            ['source_type' => Sale::class, 'source_id' => $sale->id],
            [
                'movement_type'  => 'income',
                'category'       => 'vehicle_sale',
                'title'          => $title,
                'vehicle_id'     => $vehicle ? $vehicle->id : null,
                'v3_vehicle_id'  => $v3Vehicle ? $v3Vehicle->id : null,
                'client_id'      => $sale->client_id,
                'amount'         => $amountGross,
                'amount_gross'   => $amountGross,
                'vat_rate'       => $vatRate,
                'vat_amount'     => $vatAmount,
                'amount_net'     => $amountNet,
                'expense_date'   => $sale->sale_date ?? now()->toDateString(),
                'payment_method' => $paymentMethod,
                'status'         => 'paid',
                'observations'   => $sale->observation,
            ]
        );
    }

    // ── Auto-sync from ConvertedProposal ─────────────────────────────────────

    /**
     * Receitas e despesas automáticas de uma importação, por ordem:
     * [tipo, categoria, etiqueta, coluna do valor, coluna "pago"].
     * - receitas: as tranches pagas pelo cliente à Izzycar;
     * - despesas: a comissão do angariador e os custos do processo que a
     *   Izzycar paga. O valor do carro fica de fora (não passa pela Izzycar).
     */
    private const IMPORT_ENTRIES = [
        'primeira_tranche' => ['income', 'import_service', '1.ª tranche', 'valor_primeira_tranche', 'primeira_tranche_pago'],
        'segunda_tranche'  => ['income', 'import_service', '2.ª tranche', 'valor_segunda_tranche', 'segunda_tranche_pago'],
        'comissao'         => ['expense', 'commission', 'comissão do angariador', 'angariador_commission', 'comissao_paga'],
        'custo_inspecao'   => ['expense', 'inspection', 'inspeção de origem', 'custo_inspecao_origem', 'inspecao_origem_pago'],
        'custo_transporte' => ['expense', 'transport', 'transporte', 'custo_transporte', 'transporte_pago'],
        'custo_ipo'        => ['expense', 'legalization', 'IPO', 'custo_ipo', 'ipo_pago'],
        'custo_isv'        => ['expense', 'tax', 'ISV', 'isv', 'isv_pago'],
        'custo_imt'        => ['expense', 'legalization', 'IMT', 'custo_imt', 'imt_pago'],
        'custo_matricula'  => ['expense', 'legalization', 'matrícula', 'custo_matricula', 'matricula_pago_impressa'],
        'custo_registo'    => ['expense', 'legalization', 'registo automóvel', 'custo_registo_automovel', 'registo_pago'],
    ];

    public static function importSourceType(string $entry): string
    {
        return ConvertedProposal::class . ':' . $entry;
    }

    /** Todos os source_type dos lançamentos automáticos de uma cotação convertida. */
    public static function importSourceTypes(): array
    {
        return array_map(fn ($entry) => self::importSourceType($entry), array_keys(self::IMPORT_ENTRIES));
    }

    /** Lançamentos automáticos gerados por uma cotação convertida. */
    public function scopeFromConvertedProposal(Builder $query, int $convertedId): Builder
    {
        return $query->whereIn('source_type', self::importSourceTypes())->where('source_id', $convertedId);
    }

    /**
     * Lança nos movimentos o que já foi pago/recebido numa importação. Um
     * lançamento só existe enquanto estiver pago: desmarcar apaga-o. Os
     * valores são os da cotação convertida, sem separação de IVA. O
     * ExpenseObserver reflete-os nos movimentos financeiros.
     *
     * A data do lançamento é a das tranches/comissão (datas guardadas na
     * cotação convertida) ou, nos custos, a de quando ficou pago — mantém-se
     * enquanto continuar pago. $defaultDate só serve para o que já estava
     * pago antes de existirem estes lançamentos.
     */
    public static function syncFromConvertedProposal(ConvertedProposal $converted, ?string $defaultDate = null): void
    {
        $car = trim(implode(' ', array_filter([$converted->brand, $converted->modelCar])));
        $client = $converted->client?->name;

        $dates = [
            'primeira_tranche' => $converted->primeira_tranche_paga_em,
            'segunda_tranche'  => $converted->segunda_tranche_paga_em,
            'comissao'         => $converted->comissao_paga_em,
        ];

        foreach (self::IMPORT_ENTRIES as $entry => [$type, $category, $label, $valueColumn, $paidColumn]) {
            $keys = ['source_type' => self::importSourceType($entry), 'source_id' => $converted->id];
            $amount = (float) ($converted->{$valueColumn} ?? 0);

            if (!$converted->{$paidColumn} || $amount <= 0) {
                self::where($keys)->each(fn ($expense) => $expense->delete());
                continue;
            }

            $expense = self::firstOrNew($keys);
            $expense->fill([
                'movement_type'  => $type,
                'category'       => $category,
                'title'          => "Importação {$car} — {$label}" . ($client ? " ({$client})" : ''),
                // Sem v3_vehicle_id de propósito: a viatura é do cliente e estes valores
                // (serviço recebido, custos pagos, comissão) não são custo dela.
                'client_id'      => $converted->client_id,
                'amount'         => $amount,
                'amount_gross'   => $amount,
                'vat_rate'       => 0,
                'vat_amount'     => 0,
                'amount_net'     => $amount,
                'payment_method' => 'other',
                'status'         => 'paid',
                'observations'   => "Cotação convertida #{$converted->id}",
            ]);

            // Data explícita (tranches/comissão) > a que já tinha > a do backfill > hoje.
            $explicit = $dates[$entry] ?? null;
            if ($explicit) {
                $expense->expense_date = $explicit;
            } elseif (!$expense->exists || !$expense->expense_date) {
                $expense->expense_date = $defaultDate ?? now()->toDateString();
            }

            $expense->save();
        }
    }

    public static function forgetConvertedProposal(ConvertedProposal $converted): void
    {
        foreach (array_keys(self::IMPORT_ENTRIES) as $entry) {
            self::where(['source_type' => self::importSourceType($entry), 'source_id' => $converted->id])->each(fn ($expense) => $expense->delete());
        }
    }

    // ── Auto-sync from V3Vehicle ─────────────────────────────────────────────

    /**
     * Create or update the auto-generated Expense record for a V3Vehicle purchase.
     */
    public static function syncFromV3Vehicle(V3Vehicle $vehicle): void
    {
        if (!$vehicle->purchase_price) {
            self::where('source_type', V3Vehicle::class)
                ->where('source_id', $vehicle->id)
                ->each(fn ($e) => $e->delete());
            return;
        }

        $title = 'Compra ' . $vehicle->brand . ' ' . $vehicle->model
            . ($vehicle->year ? ' (' . $vehicle->year . ')' : '')
            . ($vehicle->reference ? ' – Ref. ' . $vehicle->reference : '');

        $amountNet   = (float) $vehicle->purchase_price;
        $vatAmount   = (float) ($vehicle->purchase_vat_paid ?? 0);
        $amountGross = $amountNet + $vatAmount;
        $vatRate     = $vatAmount > 0 && $amountNet > 0
            ? round($vatAmount / $amountNet * 100, 2)
            : 0;

        $movementDate = $vehicle->purchase_date
            ?? ($vehicle->created_at ? $vehicle->created_at->toDateString() : now()->toDateString());

        self::updateOrCreate(
            ['source_type' => V3Vehicle::class, 'source_id' => $vehicle->id],
            [
                'movement_type'  => 'expense',
                'category'       => 'vehicle_purchase',
                'title'          => $title,
                'v3_vehicle_id'  => $vehicle->id,
                'amount'         => $amountGross,
                'amount_gross'   => $amountGross,
                'vat_rate'       => $vatRate,
                'vat_amount'     => $vatAmount,
                'amount_net'     => $amountNet,
                'expense_date'   => $movementDate,
                'payment_method' => 'other',
                'status'         => 'paid',
            ]
        );
    }

    // ── Auto-sync from Vehicle ───────────────────────────────────────────────

    /**
     * Create or update the auto-generated Expense record for a Vehicle purchase (expense entry).
     * The ExpenseObserver will then sync it to financial_movements.
     */
    public static function syncFromVehicle(Vehicle $vehicle): void
    {
        if (!$vehicle->purchase_price) {
            // Purchase price removed — delete the auto entry
            self::where('source_type', Vehicle::class)
                ->where('source_id', $vehicle->id)
                ->each(fn ($e) => $e->delete());
            return;
        }

        $title = 'Compra ' . $vehicle->brand . ' ' . $vehicle->model
            . ($vehicle->year ? ' (' . $vehicle->year . ')' : '')
            . ($vehicle->reference ? ' – Ref. ' . $vehicle->reference : '');

        $amountNet   = (float) $vehicle->purchase_price;
        $vatAmount   = (float) ($vehicle->purchase_vat_paid ?? 0);
        $amountGross = $amountNet + $vatAmount;
        $vatRate     = $vatAmount > 0 && $amountNet > 0
            ? round($vatAmount / $amountNet * 100, 2)
            : 0;

        $movementDate = $vehicle->purchase_date
            ?? ($vehicle->created_at ? $vehicle->created_at->toDateString() : now()->toDateString());

        self::updateOrCreate(
            ['source_type' => Vehicle::class, 'source_id' => $vehicle->id],
            [
                'movement_type'  => 'expense',
                'category'       => 'vehicle_purchase',
                'title'          => $title,
                'vehicle_id'     => $vehicle->id,
                'amount'         => $amountGross,
                'amount_gross'   => $amountGross,
                'vat_rate'       => $vatRate,
                'vat_amount'     => $vatAmount,
                'amount_net'     => $amountNet,
                'expense_date'   => $movementDate,
                'payment_method' => 'other',
                'status'         => 'paid',
            ]
        );
    }
}
