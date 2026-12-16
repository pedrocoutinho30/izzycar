<?php

namespace App\Services;

use App\Models\Setting;
use App\Services\Isv\ImportCostResult;
use App\Services\Isv\IsvInput;

/** Simulador de custos de importação: ISV + serviços (definições) + valor da viatura. */
class ImportCostSimulator
{
    /** Valor fixo somado aos serviços (histórico do simulador do site). */
    public const FIXED_SERVICES = 150.0;

    /** O honorário (commission) não vem das definições: ver ImportFeeCalculator / config/fees.php. */
    private const SETTINGS = [
        'inspection' => 'inspection_commission_cost',
        'transport' => 'custo_transporte',
        'imt' => 'custo_imt',
        'ipo' => 'custo_ipo',
        'registration' => 'custo_registo',
        'plates' => 'custo_matriculas',
    ];

    public function __construct(private IsvCalculator $isv, private ImportFeeCalculator $fees)
    {
    }

    public function simulate(IsvInput $input, float $carValue): ImportCostResult
    {
        $isv = $this->isv->calculate($input);

        $services = ['commission' => $this->fees->fee($carValue)];
        foreach (self::SETTINGS as $key => $label) {
            $value = Setting::cachedValue($label);
            if ($value === null) {
                throw new \RuntimeException("Missing setting: {$label}");
            }
            $services[$key] = (float) $value;
        }
        $services['fixed'] = self::FIXED_SERVICES;

        $servicesTotal = array_sum($services);

        return new ImportCostResult($isv, $carValue, $services, $servicesTotal, $carValue + $isv->isv + $servicesTotal);
    }
}
