<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Honorários de importação: o maior entre o mínimo e a percentagem sobre o preço de
 * aquisição da viatura. Parâmetros nas Configurações (tabela settings), com valores iniciais em config/fees.php. Os valores são finais, com IVA
 * incluído: o IVA não é somado, apenas decomposto (base + IVA) para apresentação.
 */
class ImportFeeCalculator
{
    /** Chaves (campo "label") na tabela settings → chave em config/fees.php com o valor inicial. */
    public const KEYS = [
        'fee_minimum' => 'minimum_fee',
        'fee_percentage' => 'fee_percentage',
        'fee_vat_rate' => 'vat_rate',
    ];

    /** Títulos legíveis das definições. */
    public const TITLES = [
        'fee_minimum' => 'Honorários: mínimo (IVA incluído)',
        'fee_percentage' => 'Honorários: percentagem sobre o preço de aquisição (%)',
        'fee_vat_rate' => 'Honorários: taxa de IVA (%)',
    ];

    public function minimumFee(): float
    {
        return $this->value('fee_minimum');
    }

    public function percentage(): float
    {
        return $this->value('fee_percentage');
    }

    public function vatRate(): float
    {
        return $this->value('fee_vat_rate');
    }

    /** Definição do backoffice (cache de Setting) e, se não existir ou não for numérica, o valor inicial de config/fees.php. */
    private function value(string $label): float
    {
        $v = Setting::cachedValue($label);

        return is_numeric($v) ? (float) $v : (float) config('fees.'.self::KEYS[$label]);
    }

    /** Parâmetros para o frontend (formulário de cotações), para usar exatamente os mesmos que o backend. */
    public function params(): array
    {
        return ['minimum' => $this->minimumFee(), 'percentage' => $this->percentage(), 'vat' => $this->vatRate()];
    }

    /** Honorários finais (IVA incluído), arredondados a 2 casas. Só o preço de aquisição entra na base. */
    public function fee(float $acquisitionPrice): float
    {
        $percentual = round($acquisitionPrice * $this->percentage() / 100, 2);

        return round(max($this->minimumFee(), $percentual), 2);
    }

    /** Valor final decomposto: total (IVA incl.), base tributável e IVA (base + IVA = total). */
    public function breakdown(float $acquisitionPrice): array
    {
        $total = $this->fee($acquisitionPrice);
        $base = round($total / (1 + $this->vatRate() / 100), 2);

        return ['total' => $total, 'base' => $base, 'vat' => round($total - $base, 2)];
    }
}
